@extends('auth.layout')
@section('title','Recuperar acesso')
@section('heading',session('sent')?'Veja o seu email':'Recuperar acesso')
@section('content')
@if(session('sent'))
 <p class="lead muted" role="status">Se existir uma conta com este email, enviámos uma ligação para criar uma palavra-passe nova. A ligação é válida durante {{ config('auth.passwords.users.expire') }} minutos.</p>
 <p class="muted">Não chegou? Veja a pasta de lixo ou peça a um administrador uma ligação de recuperação.</p>
 <a class="btn full" href="{{ route('login') }}">Voltar a entrar</a>
@else
 <p class="lead muted">Escreva o email com que entra. Enviamos uma ligação para criar uma palavra-passe nova.</p>
 <form method="post" action="{{ route('password.email') }}">@csrf
  <label>Email<input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus></label>
  <button class="btn primary full" type="submit">Enviar ligação</button>
 </form>
 <p class="auth-link"><a href="{{ route('login') }}">Voltar a entrar</a></p>
@endif
@endsection
