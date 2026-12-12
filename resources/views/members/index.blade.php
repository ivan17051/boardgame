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
@include('members.create-modal')
@endsection

@if ($errors->createMember->any())
  @push('scripts')
    <script>
      bootstrap.Modal.getOrCreateInstance(document.getElementById('addMemberModal')).show();
    </script>
  @endpush
@endif
