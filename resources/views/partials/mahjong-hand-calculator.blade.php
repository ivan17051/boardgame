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

      <label for="calculatorTiles">Ubin tangan menang</label>
      <textarea id="calculatorTiles" name="tiles" class="form-control" rows="2" maxlength="200" aria-describedby="calculatorTileHelp" required></textarea>
      <div id="calculatorTileHelp" class="form-text">Pisahkan set dengan koma dan ubin dengan spasi. Gunakan m untuk karakter, p untuk bulat, dan s untuk bambu. Angin: ton, nan, shaa, pei. Naga: haku, hatsu, chun. Contoh: 1m 2m 3m, 2p 3p 4p, 6s 7s 8s, ton ton ton, 5p 5p.</div>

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
      const button = form.querySelector('button');
      const result = form.querySelector('[data-calculator-result]');
      const discarderGroup = document.getElementById('calculatorDiscarderGroup');

      form.addEventListener('input', () => {
        discarderGroup.hidden = form.elements.method.value !== 'ron';
        result.textContent = '';
      });

      form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const fields = new FormData(form);
        const url = document.getElementById('calculatorRuleset').value;
        button.disabled = true;
        result.textContent = 'Menghitung poin…';

        try {
          const response = await fetch(url, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify({
              _token: fields.get('_token'),
              tiles: fields.get('tiles'),
              winner: fields.get('winner'),
              method: fields.get('method'),
              discarder: fields.get('discarder'),
              flowers: fields.getAll('flowers[]'),
              closed: fields.has('closed'),
            }),
          });
          const score = await response.json();
          if (!response.ok) throw new Error(score.message || 'Gagal menghitung poin.');

          const inputs = document.querySelectorAll('#scoreInputs .hand-poin');
          inputs.forEach((input) => {
            input.value = score.scores[input.dataset.seat];
          });
          inputs[0]?.dispatchEvent(new Event('input', { bubbles: true }));

          const breakdown = score.breakdown.map(({ label, points }) => label + ' +' + points);
          result.textContent = 'Nilai tangan ' + score.total + (breakdown.length ? ' (' + breakdown.join(', ') + ').' : '.');
        } catch (error) {
          result.textContent = error.message || 'Gagal menghitung poin.';
        } finally {
          button.disabled = false;
        }
      });
    })();
  </script>
@endif
