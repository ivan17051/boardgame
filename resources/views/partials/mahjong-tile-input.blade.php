<div id="{{ $inputId }}">
    <label for="{{ $inputId }}-type" class="form-label">Jenis susunan</label>
    <select id="{{ $inputId }}-type" class="form-select mb-2">
      @if ($allowPartial ?? false)
      <option value="2">Pasangan</option>
      <option value="3" data-sequence>Chow / Urutan</option>
      <option value="3">Pong</option>
      <option value="4">Kong</option>
      @endif
      <option value="3,3,3,3,2">Tangan lengkap</option>
      <option value="2,2,2,2,2,2,2">Tujuh pasangan</option>
    </select>
    <p class="form-text">Pilih slot lalu klik ubin dari palet. Ubin berikutnya mengisi slot berikutnya.</p>
    <div data-tile-slots class="d-flex flex-wrap gap-2 mb-2"></div>
    <div class="d-flex gap-1 mb-2">
      <button type="button" class="btn btn-sm btn-outline-secondary" data-move="-1">Geser kiri</button>
      <button type="button" class="btn btn-sm btn-outline-secondary" data-move="1">Geser kanan</button>
      <button type="button" class="btn btn-sm btn-outline-secondary" data-remove-tile>Hapus ubin</button>
    </div>
</div>
