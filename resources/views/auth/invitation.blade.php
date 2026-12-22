@extends('auth.layout')
@section('title','Convite')
@section('heading',$invitation?'Olá, '.$invitation->name:'Convite sem efeito')
@section('content')
@if($invitation)
 <p class="lead muted">Recebeu um convite para o backoffice, com o papel <strong>{{ \App\Models\User::ROLES[$invitation->role] ?? $invitation->role }}</strong>. Escolha uma palavra-passe para criar a conta.</p>
 <form method="post" action="{{ route('invitation.accept',$token) }}">@csrf
  <label>Email<input type="email" value="{{ $invitation->email }}" autocomplete="username" readonly></label>
  <label>Palavra-passe <small class="muted">mínimo 12 caracteres</small><input type="password" name="password" autocomplete="new-password" minlength="12" maxlength="72" required autofocus></label>
  <label>Repita a palavra-passe<input type="password" name="password_confirmation" autocomplete="new-password" minlength="12" maxlength="72" required></label>
  <button class="btn primary full" type="submit">Aceitar convite</button>
 </form>
@else
 <p class="lead muted">Este convite expirou, foi cancelado ou já foi usado. Peça um novo a um administrador.</p>
 <a class="btn full" href="{{ route('login') }}">Ir para a entrada</a>
@endif
@endsection
