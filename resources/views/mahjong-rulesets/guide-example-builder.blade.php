<details class="mb-2" id="guideExampleBuilder">
  <summary>Buat contoh ubin</summary>
  <div class="border rounded p-3 mt-2">
    <label for="guideExampleType" class="form-label">Jenis contoh</label>
    <select id="guideExampleType" class="form-select mb-2">
      <option value="2">Pasangan</option>
      <option value="3" data-sequence>Chow / Urutan</option>
      <option value="3">Pong</option>
      <option value="4">Kong</option>
      <option value="3,3,3,3,2">Tangan lengkap</option>
      <option value="2,2,2,2,2,2,2">Tujuh pasangan</option>
    </select>
    <p class="form-text">Pilih slot lalu klik ubin dari palet. Ubin berikutnya mengisi slot berikutnya.</p>
    <div id="guideExampleSlots" class="d-flex flex-wrap gap-2 mb-2"></div>
    <div class="d-flex gap-1 mb-2">
      <button type="button" class="btn btn-sm btn-outline-secondary" data-move="-1">Geser kiri</button>
      <button type="button" class="btn btn-sm btn-outline-secondary" data-move="1">Geser kanan</button>
      <button type="button" class="btn btn-sm btn-outline-secondary" id="guideRemoveTile">Hapus ubin</button>
    </div>
    <label for="guideExampleCaption" class="form-label">Keterangan (opsional)</label>
    <input id="guideExampleCaption" class="form-control mb-2" maxlength="255">
    <button type="button" class="btn btn-sm btn-outline-primary" id="guideInsertExample">Sisipkan contoh</button>

    <div id="guideExampleScoring" class="border-top mt-3 pt-3" hidden>
      <p class="small">Pratinjau menggunakan nilai poin pada formulir ini, termasuk perubahan yang belum disimpan.</p>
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
