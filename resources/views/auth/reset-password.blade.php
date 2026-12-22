@extends('auth.layout')
@section('title','Nova palavra-passe')
@section('heading','Nova palavra-passe')
@section('content')
 <form method="post" action="{{ route('password.update') }}">@csrf
  <input type="hidden" name="token" value="{{ $token }}">
  <label>Email<input type="email" name="email" value="{{ old('email',$email) }}" autocomplete="username" required readonly></label>
  <label>Palavra-passe nova <small class="muted">mínimo 12 caracteres</small><input type="password" name="password" autocomplete="new-password" minlength="12" maxlength="72" required autofocus></label>
  <label>Repita a palavra-passe<input type="password" name="password_confirmation" autocomplete="new-password" minlength="12" maxlength="72" required></label>
  <button class="btn primary full" type="submit">Guardar palavra-passe</button>
 </form>
 <p class="auth-link"><a href="{{ route('password.request') }}">Pedir outra ligação</a></p>
@endsection
