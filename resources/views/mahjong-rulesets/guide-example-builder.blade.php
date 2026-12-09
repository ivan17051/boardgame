<details class="mb-2" id="guideExampleBuilder">
  <summary>Buat contoh ubin</summary>
  <div class="border rounded p-3 mt-2">
    @include('partials.mahjong-tile-input', ['inputId' => 'guideExampleTiles', 'allowPartial' => true])
    <details class="mb-3" id="guideTilePalette" open>
      @include('partials.mahjong-tile-palette-content')
    </details>
    <label for="guideExamplePoints" class="form-label">Poin susunan (opsional)</label>
    <input type="number" id="guideExamplePoints" class="form-control mb-1" min="0" max="100" step="1">
    <p class="form-text">Poin berlaku untuk ubin yang sama. Untuk satu set, poin menggantikan nilai set. Untuk tangan lengkap, poin menjadi nilai tangan sebelum pengali Ron atau Tsumo.</p>
    <label for="guideExampleCaption" class="form-label">Keterangan (opsional)</label>
    <input id="guideExampleCaption" class="form-control mb-2" maxlength="1000">
    <button type="button" class="btn btn-sm btn-outline-primary" id="guideInsertExample">Terapkan contoh</button>

    <button type="button" class="btn btn-sm btn-outline-secondary" id="guideCancelExample">Batal</button>

    <div id="guideExampleScoring" class="border-top mt-3 pt-3" hidden>
      <label class="d-block mb-2"><input type="checkbox" id="guideEnableScore"> Tampilkan rincian kemenangan di panduan</label>
      <p class="small">Contoh yang diterbitkan dihitung dari poin aturan yang disimpan. Gunakan pratinjau untuk mencoba perubahan sebelum menyimpan.</p>
      <div class="row g-2 mb-2">
        <div class="col-sm">
          <label for="guideScoreMethod" class="form-label">Cara menang</label>
          <select id="guideScoreMethod" class="form-select">
            <option value="tsumo">Tsumo</option>
            <option value="ron">Ron</option>
          </select>
        </div>
        <div class="col-sm">
          <label for="guideScoreWinner" class="form-label">Kursi pemenang</label>
          <select id="guideScoreWinner" class="form-select">
            @foreach (['Timur', 'Selatan', 'Barat', 'Utara'] as $wind)
              <option value="{{ $loop->iteration }}">{{ $wind }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-sm" id="guideScoreDiscarderGroup" hidden>
          <label for="guideScoreDiscarder" class="form-label">Kursi pembuang</label>
          <select id="guideScoreDiscarder" class="form-select">
            @foreach (['Timur', 'Selatan', 'Barat', 'Utara'] as $wind)
              <option value="{{ $loop->iteration }}" @if($loop->iteration === 2) selected @endif>{{ $wind }}</option>
            @endforeach
          </select>
        </div>
      </div>
      <fieldset class="mb-2">
        <legend class="fs-6 mb-1">Bunga yang dimiliki</legend>
        @foreach (range(1, 4) as $flower)
          <label class="me-2"><input type="checkbox" data-preview-flower value="{{ $flower }}"> {{ $flower }}</label>
        @endforeach
      </fieldset>
      <label class="d-block mb-2"><input type="checkbox" id="guideScoreClosed"> Tangan tertutup</label>
      <button type="button" class="btn btn-sm btn-outline-primary" id="guidePreviewScore"
              data-url="{{ route('mahjong-rulesets.preview-score') }}">Hitung contoh</button>
    </div>
    <p class="form-text mb-0" id="guideExampleStatus" role="status"></p>
  </div>
</details>
