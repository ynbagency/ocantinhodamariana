@extends('auth.layout')
@section('title','Confirmar entrada')
@section('heading','Confirme que é você')
@section('content')
 <p class="lead muted">Abra a aplicação de autenticação no telemóvel e escreva o código de 6 dígitos. O código muda a cada 30 segundos.</p>
 <form method="post" action="{{ route('login.two-factor.verify') }}">@csrf
  <label>Código<input name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required autofocus></label>
  <button class="btn primary full" type="submit">Confirmar</button>
 </form>
 <details class="auth-link"><summary>Usar um código de recuperação</summary>
  <form method="post" action="{{ route('login.two-factor.verify') }}">@csrf
   <label>Código de recuperação<input name="code" autocomplete="off" autocapitalize="none" spellcheck="false" maxlength="40" required placeholder="xxxx-xxxx-xxxx"></label>
   <button class="btn full" type="submit">Entrar com este código</button>
  </form>
 </details>
 <p class="auth-link"><a href="{{ route('login') }}">Voltar a entrar</a></p>
@endsection
