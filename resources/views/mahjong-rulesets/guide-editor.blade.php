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
  </div>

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

    const sync = () => { field.value = editor.innerHTML; };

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

    palette.addEventListener('click', (event) => {
      const tile = event.target.closest('button')?.querySelector('img');
      if (!tile) return;

      // Insert at the cursor without overwriting selected text.
      const selection = focusEditor();
      selection.collapseToEnd();
      document.execCommand('insertHTML', false, tile.outerHTML);
      sync();
    });

    editor.addEventListener('paste', (event) => {
      event.preventDefault();
      document.execCommand('insertText', false, event.clipboardData.getData('text/plain'));
      sync();
    });
    editor.addEventListener('drop', (event) => event.preventDefault());
    editor.addEventListener('input', sync);
    field.form.addEventListener('submit', sync);
  })();
</script>
@endpush
