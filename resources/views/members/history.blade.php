@extends('layouts.public')

@section('title', 'Riwayat Transaksi Member')
@section('content')
  <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
    <div class="d-flex align-items-center gap-3">
      @include('members.avatar', ['size' => 64, 'photoUrl' => route('member.photo')])
      <div>
        <h1 class="h3">Riwayat transaksi</h1>
        <p class="mb-0">{{ $member->nama }}</p>
      </div>
    </div>
    <form method="post" action="{{ route('member.logout') }}">
      @csrf
      <button class="btn btn-outline-secondary" type="submit">Keluar</button>
    </form>
  </div>
  <div class="card"><div class="card-body">
    @include('members.transactions')
  </div></div>
@endsection
