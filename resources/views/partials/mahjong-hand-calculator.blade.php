@if ($mahjongRulesets->isNotEmpty())
  <details class="mb-3" id="mahjongHandCalculator">
    <summary class="mb-2">Hitung poin dari ubin</summary>
    <form class="vstack gap-2">
      @csrf
      <label for="calculatorRuleset">Aturan Mahjong</label>
      <select id="calculatorRuleset" class="form-select">
        @foreach ($mahjongRulesets as $ruleset)
          <option value="{{ route('public.mahjong-rulesets.calculate', $ruleset) }}">{{ $ruleset->title }}</option>
        @endforeach
      </select>

      @include('partials.mahjong-tile-input', ['inputId' => 'calculatorHandTiles'])
      @include('partials.mahjong-tile-palette', [
        'paletteId' => 'calculatorTilePalette',
        'tileGroups' => \App\Support\MahjongGuideHtml::tileGroups(),
      ])

      <div class="row g-2">
        <div class="col-6">
          <label for="calculatorWinner">Kursi pemenang</label>
          <select id="calculatorWinner" name="winner" class="form-select">
            @foreach ([1 => 'Timur', 2 => 'Selatan', 3 => 'Barat', 4 => 'Utara'] as $seat => $wind)
              <option value="{{ $seat }}">{{ $seat }} ({{ $wind }})</option>
            @endforeach
          </select>
        </div>
        <div class="col-6">
          <label for="calculatorMethod">Cara menang</label>
          <select id="calculatorMethod" name="method" class="form-select">
            <option value="tsumo">Tsumo / Zi Mo</option>
            <option value="ron">Ron / Hu</option>
          </select>
        </div>
        <div class="col-6" id="calculatorDiscarderGroup" hidden>
          <label for="calculatorDiscarder">Kursi pembuang</label>
          <select id="calculatorDiscarder" name="discarder" class="form-select">
            @foreach (range(1, 4) as $seat)
              <option value="{{ $seat }}">{{ $seat }}</option>
            @endforeach
          </select>
        </div>
      </div>

      <fieldset>
        <legend class="fs-6 mb-1">Bunga yang dimiliki</legend>
        @foreach (range(1, 4) as $flower)
          <label class="me-2"><input type="checkbox" name="flowers[]" value="{{ $flower }}"> {{ $flower }}</label>
        @endforeach
      </fieldset>
      <label><input type="checkbox" name="closed" value="1"> Tangan tertutup</label>

      <button class="btn btn-outline-primary align-self-start" type="submit">Hitung dan isi poin ronde</button>
      <div role="status" class="small" data-calculator-result></div>
    </form>
  </details>
  <script>
    (() => {
      const calculator = document.getElementById('mahjongHandCalculator');
      const form = calculator.querySelector('form');
      const button = form.querySelector('[type=submit]');
      const result = form.querySelector('[data-calculator-result]');
      const discarderGroup = document.getElementById('calculatorDiscarderGroup');

      @include('partials.mahjong-tile-input-script')

      let complete = false;
      let pending = false;
      let version = 0;

      function changed() {
        version += 1;
        result.textContent = '';
        button.disabled = !complete || pending;
      }

      const tileInput = setupMahjongTileInput(document.getElementById('calculatorHandTiles'), (state) => {
        complete = state.valid;
        changed();
      });

      document.getElementById('calculatorTilePalette').addEventListener('click', (event) => {
        const tile = event.target.closest('button')?.querySelector('img');
        if (tile) tileInput.add(tile);
      });

      form.addEventListener('input', () => {
        discarderGroup.hidden = form.elements.method.value !== 'ron';
        changed();
      });

      form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!complete || pending) return;
        const requestVersion = version;
        const fields = new FormData(form);
        const url = document.getElementById('calculatorRuleset').value;
        pending = true;
        button.disabled = true;
        result.textContent = 'Menghitung poin…';

        try {
          const response = await fetch(url, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify({
              _token: fields.get('_token'),
              tiles: tileInput.codes(),
              winner: fields.get('winner'),
              method: fields.get('method'),
              discarder: fields.get('discarder'),
              flowers: fields.getAll('flowers[]'),
              closed: fields.has('closed'),
            }),
          });
          const score = await response.json();
          if (requestVersion !== version) return;
          if (!response.ok) throw new Error(score.message || 'Gagal menghitung poin.');

          const inputs = document.querySelectorAll('#scoreInputs .hand-poin');
          inputs.forEach((input) => {
            input.value = score.scores[input.dataset.seat];
          });
          inputs[0]?.dispatchEvent(new Event('input', { bubbles: true }));

          result.textContent = score.summary;
        } catch (error) {
          if (requestVersion === version) result.textContent = error.message || 'Gagal menghitung poin.';
        } finally {
          pending = false;
          button.disabled = !complete;
        }
      });
    })();
  </script>
@endif
