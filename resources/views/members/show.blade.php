@extends('layouts.layout')

@section('content')
<div class="app-content-header"><div class="container-fluid">
  <a href="{{ route('members.index') }}">Member</a>
  <div class="d-flex align-items-center gap-3 mt-2">
    @include('members.avatar', ['size' => 72, 'photoUrl' => route('members.photo', $member)])
    <div>
      <h1 class="h3 mb-1">{{ $member->nama }}</h1>
      <p class="mb-0">{{ $member->no_hp }}</p>
    </div>
  </div>
</div></div>
<div class="app-content"><div class="container-fluid">
  @if (session('success'))
    <div class="alert alert-success" role="status">{{ session('success') }}</div>
  @endif
  <div class="row mb-3">
    <div class="col-md-5">
      <div class="card h-100"><div class="card-body text-center">
        <h2 class="h5">{{ $activationUrl ? 'Aktivasi akun member' : 'Masuk sebagai member' }}</h2>
        <img src="{{ $qrImage }}" width="224" height="224" class="img-fluid border rounded" alt="Kode QR {{ $activationUrl ? 'aktivasi' : 'masuk' }} member">
        @if ($activationUrl)
          <div class="mt-2 text-start">
            <label for="member-activation" class="form-label">Bagikan kode atau tautan ini hanya kepada member. Berlaku 24 jam dan dapat digunakan sekali.</label>
            <input class="form-control" id="member-activation" value="{{ $activationUrl }}" readonly>
          </div>
        @else
          <p class="mb-1 mt-2">Pindai untuk masuk dan melihat riwayat transaksi.</p>
          <a href="{{ $qrUrl }}">Buka halaman masuk</a>
        @endif
      </div></div>
    </div>
  </div>
  <div class="card"><div class="card-body">
    <h2 class="h5">Riwayat transaksi</h2>
    @include('members.transactions')
  </div></div>
</div></div>
@endsection
