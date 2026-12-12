@extends('layouts.public')

@section('title', 'Profil Member')
@section('content')
  <h1 class="h3 mb-3">Profil member</h1>
  <div class="row g-3">
    <aside class="col-lg-4 col-xl-3">
      <div class="card"><div class="card-body text-center">
        @include('members.profile', ['photoUrl' => route('member.photo')])
        <hr>
        <form id="score-code-form" method="post" action="{{ route('member.score-code') }}" data-no-loading>
          @csrf
          <button type="submit" class="btn btn-outline-success w-100">Buat kode skor</button>
          <output class="d-block fs-4 fw-bold mt-2" aria-live="polite"></output>
          <p class="small text-secondary mb-0">Berikan nomor HP dan kode ini hanya kepada pencatat skor di meja Anda. Kode berlaku sekali selama 10 menit. Kode baru menggantikan kode sebelumnya.</p>
        </form>
      </div></div>
    </aside>
    <section class="col-lg-8 col-xl-9">
      <div class="card"><div class="card-body">
        <h2 class="h5 mb-3">Riwayat transaksi</h2>
        @include('members.transactions')
      </div></div>
      @include('members.score-history')
    </section>
  </div>
@endsection

@push('scripts')
<script>
  document.getElementById('score-code-form').addEventListener('submit', async function (event) {
    event.preventDefault();
    const button = this.querySelector('button');
    const output = this.querySelector('output');
    button.disabled = true;
    output.textContent = '';
    try {
      const response = await fetch(this.action, {
        method: 'POST', body: new FormData(this), headers: { Accept: 'application/json' }
      });
      if (!response.ok) throw new Error();
      output.textContent = (await response.json()).code;
    } catch {
      output.textContent = 'Gagal membuat kode. Muat ulang profil dan coba lagi.';
    } finally {
      button.disabled = false;
    }
  });
</script>
@endpush
