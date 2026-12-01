@extends('operation.layout')
@section('title','Ecrãs')
@section('shell','shell')
@section('content')
<header class="topbar"><div><p class="brand">ADMINISTRAÇÃO</p><h1>Ecrãs</h1></div><a class="btn" href="{{ route('operation.dashboard') }}">Voltar</a></header>
@if(session('status'))<div class="notice" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="alert error" role="alert">{{ $errors->first() }}</div>@endif

<section class="card" aria-labelledby="lista">
<h2 id="lista">Estado agora</h2>
@forelse($screens as $screen)
@php([$text,$class]=$screen->healthLabel())
<a class="statusrow" href="{{ route('operation.screens.show',$screen) }}" style="text-decoration:none">
  <div><strong>{{ $screen->name }}</strong>
    <div class="muted">@if(!$screen->enabled)Desativado · @endif{{ $screen->last_seen_at?'Último contacto '.$screen->last_seen_at->diffForHumans():'Ainda sem contacto' }}</div></div>
  <span class="badge {{ $screen->enabled?$class:'' }}"><span class="dot"></span>{{ $screen->enabled?$text:'Desativado' }}</span>
</a>
@empty<p class="muted">Ainda não há ecrãs registados. Registe a televisão abaixo e copie a configuração para o Raspberry Pi.</p>@endforelse
</section>

<section class="card" aria-labelledby="novo">
<h2 id="novo">Registar ecrã</h2>
<p class="muted">Gera a configuração do Raspberry Pi. O código de acesso só é mostrado uma vez.</p>
<form method="post" action="{{ route('operation.screens.store') }}" class="form-grid">@csrf
  <label class="span-2">Nome do ecrã<input name="name" required maxlength="120" placeholder="Sala principal" value="{{ old('name') }}"></label>
  <button class="btn primary span-2">Registar ecrã</button>
</form>
</section>
@endsection
