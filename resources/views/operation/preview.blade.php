@extends('operation.layout')
@section('title','Pré-visualizar')
@section('shell','shell')
@section('content')
<a href="{{ route('operation.dashboard') }}">← Voltar</a><div class="brand" style="margin-top:24px">PRÉ-VISUALIZAÇÃO</div><h1>{{ $channel==='tv'?'TV':'Site' }}</h1><p class="muted">Esta pré-visualização usa o rascunho atual. Publicar continua a ser uma ação separada.</p>@if($channel==='tv')<div class="previewframe"><iframe src="{{ route('operation.preview.tv-screen') }}" title="Pré-visualização da televisão" loading="lazy"></iframe></div><p class="muted" style="margin-top:12px">É a mesma página que o Raspberry Pi mostra, com o rascunho de hoje. As fotografias e os conteúdos rodam como na sala.</p>@else<div class="hero"><div class="brand" style="color:#E8D6B8">O CANTINHO DA MARIANA</div><h1>Hoje sabe bem ficar por aqui.</h1><p>Comida simples, feita para a mesa e para a conversa.</p></div><section class="card"><h2>Pratos de hoje</h2>@forelse($menu?->items??[] as $item)<div class="dish"><strong>{{ $item->name }}</strong></div>@empty<p class="muted">Pergunte-nos pelos pratos de hoje.</p>@endforelse</section>@endif
@endsection
