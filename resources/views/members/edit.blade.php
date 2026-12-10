@extends('layouts.layout')

@section('content')
<div class="app-content-header">
  <div class="container-fluid">
    <div class="row">
      <div class="col-sm-6">
        <h1 class="h3 mb-0">Edit {{ $member->nama }}</h1>
      </div>
      <nav class="col-sm-6" aria-label="Breadcrumb">
        <ol class="breadcrumb float-sm-end">
          <li class="breadcrumb-item"><a href="{{ route('members.index') }}">Member</a></li>
          <li class="breadcrumb-item active" aria-current="page">Edit member</li>
        </ol>
      </nav>
    </div>
  </div>
</div>
<div class="app-content"><div class="container-fluid">
  @if (session('success'))
    <div class="alert alert-success" role="status">{{ session('success') }}</div>
  @endif
  @if ($errors->any())
    <ul class="alert alert-danger" role="alert">
      @foreach ($errors->all() as $error)
        <li>{{ $error }}</li>
      @endforeach
    </ul>
  @endif
  <div class="row g-3 mb-3">
    <div class="col-md-6">
      <div class="card"><div class="card-body">
        <div class="mb-3">@include('members.avatar', ['size' => 72, 'photoUrl' => route('members.photo', $member)])</div>
        <h2 class="h5">Foto profil</h2>
        <form method="post" enctype="multipart/form-data" action="{{ route('members.photo.update', $member) }}">
          @csrf
          @method('PATCH')
          <label for="member-photo" class="form-label">Pilih foto JPG, PNG, atau WebP (maks. 5 MB)</label>
          <input id="member-photo" name="foto" class="form-control mb-2" type="file" accept="image/jpeg,image/png,image/webp" required>
          <button type="submit" class="btn btn-outline-primary">{{ $member->foto ? 'Ganti foto' : 'Simpan foto' }}</button>
        </form>
      </div></div>
    </div>
    <div class="col-md-6">
      <div class="card"><div class="card-body">
        <h2 class="h5">Profil member</h2>
        <form method="post" class="row g-3" action="{{ route('members.update', $member) }}">
          @csrf
          @method('PATCH')
          <div class="col-md-6">
            <label for="member-nama" class="form-label">Nama</label>
            <input id="member-nama" name="nama" class="form-control" value="{{ old('nama', $member->nama) }}" maxlength="255" required>
          </div>
          <div class="col-md-6">
            <label for="member-no-hp" class="form-label">Nomor HP akun</label>
            <input id="member-no-hp" class="form-control" value="{{ $member->no_hp }}" readonly>
          </div>
          <div class="col-md-6">
            <label for="member-dob" class="form-label">Tanggal lahir (opsional)</label>
            <input id="member-dob" name="tgl_lahir" class="form-control" type="date" value="{{ old('tgl_lahir', optional($member->tgl_lahir)->format('Y-m-d')) }}">
          </div>
          <div class="col-md-6">
            <label for="member-gender" class="form-label">Gender (opsional)</label>
            <select id="member-gender" name="gender" class="form-select">
              <option value="">Pilih gender</option>
              <option value="L" @if(old('gender', $member->gender) === 'L') selected @endif>Laki-laki</option>
              <option value="P" @if(old('gender', $member->gender) === 'P') selected @endif>Perempuan</option>
            </select>
          </div>
          <div class="col-12">
            <button class="btn btn-primary" type="submit">Simpan profil</button>
            <a class="btn btn-outline-secondary" href="{{ route('members.show', $member) }}">Lihat riwayat</a>
          </div>
        </form>
      </div></div>
    </div>
  </div>
  @if (auth()->user()->isAdmin())
    <form method="post" class="mb-3" action="{{ route('members.reset-access', $member) }}">
      @csrf
      <button type="submit" class="btn btn-outline-secondary">Buat tautan kata sandi baru</button>
    </form>
    <form method="post" class="mb-3" action="{{ route('members.rentals.store', $member) }}">
      @csrf
      <label for="member-rental-id" class="form-label">Hubungkan transaksi lama yang sudah diverifikasi</label>
      <div class="input-group" style="max-width: 24rem">
        <input id="member-rental-id" name="rental_id" class="form-control" type="number" min="1" placeholder="Nomor transaksi" required>
        <button type="submit" class="btn btn-outline-primary">Hubungkan</button>
      </div>
    </form>
  @endif
</div></div>
@endsection
