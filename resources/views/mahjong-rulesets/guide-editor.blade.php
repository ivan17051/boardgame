@php
  $guideHtml = \App\Support\MahjongGuideHtml::clean((string) old('guide', $ruleset->guide));
@endphp

<div class="mb-4">
  <div id="guideLabel" class="form-label">Isi panduan</div>
  <div class="d-flex flex-wrap gap-1 mb-2" role="group" aria-label="Format teks" id="guideToolbar">
    <button type="button" class="btn btn-sm btn-outline-secondary" data-command="formatBlock" data-value="p">Paragraf</button>
    <button type="button" class="btn btn-sm btn-outline-secondary" data-command="formatBlock" data-value="h2">Judul</button>
    <button type="button" class="btn btn-sm btn-outline-secondary" data-command="formatBlock" data-value="h3">Subjudul</button>
    <button type="button" class="btn btn-sm btn-outline-secondary" data-command="bold"><strong>Tebal</strong></button>
    <button type="button" class="btn btn-sm btn-outline-secondary" data-command="italic"><em>Miring</em></button>
    <button type="button" class="btn btn-sm btn-outline-secondary" data-command="insertUnorderedList">Daftar poin</button>
    <button type="button" class="btn btn-sm btn-outline-secondary" data-command="insertOrderedList">Daftar nomor</button>
    <button type="button" class="btn btn-sm btn-outline-secondary" data-command="undo">Urungkan</button>
    <button type="button" class="btn btn-sm btn-outline-secondary" data-command="redo">Ulangi</button>
    <button type="button" class="btn btn-sm btn-outline-primary" id="guideInsertPoints">Sisipkan tabel poin</button>
  </div>

  @include('mahjong-rulesets.guide-example-builder')

  <details class="mb-2" id="guideTilePalette">
    <summary>Palet ubin Mahjong</summary>
    @foreach ($tileGroups as $group => $tiles)
      <div class="mt-2">
        <div class="small fw-semibold mb-1">{{ $group }}</div>
        <div class="d-flex flex-wrap gap-1">
          @foreach ($tiles as $tile => $label)
            <button type="button" class="btn btn-light border p-1" title="{{ $label }}">
              <img class="guide-tile" data-mahjong-tile="{{ $tile }}"
                   src="{{ asset(\App\Support\MahjongGuideHtml::TILE_DIRECTORY.$tile.'.png') }}"
                   alt="{{ $label }}" width="300" height="400" draggable="false">
            </button>
          @endforeach
        </div>
      </div>
    @endforeach
  </details>

  <p class="form-text" id="guideHelp">Tempatkan kursor di panduan, lalu pilih ubin untuk menyisipkannya. Tekan Enter untuk membuat baris baru.</p>
  <div id="guideEditor" class="guide-card mahjong-guide-editor" contenteditable="true"
       role="textbox" aria-multiline="true" aria-labelledby="guideLabel" aria-describedby="guideHelp">{!! $guideHtml !!}</div>
  <input type="hidden" id="guide" name="guide" value="{{ $guideHtml }}">
  <details id="guideMobilePreview">
    <summary>Pratinjau ponsel</summary>
    <article class="guide-card mt-2" style="max-width: 360px" data-mobile-guide></article>
  </details>
  <template id="guidePointsBlock">{!! \App\Support\MahjongGuideHtml::POINTS_BLOCK !!}</template>
  <template id="guidePointsTable">@include('partials.mahjong-guide-points')</template>
</div>

@push('styles')
  <style>
    @include('partials.mahjong-guide-styles')
    .mahjong-guide-editor {
      min-height: 15rem;
      max-height: 65vh;
      overflow: auto;
      overflow-wrap: anywhere;
    }
  </style>
@endpush

@push('scripts')
<script>
  (() => {
    const editor = document.getElementById('guideEditor');
    const field = document.getElementById('guide');
    const toolbar = document.getElementById('guideToolbar');
    const palette = document.getElementById('guideTilePalette');
    let caret;

    const mobile = document.getElementById('guideMobilePreview');
    const pointsTemplate = document.getElementById('guidePointsTable');
    const builder = document.getElementById('guideExampleBuilder');

    function updateMobile() {
      if (!mobile.open) return;
      const article = mobile.querySelector('[data-mobile-guide]');
      const heading = document.createElement('h2');
      heading.textContent = field.form.elements.title.value;
      article.replaceChildren(heading, ...Array.from(editor.childNodes, (node) => node.cloneNode(true)));
      article.querySelectorAll('[data-guide-points]').forEach((marker) => {
        const table = pointsTemplate.content.cloneNode(true);
        table.querySelectorAll('[data-point], [data-multiplier]').forEach((cell) => {
          const name = cell.dataset.multiplier || 'points[' + cell.dataset.point + ']';
          cell.textContent = field.form.elements[name].value;
        });
        marker.replaceWith(table);
      });
    }

    function sync() {
      field.value = editor.innerHTML;
      updateMobile();
    }

    mobile.addEventListener('toggle', updateMobile);
    field.form.addEventListener('input', (event) => {
      if (!editor.contains(event.target)) updateMobile();
    });

    document.addEventListener('selectionchange', () => {
      const selection = window.getSelection();
      if (selection.rangeCount && editor.contains(selection.getRangeAt(0).commonAncestorContainer)) {
        caret = selection.getRangeAt(0).cloneRange();
      }
    });

    function focusEditor() {
      editor.focus({ preventScroll: true });
      const selection = window.getSelection();
      const range = editor.contains(caret?.commonAncestorContainer) ? caret : document.createRange();
      if (range !== caret) {
        range.selectNodeContents(editor);
        range.collapse(false);
      }
      selection.removeAllRanges();
      selection.addRange(range);
      return selection;
    }

    function preserveSelection(event) {
      if (event.target.closest('button')) event.preventDefault();
    }

    toolbar.addEventListener('mousedown', preserveSelection);
    palette.addEventListener('mousedown', preserveSelection);

    toolbar.addEventListener('click', (event) => {
      const button = event.target.closest('[data-command]');
      if (!button) return;

      focusEditor();
      document.execCommand(button.dataset.command, false, button.dataset.value);
      sync();
    });

    function insertAtCaret(html) {
      focusEditor().collapseToEnd();
      document.execCommand('insertHTML', false, html);
      sync();
    }

    document.getElementById('guideInsertPoints').addEventListener('click', () => {
      insertAtCaret(document.getElementById('guidePointsBlock').innerHTML + '<p><br></p>');
    });

    const addExampleTile = setupExampleBuilder(builder, palette, field.form, insertAtCaret);
    palette.addEventListener('click', (event) => {
      const tile = event.target.closest('button')?.querySelector('img');
      if (!tile) return;

      if (builder.open) {
        addExampleTile(tile);
      } else {
        insertAtCaret(tile.outerHTML);
      }
    });

    editor.addEventListener('paste', (event) => {
      event.preventDefault();
      document.execCommand('insertText', false, event.clipboardData.getData('text/plain'));
      sync();
    });
    editor.addEventListener('drop', (event) => event.preventDefault());
    editor.addEventListener('input', sync);
    field.form.addEventListener('submit', sync);

    @include('mahjong-rulesets.guide-example-script')
  })();
</script>
@endpush
