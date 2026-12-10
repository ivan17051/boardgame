@extends('layouts.layout')

@section('content')
<div class="app-content-header">
  <div class="container-fluid">
    <div class="row">
      <div class="col-sm-6"><h3 class="mb-0">Aturan Mahjong</h3></div>
      <div class="col-sm-6">
        <ol class="breadcrumb float-sm-end">
          <li class="breadcrumb-item">Data Master</li>
          <li class="breadcrumb-item active" aria-current="page">Aturan Mahjong</li>
        </ol>
      </div>
    </div>
  </div>
</div>

<div class="app-content">
  <div class="container-fluid">
    @if (session('success'))
      <p class="alert alert-success">{{ session('success') }}</p>
    @endif
    <div class="card">
      <div class="card-header">
        <div class="row align-items-center g-2">
          <div class="col-sm-6"><h3 class="card-title mb-0">Semua Aturan Mahjong</h3></div>
          <div class="col-sm-6 text-end"><a class="btn btn-primary btn-sm" href="{{ route('mahjong-rulesets.create') }}"><i class="bi bi-plus-lg me-1"></i> Tambah aturan</a></div>
        </div>
      </div>
      <div class="table-responsive">
        <table class="table table-striped table-hover align-middle mb-0" aria-label="Daftar aturan Mahjong">
          <thead class="table-light">
            <tr>
              <th scope="col">Judul aturan</th>
              <th scope="col">Status</th>
              <th scope="col" class="text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($rulesets as $ruleset)
              <tr>
                <th scope="row" class="fw-normal">{{ $ruleset->title }}</th>
                <td>{{ $ruleset->published ? 'Terbit' : 'Draf' }}</td>
                <td class="text-end">
                  <a class="btn btn-sm btn-outline-primary" href="{{ route('mahjong-rulesets.edit', $ruleset) }}"
                     aria-label="Edit {{ $ruleset->title }}">Edit</a>
                </td>
              </tr>
            @empty
              <tr><td colspan="3" class="text-center text-secondary">Belum ada aturan Mahjong.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
@endsection
