@extends('layouts.layout')

@section('content')
<div class="app-content-header">
  <div class="container-fluid d-flex justify-content-between align-items-center">
    <h1 class="h3 mb-0">Aturan Mahjong</h1>
    <a class="btn btn-primary" href="{{ route('mahjong-rulesets.create') }}">Tambah aturan</a>
  </div>
</div>
<div class="app-content">
  <div class="container-fluid">
    @if (session('success'))
      <p class="alert alert-success">{{ session('success') }}</p>
    @endif
    <div class="card">
      <div class="table-responsive">
        <table class="table table-striped table-hover align-middle mb-0" aria-label="Daftar aturan Mahjong">
          <thead>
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
