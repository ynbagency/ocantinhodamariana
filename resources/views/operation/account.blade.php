@extends('operation.layout')
@section('title','A minha conta')
@section('shell','shell')
@section('content')
<header class="topbar"><div><p class="brand">CONTA</p><h1>A minha conta</h1></div></header>
@if(session('status'))<div class="notice" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="alert error" role="alert">{{ $errors->first() }}</div>@endif
<section class="card"><p><strong>{{ $user->name }}</strong><br><span class="muted">{{ $user->email }} · {{ \App\Models\User::ROLES[$user->role]??$user->role }}</span></p></section>

@if($codes=session('recovery_codes'))
<section class="card" role="status" aria-labelledby="codigos">
<h2 id="codigos">Guarde os códigos de recuperação</h2>
<p class="muted">Só aparecem agora. Cada um serve uma vez, se perder o telemóvel. Guarde-os fora do telemóvel.</p>
<ul class="recovery-codes">@foreach($codes as $code)<li><code>{{ $code }}</code></li>@endforeach</ul>
</section>
@endif

<section class="card" aria-labelledby="dois-passos">
<h2 id="dois-passos">Verificação em dois passos</h2>
@if($user->hasTwoFactor())
 <p><span class="badge ok">Ligada</span> <span class="muted">Restam {{ count($user->two_factor_recovery_codes??[]) }} códigos de recuperação.</span></p>
 <form method="post" action="{{ route('operation.account.recovery-codes') }}" class="form-grid">@csrf
  <label class="span-2">Palavra-passe atual<input type="password" name="current_password" autocomplete="current-password" required></label>
  <div class="actions span-2"><button class="btn">Criar códigos novos</button><button class="btn danger" formaction="{{ route('operation.account.two-factor.disable') }}">Desligar</button></div>
 </form>
@elseif($pending)
 <p>Leia o código com uma aplicação de autenticação, por exemplo Google Authenticator ou Microsoft Authenticator.</p>
 <img class="qr" src="{{ $qr }}" width="220" height="220" alt="Código QR para a aplicação de autenticação">
 <p><a class="btn sm" href="{{ $uri }}">Abrir na aplicação deste telemóvel</a></p>
 <p class="muted">Ou escreva esta chave: <code class="secret">{{ trim(chunk_split($user->two_factor_secret,4,' ')) }}</code></p>
 <form method="post" action="{{ route('operation.account.two-factor.confirm') }}" class="form-grid">@csrf
  <label class="span-2">Código de 6 dígitos<input name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required></label>
  <button class="btn primary span-2">Ligar verificação</button>
 </form>
@else
 <p class="muted">Além da palavra-passe, pede um código do telemóvel ao entrar. Recomendado para administradores.</p>
 <form method="post" action="{{ route('operation.account.two-factor.start') }}" class="form-grid">@csrf
  <label class="span-2">Palavra-passe atual<input type="password" name="current_password" autocomplete="current-password" required></label>
  <button class="btn primary span-2">Configurar</button>
 </form>
@endif
</section>

<section class="card" aria-labelledby="palavra-passe">
<h2 id="palavra-passe">Mudar palavra-passe</h2>
<form method="post" action="{{ route('operation.account.password') }}" class="form-grid">@csrf
 <label class="span-2">Palavra-passe atual<input type="password" name="current_password" autocomplete="current-password" required></label>
 <label>Palavra-passe nova <small class="muted">mínimo 12 caracteres</small><input type="password" name="password" autocomplete="new-password" minlength="12" maxlength="72" required></label>
 <label>Repita a palavra-passe<input type="password" name="password_confirmation" autocomplete="new-password" minlength="12" maxlength="72" required></label>
 <button class="btn primary span-2">Mudar palavra-passe</button>
</form>
</section>
@endsection
