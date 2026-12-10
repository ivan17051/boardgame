@extends('layouts.layout')

@section('content')
<div class="app-content-header">
  <div class="container-fluid">
    <div class="row">
      <div class="col-sm-6"><h3 class="mb-0">Member</h3></div>
      <div class="col-sm-6">
        <ol class="breadcrumb float-sm-end">
          <li class="breadcrumb-item">Data Master</li>
          <li class="breadcrumb-item active" aria-current="page">Member</li>
        </ol>
      </div>
    </div>
  </div>
</div>

<div class="app-content"><div class="container-fluid">
  @if ($errors->any())
    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
  @endif
  <div class="card mb-3">
    <div class="card-header">
      <div class="row align-items-center g-2">
        <div class="col-sm-6"><h3 class="card-title mb-0">Semua Member</h3></div>
        <div class="col-sm-6 text-end"><button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addMemberModal"><i class="bi bi-person-plus-fill me-1"></i> Tambah member</button></div>
      </div>
    </div>
  <form class="d-flex gap-2 p-3" method="get" action="{{ route('members.index') }}">
    <input name="q" class="form-control" value="{{ $search }}" placeholder="Nama atau nomor HP" aria-label="Nama atau nomor HP">
    <button class="btn btn-outline-secondary" type="submit">Cari</button>
  </form>
    <div class="table-responsive">
    <table class="table table-striped table-hover align-middle mb-0">
      <thead class="table-light"><tr><th scope="col">Nama</th><th scope="col">Nomor HP</th><th scope="col">Akun</th><th scope="col" class="text-end">Aksi</th></tr></thead>
      <tbody>
        @forelse ($members as $member)
          <tr>
            <th scope="row">
              <span class="d-flex align-items-center gap-2">
                @include('members.avatar', ['size' => 36, 'photoUrl' => route('members.photo', $member)])
                {{ $member->nama }}
              </span>
            </th>
            <td>{{ $member->no_hp }}</td>
            <td>{{ $member->password ? 'Aktif' : 'Menunggu aktivasi' }}</td>
            <td class="text-end text-nowrap">
              <a class="btn btn-outline-secondary btn-sm" href="{{ route('members.show', $member) }}">
                <i class="bi bi-clock-history me-1" aria-hidden="true"></i>Riwayat
              </a>
              <a class="btn btn-outline-secondary btn-sm" href="{{ route('members.edit', $member) }}">
                <i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit
              </a>
            </td>
          </tr>
        @empty
          <tr><td colspan="4" class="text-secondary">Member tidak ditemukan.</td></tr>
        @endforelse
      </tbody>
    </table>
    </div>
  </div>
  {{ $members->links('pagination::bootstrap-4') }}
</div></div>
<div class="modal fade" id="addMemberModal" tabindex="-1" aria-labelledby="addMemberModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
    <form class="modal-content" method="post" enctype="multipart/form-data" action="{{ route('members.store') }}">
      @csrf
      <div class="modal-header">
        <h2 class="modal-title fs-5" id="addMemberModalLabel">Tambah member</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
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
@endsection

@if ($errors->createMember->any())
  @push('scripts')
    <script>
      bootstrap.Modal.getOrCreateInstance(document.getElementById('addMemberModal')).show();
    </script>
  @endpush
@endif
