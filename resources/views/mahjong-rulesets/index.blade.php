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
    <div class="list-group">
      @forelse ($rulesets as $ruleset)
        <a class="list-group-item list-group-item-action d-flex justify-content-between" href="{{ route('mahjong-rulesets.edit', $ruleset) }}">
          <span>{{ $ruleset->title }}</span>
          <span>{{ $ruleset->published ? 'Terbit' : 'Draf' }}</span>
        </a>
      @empty
        <p class="text-secondary">Belum ada aturan Mahjong.</p>
      @endforelse
    </div>
  </div>
</div>
@endsection
