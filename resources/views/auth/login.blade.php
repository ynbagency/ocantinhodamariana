@extends('auth.layout')
@section('title','Entrar')
@section('heading',now()->hour<5?'Boa noite.':(now()->hour<13?'Bom dia.':(now()->hour<20?'Boa tarde.':'Boa noite.')))
@section('content')
 <p class="lead muted">Entre para atualizar os pratos e publicar.</p>
 <form method="post" action="{{ route('login.store') }}">@csrf
  <label>Email<input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus></label>
  <label>Palavra-passe<input type="password" name="password" autocomplete="current-password" required></label>
  <label class="check" style="display:flex;flex-direction:row;gap:12px;align-items:center;font-weight:400;min-height:44px"><input type="checkbox" name="remember" value="1">Manter sessão iniciada neste dispositivo</label>
  <button class="btn primary full" type="submit">Entrar</button>
 </form>
 <p class="auth-link"><a href="{{ route('password.request') }}">Esqueceu-se da palavra-passe?</a></p>
@endsection
