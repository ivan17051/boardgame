@php
  $inputGuide = json_decode((string) old('guide'), true);
  $inputGuide = is_array($inputGuide)
      && is_string($inputGuide['intro'] ?? null)
      && is_string($inputGuide['instructions'] ?? null)
      && is_array($inputGuide['examples'] ?? null)
      ? $inputGuide : $guide;
@endphp

<fieldset class="mb-4">
  <legend class="h5">Isi panduan</legend>
  <label for="guideIntro" class="form-label">Pengantar</label>
  <textarea id="guideIntro" class="form-control mb-3" rows="3" maxlength="5000">{{ $inputGuide['intro'] ?? '' }}</textarea>
  <label for="guideInstructions" class="form-label">Cara bermain dan ketentuan</label>
  <textarea id="guideInstructions" class="form-control mb-3" rows="10" maxlength="20000">{{ $inputGuide['instructions'] ?? '' }}</textarea>

  <h2 class="h6">Contoh ubin</h2>
  <div id="guideExampleList" class="mb-2"></div>
  @include('mahjong-rulesets.guide-example-builder')
  <div id="guidePaletteArea" hidden>
    @include('partials.mahjong-tile-palette', ['paletteId' => 'guideTilePalette'])
  </div>

  <input type="hidden" id="guide" name="guide" value="{{ json_encode($inputGuide, JSON_UNESCAPED_UNICODE) }}">
  <button type="button" class="btn btn-sm btn-outline-secondary mt-2" id="guideMobilePreview"
          data-url="{{ route('mahjong-rulesets.preview-guide') }}">Pratinjau ponsel</button>
  <p class="form-text" id="guideMobileStatus" role="status"></p>
  <article id="guideMobileContent" class="guide-card mt-2" style="max-width: 360px" hidden></article>
</fieldset>

@push('styles')
  <style>
    @include('partials.mahjong-guide-styles')
  </style>
@endpush

@push('scripts')
<script>
  (() => {
    @include('partials.mahjong-tile-input-script')
    @include('mahjong-rulesets.guide-example-script')

    const field = document.getElementById('guide');
    const form = field.form;
    const intro = document.getElementById('guideIntro');
    const instructions = document.getElementById('guideInstructions');
    const builder = document.getElementById('guideExampleBuilder');
    const paletteArea = document.getElementById('guidePaletteArea');
    const palette = document.getElementById('guideTilePalette');
    const list = document.getElementById('guideExampleList');
    const preview = document.getElementById('guideMobilePreview');
    const previewContent = document.getElementById('guideMobileContent');
    const previewStatus = document.getElementById('guideMobileStatus');
    const tileImages = new Map([...palette.querySelectorAll('[data-mahjong-tile]')]
      .map((image) => [image.dataset.mahjongTile, image]));
    const examples = Object.values(JSON.parse(field.value).examples).filter((example) => Array.isArray(example?.groups));
    let editing = null;

    function sync() {
      field.value = JSON.stringify({ intro: intro.value, instructions: instructions.value, examples });
    }

    function action(label, handler) {
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'btn btn-sm btn-outline-secondary me-2';
      button.textContent = label;
      button.addEventListener('click', handler);
      return button;
    }

    function renderList() {
      list.replaceChildren();
      examples.forEach((example, index) => {
        const card = document.createElement('div');
        card.className = 'guide-example';
        const label = document.createElement('p');
        label.className = 'example-caption mahjong-guide-text';
        label.textContent = example.caption || 'Contoh ' + (index + 1);
        const hand = document.createElement('div');
        hand.className = 'guide-winning-hand';
        example.groups.forEach((group) => {
          const tiles = document.createElement('div');
          tiles.className = 'guide-tiles';
          group.forEach((tile) => {
            if (tileImages.has(tile)) tiles.append(tileImages.get(tile).cloneNode());
          });
          hand.append(tiles);
        });
        card.append(label, hand, action('Edit', () => {
          editing = index;
          exampleBuilder.load(example, tileImages);
          builder.open = true;
          builder.querySelector('#guideExampleCaption').focus();
        }), action('Hapus', () => {
          clearBuilder();
          examples.splice(index, 1);
          renderList();
          sync();
        }));
        list.append(card);
      });
    }

    function clearBuilder() {
      editing = null;
      builder.open = false;
      exampleBuilder.reset();
    }

    const exampleBuilder = setupExampleBuilder(builder, form, (example) => {
      if (editing === null) examples.push(example);
      else examples[editing] = example;
      clearBuilder();
      renderList();
      sync();
    });

    builder.addEventListener('toggle', () => {
      paletteArea.hidden = !builder.open;
      if (builder.open) palette.open = true;
      else if (editing !== null) clearBuilder();
    });
    builder.querySelector('#guideCancelExample').addEventListener('click', clearBuilder);

    palette.addEventListener('click', (event) => {
      const tile = event.target.closest('button')?.querySelector('img');
      if (tile) exampleBuilder.add(tile);
    });

    form.addEventListener('submit', (event) => {
      if (builder.open) {
        event.preventDefault();
        builder.querySelector('#guideExampleStatus').textContent = 'Terapkan atau batalkan perubahan contoh sebelum menyimpan.';
      }
      sync();
    });

    preview.addEventListener('click', async () => {
      sync();
      const data = new FormData(form);
      data.delete('_method');
      preview.disabled = true;
      previewContent.hidden = true;
      previewStatus.textContent = 'Memuat pratinjau...';
      try {
        const response = await fetch(preview.dataset.url, {
          method: 'POST',
          headers: { Accept: 'application/json' },
          body: data,
        });
        if (!response.ok) throw new Error((await response.json()).message || 'Pratinjau gagal dimuat.');
        previewContent.innerHTML = await response.text();
        previewContent.hidden = false;
        previewStatus.textContent = '';
      } catch (error) {
        previewStatus.textContent = error.message;
      } finally {
        preview.disabled = false;
      }
    });

    renderList();
  })();
</script>
@endpush
