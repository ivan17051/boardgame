<div class="modal fade" id="addMemberModal" tabindex="-1" aria-labelledby="addMemberModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
    <form class="modal-content" method="post" enctype="multipart/form-data" action="{{ route('members.store') }}">
      @csrf
      <div class="modal-header">
        <h2 class="modal-title fs-5" id="addMemberModalLabel">Tambah member</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <div class="alert alert-danger" role="alert" data-create-error hidden></div>
        @if ($errors->createMember->any())
          <ul class="alert alert-danger mb-3" role="alert">
            @foreach ($errors->createMember->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        @endif
        <div class="row g-3">
          <div class="col-md-6">
            <label for="member-nama" class="form-label">Nama</label>
            <input id="member-nama" name="nama" class="form-control" value="{{ old('nama') }}" maxlength="255" required>
          </div>
          <div class="col-md-6">
            <label for="member-no-hp" class="form-label">Nomor HP</label>
            <input id="member-no-hp" name="no_hp" class="form-control" type="tel" value="{{ old('no_hp') }}" maxlength="30" required>
          </div>
          <div class="col-md-6">
            <label for="member-dob" class="form-label">Tanggal lahir (opsional)</label>
            <input id="member-dob" name="tgl_lahir" class="form-control" type="date" value="{{ old('tgl_lahir') }}">
          </div>
          <div class="col-md-6">
            <label for="member-gender" class="form-label">Gender (opsional)</label>
            <select id="member-gender" name="gender" class="form-select">
              <option value="">Pilih gender</option>
              <option value="L" @if(old('gender') === 'L') selected @endif>Laki-laki</option>
              <option value="P" @if(old('gender') === 'P') selected @endif>Perempuan</option>
            </select>
          </div>
          <div class="col-12">
            <label for="member-foto" class="form-label">Foto profil (opsional)</label>
            <input id="member-foto" name="foto" class="form-control" type="file" accept="image/jpeg,image/png,image/webp">
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Batal</button>
        <button class="btn btn-primary" type="submit">Simpan member</button>
      </div>
    </form>
  </div>
</div>
