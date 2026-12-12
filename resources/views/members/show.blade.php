@extends('layouts.layout')

@section('content')
<div class="app-content-header"><div class="container-fluid">
  <div class="row">
    <div class="col-sm-6"><h1 class="h3 mb-0">Detail member</h1></div>
    <nav class="col-sm-6" aria-label="Breadcrumb">
      <ol class="breadcrumb float-sm-end">
        <li class="breadcrumb-item"><a href="{{ route('members.index') }}">Member</a></li>
        <li class="breadcrumb-item active" aria-current="page">Detail member</li>
      </ol>
    </nav>
  </div>
</div></div>
<div class="app-content"><div class="container-fluid">
  @if (session('success'))
    <div class="alert alert-success" role="status">{{ session('success') }}</div>
  @endif
  <div class="row g-3">
    <aside class="col-lg-4 col-xl-3">
      <div class="card"><div class="card-body text-center">
        @include('members.profile', ['photoUrl' => route('members.photo', $member)])
        <hr>
        @if ($qrUrl)
          @php($qrTitle = $activationUrl ? ($member->password ? 'Atur ulang kata sandi' : 'Aktivasi akun member') : 'Masuk sebagai member')
          <button type="button" class="btn btn-outline-primary w-100" data-bs-toggle="modal" data-bs-target="#memberQrModal">
            <i class="bi bi-qr-code me-1" aria-hidden="true"></i>{{ $qrTitle }}
          </button>
        @elseif (auth()->user()->isAdmin())
          <form method="post" action="{{ route('members.reset-access', $member) }}">
            @csrf
            <button class="btn btn-outline-primary w-100" type="submit" name="activate" value="1">
              <i class="bi bi-qr-code me-1" aria-hidden="true"></i>Aktivasi akun member
            </button>
          </form>
          <p class="small text-secondary mt-2 mb-0">Tautan baru akan menggantikan tautan aktivasi sebelumnya.</p>
        @else
          <p class="small text-secondary mb-0">Hubungi admin untuk membuat tautan aktivasi.</p>
        @endif
      </div></div>
    </aside>
    <section class="col-lg-8 col-xl-9">
      <div class="card"><div class="card-body">
        <h2 class="h5 mb-3">Riwayat transaksi</h2>
        @if (auth()->user()->isAdmin())
          <form method="post" class="mb-3" action="{{ route('members.rentals.store', $member) }}">
            @csrf
            <label for="member-rental-id" class="form-label">Hubungkan transaksi lama yang sudah diverifikasi</label>
            <div class="input-group" style="max-width: 24rem">
              <input id="member-rental-id" name="rental_id" class="form-control" type="number" min="1" value="{{ old('rental_id') }}" placeholder="Nomor transaksi" required>
              <button type="submit" class="btn btn-outline-primary">Hubungkan</button>
            </div>
            @error('rental_id')
              <div class="text-danger small mt-1" role="alert">{{ $message }}</div>
            @enderror
          </form>
        @endif
        @include('members.transactions')
      </div></div>
      @include('members.score-history')
    </section>
  </div>
</div></div>

@if ($qrUrl)
  @include('members.qr-modal', [
    'qrName' => $member->nama,
    'isActivation' => (bool) $activationUrl,
    'openQr' => $activationUrl && session('open_member_qr'),
  ])
@endif
@endsection
