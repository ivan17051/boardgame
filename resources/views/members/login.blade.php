@extends('layouts.public')

@section('title', 'Akun Member')
@section('content')
  <div class="card mx-auto" style="max-width: 28rem">
    <div class="card-body">
      <h1 class="h4 mb-3">{{ isset($token) ? 'Buat kata sandi member' : 'Masuk sebagai member' }}</h1>
      @if (!isset($token) && $errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
      @endif
      <form method="post" @isset($token) id="activation-form" novalidate @endisset action="{{ isset($token) ? route('member.activate', $token) : route('member.authenticate') }}">
        @csrf
        @unless (isset($token))
          <label for="no_hp" class="form-label">Nomor HP</label>
          <input id="no_hp" name="no_hp" class="form-control mb-3" type="tel" autocomplete="username" maxlength="30" value="{{ old('no_hp') }}" required>
        @endunless
        <label for="password" class="form-label">Kata sandi</label>
        <input id="password" name="password" class="form-control @error('password') is-invalid @enderror" type="password" maxlength="72"
               autocomplete="{{ isset($token) ? 'new-password' : 'current-password' }}" @isset($token) minlength="10" aria-describedby="password-help password-error" @endisset required>
        @isset($token)
          <div class="form-text" id="password-help">Gunakan 10–72 karakter.</div>
          <div class="invalid-feedback d-block" id="password-error" aria-live="polite">{{ $errors->first('password') }}</div>
          <label for="password_confirmation" class="form-label mt-3">Ulangi kata sandi</label>
          <input id="password_confirmation" name="password_confirmation" class="form-control @error('password_confirmation') is-invalid @enderror" type="password"
                 autocomplete="new-password" maxlength="72" aria-describedby="confirmation-error" required>
          <div class="invalid-feedback d-block" id="confirmation-error" aria-live="polite">{{ $errors->first('password_confirmation') }}</div>
        @endisset
        <button type="submit" class="btn btn-success mt-3">{{ isset($token) ? 'Simpan kata sandi' : 'Masuk' }}</button>
      </form>
    </div>
  </div>
@endsection

@isset($token)
@push('scripts')
<script>
  (() => {
    const form = document.getElementById('activation-form');
    const password = form.elements.password;
    const confirmation = form.elements.password_confirmation;

    function feedback(field, id, message) {
      document.getElementById(id).textContent = message;
      field.classList.toggle('is-invalid', !!message);
      field.setAttribute('aria-invalid', String(!!message));
    }

    function validatePassword() {
      const remaining = password.minLength - Array.from(password.value).length;
      feedback(password, 'password-error', !password.value ? 'Masukkan kata sandi.' :
        remaining > 0 ? 'Tambahkan ' + remaining + ' karakter lagi.' : '');
    }

    function validateConfirmation() {
      feedback(confirmation, 'confirmation-error', !confirmation.value ? 'Ulangi kata sandi untuk konfirmasi.' :
        confirmation.value !== password.value ? 'Kata sandi belum cocok. Ketik ulang kata sandi yang sama.' : '');
    }

    password.addEventListener('input', () => {
      validatePassword();
      if (confirmation.value) validateConfirmation();
    });
    confirmation.addEventListener('input', validateConfirmation);
    form.addEventListener('submit', event => {
      validatePassword();
      validateConfirmation();
      const invalid = form.querySelector('.is-invalid');
      if (invalid) {
        event.preventDefault();
        invalid.focus();
      }
    });
  })();
</script>
@endpush
@endisset
