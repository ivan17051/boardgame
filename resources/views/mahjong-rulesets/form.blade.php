@extends('layouts.layout')

@section('content')
<div class="app-content-header">
  <div class="container-fluid">
    <a href="{{ route('mahjong-rulesets.index') }}">Aturan Mahjong</a>
    <h1 class="h3">{{ $ruleset->exists ? 'Edit aturan Mahjong' : 'Tambah aturan Mahjong' }}</h1>
  </div>
</div>
<div class="app-content">
  <div class="container-fluid">
    @if (session('success'))
      <p class="alert alert-success">{{ session('success') }}</p>
    @endif
    @if ($errors->any())
      <ul class="alert alert-danger list-unstyled">
        @foreach ($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    @endif
    <form method="post" action="{{ $ruleset->exists ? route('mahjong-rulesets.update', $ruleset) : route('mahjong-rulesets.store') }}" class="card mb-3">
      @csrf
      @if ($ruleset->exists)
        @method('PUT')
      @endif
      <div class="card-body">
        <label for="title" class="form-label">Judul aturan</label>
        <input id="title" name="title" class="form-control mb-3" value="{{ old('title', $ruleset->title) }}" maxlength="255" required>

        <label for="guide" class="form-label">Isi panduan (HTML)</label>
        <textarea id="guide" name="guide" class="form-control font-monospace mb-2" rows="14" maxlength="250000" aria-describedby="guideHelp" required>{{ old('guide', $ruleset->guide) }}</textarea>
        <p class="form-text mb-3" id="guideHelp">Gunakan &lt;h2&gt; untuk judul bagian, &lt;p&gt; untuk paragraf, dan &lt;ul&gt; dengan &lt;li&gt; untuk daftar.</p>

        <fieldset class="mb-3">
          <legend class="h5">Poin kalkulator</legend>
          <p class="form-text">Isi 0 jika set atau bonus tidak memberi poin. Perbarui isi panduan jika tabel atau contoh skornya berubah.</p>
          <div class="row g-3">
            @foreach ($labels as $key => $label)
              <div class="col-6 col-md-4">
                <label for="points-{{ $key }}" class="form-label">{{ $label }}</label>
                <input id="points-{{ $key }}" name="points[{{ $key }}]" type="number" min="0" max="100" class="form-control" value="{{ old('points.'.$key, $ruleset->points[$key] ?? 0) }}" required>
              </div>
            @endforeach
            @foreach (['ron_multiplier' => 'Pengali Ron', 'tsumo_multiplier' => 'Pengali Tsumo per lawan'] as $key => $label)
              <div class="col-6 col-md-4">
                <label for="{{ $key }}" class="form-label">{{ $label }}</label>
                <input id="{{ $key }}" name="{{ $key }}" type="number" min="1" max="10" class="form-control" value="{{ old($key, $ruleset->$key) }}" required>
              </div>
            @endforeach
          </div>
        </fieldset>
        <input type="hidden" name="published" value="0">
        <div class="form-check">
          <input id="published" type="checkbox" name="published" value="1" class="form-check-input" @if(old('published', $ruleset->published)) checked @endif>
          <label for="published" class="form-check-label">Terbitkan panduan dan kalkulator</label>
        </div>
      </div>
      <div class="card-footer">
        <button class="btn btn-primary" type="submit">Simpan aturan</button>
      </div>
    </form>

    @if ($ruleset->exists)
      <form method="post" action="{{ route('mahjong-rulesets.destroy', $ruleset) }}" class="mb-4" onsubmit="return confirm('Hapus aturan Mahjong ini?')">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-outline-danger">Hapus aturan</button>
      </form>
    @endif
  </div>
</div>
@endsection
