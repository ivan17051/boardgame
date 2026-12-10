@extends('layouts.layout')

@section('content')
@php
  $inputGuide = json_decode((string) old('guide'), true);
  $inputGuide = is_array($inputGuide)
      && is_string($inputGuide['intro'] ?? null)
      && is_string($inputGuide['instructions'] ?? null)
      && is_array($inputGuide['examples'] ?? null)
      ? $inputGuide : $guide;
@endphp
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
    <form method="post" action="{{ $ruleset->exists ? route('mahjong-rulesets.update', $ruleset) : route('mahjong-rulesets.store') }}" class="card mb-3" id="mahjongRulesetWizard">
      @csrf
      @if ($ruleset->exists)
        @method('PUT')
      @endif
      <div class="card-body">
        <label for="title" class="form-label">Judul aturan</label>
        <input id="title" name="title" class="form-control mb-3" value="{{ old('title', $ruleset->title) }}" maxlength="255" required>

        <div class="d-flex flex-wrap align-items-center gap-3 mb-2">
          <input type="hidden" name="published" value="0">
          <div class="form-check mb-0">
            <input id="published" type="checkbox" name="published" value="1" class="form-check-input" @if(old('published', $ruleset->published)) checked @endif>
            <label for="published" class="form-check-label">Terbitkan panduan dan kalkulator</label>
          </div>
          <button type="button" class="btn btn-sm btn-outline-secondary" id="guideMobilePreview"
                  data-url="{{ route('mahjong-rulesets.preview-guide') }}">Pratinjau ponsel</button>
        </div>
        <p class="form-text" id="guideMobileStatus" role="status"></p>
        <article id="guideMobileContent" class="guide-card mt-2" style="max-width: 360px" hidden></article>

        <ol class="nav nav-pills gap-2 mb-4" aria-label="Langkah pengaturan" data-wizard-progress hidden>
          @foreach (['Isi panduan', 'Nilai bawaan, bonus, dan pengali', 'Contoh ubin'] as $label)
            <li class="nav-item"><button type="button" class="nav-link" data-wizard-label>{{ $loop->iteration }}. {{ $label }}</button></li>
          @endforeach
        </ol>

        <section data-wizard-step>
          <h2 class="h5" tabindex="-1">Isi panduan</h2>
          <label for="guideIntro" class="form-label">Pengantar</label>
          <textarea id="guideIntro" class="form-control mb-3" rows="3" maxlength="5000">{{ \App\Support\MahjongGuideHtml::textHtml($inputGuide['intro'] ?? '', ! empty($inputGuide['rich_text'])) }}</textarea>

          <label for="guideInstructions" class="form-label">Cara bermain dan ketentuan</label>
          <textarea id="guideInstructions" class="form-control mb-3" rows="20" maxlength="20000">{{ \App\Support\MahjongGuideHtml::textHtml($inputGuide['instructions'] ?? '', ! empty($inputGuide['rich_text'])) }}</textarea>
        </section>

        <section data-wizard-step>
          <h2 class="h5" tabindex="-1">Nilai bawaan, bonus, dan pengali</h2>
          <p class="form-text">Nilai bawaan berlaku ketika tidak ada poin khusus untuk susunan yang sama.</p>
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

        </section>

        <section data-wizard-step>
          <h2 class="h5" tabindex="-1">Contoh ubin</h2>
          @include('mahjong-rulesets.guide-editor')
        </section>
      </div>
      <div class="card-footer d-flex gap-2">
        <button class="btn btn-outline-secondary" type="button" data-wizard-back hidden>Sebelumnya</button>
        <button class="btn btn-primary" type="button" data-wizard-next hidden>Selanjutnya</button>
        <button class="btn btn-primary" type="submit" data-wizard-save>Simpan aturan</button>
      </div>
    </form>

    @if ($ruleset->exists)
      <form method="post" action="{{ route('mahjong-rulesets.duplicate', $ruleset) }}" class="mb-2">
        @csrf
        <button type="submit" class="btn btn-outline-primary">Salin sebagai draf</button>
      </form>
      <form method="post" action="{{ route('mahjong-rulesets.destroy', $ruleset) }}" class="mb-4" onsubmit="return confirm('Hapus aturan Mahjong ini?')">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-outline-danger">Hapus aturan</button>
      </form>
    @endif
  </div>
</div>
@endsection


@push('scripts')
<script>
  (() => {
    const form = document.getElementById('mahjongRulesetWizard');
    const steps = Array.from(form.querySelectorAll('[data-wizard-step]'));
    const labels = Array.from(form.querySelectorAll('[data-wizard-label]'));
    const back = form.querySelector('[data-wizard-back]');
    const next = form.querySelector('[data-wizard-next]');
    const save = form.querySelector('[data-wizard-save]');
    let current = 0;

    function show(index, focus = true) {
      current = index;
      steps.forEach((step, position) => {
        const active = position === index;
        step.hidden = !active;
        labels[position].classList.toggle('active', active);
        if (active) labels[position].setAttribute('aria-current', 'step');
        else labels[position].removeAttribute('aria-current');
      });
      back.hidden = index === 0;
      next.hidden = index === steps.length - 1;
      save.hidden = !next.hidden;
      if (focus) steps[index].querySelector('h2').focus();
    }

    function advance() {
      const invalid = steps[current].querySelector('input:invalid, textarea:invalid, select:invalid');
      if (invalid) invalid.reportValidity();
      else show(current + 1);
    }

    labels.forEach((label, index) => label.addEventListener('click', () => show(index)));
    back.addEventListener('click', () => show(current - 1));
    next.addEventListener('click', advance);
    form.addEventListener('invalid', (event) => {
      const index = steps.findIndex((step) => step.contains(event.target));
      if (index !== -1 && index !== current) show(index, false);
    }, true);
    form.addEventListener('submit', (event) => {
      if (current < steps.length - 1) {
        event.preventDefault();
        advance();
      }
    }, true);

    form.querySelector('[data-wizard-progress]').hidden = false;
    show(0, false);
  })();
</script>
@endpush
