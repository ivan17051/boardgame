@extends('layouts.public')

@section('title', 'Akun Member')
@section('content')
  <div class="card mx-auto" style="max-width: 28rem">
    <div class="card-body">
      <h1 class="h4 mb-3">{{ isset($token) ? 'Buat kata sandi member' : 'Masuk sebagai member' }}</h1>
      @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
      @endif
      <form method="post" action="{{ isset($token) ? route('member.activate', $token) : route('member.authenticate') }}">
        @csrf
        @unless (isset($token))
          <label for="no_hp" class="form-label">Nomor HP</label>
          <input id="no_hp" name="no_hp" class="form-control mb-3" type="tel" autocomplete="username" maxlength="30" value="{{ old('no_hp') }}" required>
        @endunless
        <label for="password" class="form-label">Kata sandi</label>
        <input id="password" name="password" class="form-control mb-3" type="password" maxlength="72"
               autocomplete="{{ isset($token) ? 'new-password' : 'current-password' }}" @if(isset($token)) minlength="10" @endif required>
        @isset($token)
          <label for="password_confirmation" class="form-label">Ulangi kata sandi</label>
          <input id="password_confirmation" name="password_confirmation" class="form-control mb-3" type="password"
                 autocomplete="new-password" minlength="10" maxlength="72" required>
        @endisset
        <button type="submit" class="btn btn-success">{{ isset($token) ? 'Simpan kata sandi' : 'Masuk' }}</button>
      </form>
    </div>
  </div>
@endsection
