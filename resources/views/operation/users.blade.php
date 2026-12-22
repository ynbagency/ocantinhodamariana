@extends('operation.layout')
@section('title','Utilizadores')
@section('shell','shell')
@section('content')
<header class="topbar"><div><p class="brand">ADMINISTRAÇÃO</p><h1>Utilizadores</h1></div></header>
@if(session('status'))<div class="notice" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="alert error" role="alert">{{ $errors->first() }}</div>@endif
@if($link=session('link'))
<section class="card" role="status" aria-labelledby="ligacao">
<h2 id="ligacao">{{ $link['title'] }}</h2>
<p class="muted">Esta ligação só aparece agora. É válida durante {{ $link['validity'] }} e só pode ser usada uma vez. Entregue-a apenas à própria pessoa.</p>
<label>Ligação<input class="one-time-link" value="{{ $link['url'] }}" readonly onfocus="this.select()"></label>
</section>
@endif

<section class="card" aria-labelledby="convidar">
<h2 id="convidar">Convidar pessoa</h2>
<form method="post" action="{{ route('operation.users.invite') }}" class="form-grid">@csrf
 <label>Nome<input name="name" required maxlength="120" value="{{ old('name') }}"></label>
 <label>Email<input type="email" name="email" required maxlength="255" autocomplete="off" value="{{ old('email') }}"></label>
 <fieldset class="span-2 role-choice"><legend>Papel</legend>
  <label class="check"><input type="radio" name="role" value="operator" @checked(old('role','operator')==='operator')><span><b>Operador</b><small>Pratos de hoje, carta, conteúdos, fotografias e clientes.</small></span></label>
  <label class="check"><input type="radio" name="role" value="admin" @checked(old('role')==='admin')><span><b>Administrador</b><small>Tudo, incluindo utilizadores, ecrãs, definições e recompensas.</small></span></label>
 </fieldset>
 <button class="btn primary span-2">Criar convite</button>
</form>
</section>

@if($invitations->isNotEmpty())
<section class="card" aria-labelledby="convites">
<h2 id="convites">Convites por aceitar</h2>
@foreach($invitations as $invitation)
<div class="statusrow"><div><strong>{{ $invitation->name }}</strong><div class="muted">{{ $invitation->email }} · {{ \App\Models\User::ROLES[$invitation->role]??$invitation->role }}</div></div>
 <span class="badge {{ $invitation->isExpired()?'off':'warn' }}">{{ $invitation->isExpired()?'Expirado':'Pendente' }}</span>
 <form method="post" action="{{ route('operation.users.invitation.cancel',$invitation) }}">@csrf<button class="btn sm">Cancelar<span class="sr-only"> convite de {{ $invitation->name }}</span></button></form></div>
@endforeach
</section>
@endif

<section class="card" aria-labelledby="contas">
<h2 id="contas">Contas</h2>
@foreach($users as $user)
<details class="user-row"><summary>
 <span class="grow"><strong>{{ $user->name }}</strong>@if($user->is(auth()->user())) (você)@endif<span class="muted">{{ $user->email }}</span>
 <span class="muted">@if($user->isDisabled())Desativado {{ $user->disabled_at->diffForHumans() }}@elseif($user->last_login_at)Entrou {{ $user->last_login_at->diffForHumans() }}@else Ainda sem registo de entrada @endif · 2 passos {{ $user->hasTwoFactor()?'ligado':'desligado' }}</span></span>
 <span class="badge {{ $user->isDisabled()?'off':'ok' }}">{{ $user->isDisabled()?'Sem acesso':(\App\Models\User::ROLES[$user->role]??$user->role) }}</span></summary>
 @if($user->is(auth()->user()))
 <p><a class="btn sm" href="{{ route('operation.account') }}">A minha conta</a></p>
 @else
 <div class="user-actions">
  <form method="post" action="{{ route('operation.users.role',$user) }}">@csrf<label>Papel<select name="role">@foreach(\App\Models\User::ROLES as $value=>$label)<option value="{{ $value }}" @selected($user->role===$value)>{{ $label }}</option>@endforeach</select></label><button class="btn sm">Mudar papel</button></form>
  @unless($user->isDisabled())<form method="post" action="{{ route('operation.users.reset-link',$user) }}">@csrf<button class="btn sm">Criar ligação de recuperação</button></form>@endunless
  @if($user->hasTwoFactor())<form method="post" action="{{ route('operation.users.two-factor',$user) }}">@csrf<button class="btn sm">Desligar 2 passos</button></form>@endif
  <form method="post" action="{{ route('operation.users.toggle',$user) }}">@csrf<button class="btn sm {{ $user->isDisabled()?'':'danger' }}">{{ $user->isDisabled()?'Voltar a dar acesso':'Desativar conta' }}</button></form>
 </div>
 @endif
</details>
@endforeach
<p class="muted">Desativar tira o acesso e termina as sessões abertas. O histórico de quem fez o quê mantém-se.</p>
</section>
@endsection
