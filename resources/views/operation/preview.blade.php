@extends('operation.layout')
@section('title','Pré-visualizar')
@section('shell','shell')
@section('content')
<a href="{{ route('operation.dashboard') }}">← Voltar</a><p class="brand" style="margin-top:24px">PRÉ-VISUALIZAÇÃO</p><h1>{{ $channel==='tv'?'TV':'Site' }}</h1>
<p class="muted">Usa o último rascunho guardado. Só fica público quando publicar.</p>
@if($channel==='tv')
<div class="previewframe"><iframe src="{{ route('operation.preview.tv-screen') }}" title="Pré-visualização da televisão" loading="lazy"></iframe></div><p class="muted" style="margin-top:12px">É a mesma página que o Raspberry Pi mostra, com o rascunho de hoje. As fotografias e os conteúdos rodam como na sala.</p>
@else
<div class="phoneframe"><iframe src="{{ route('operation.preview.site-screen') }}" title="Pré-visualização da página inicial no telemóvel"></iframe></div>
<p class="muted">É a página inicial verdadeira, no tamanho de um telemóvel. As ligações lá dentro abrem o site já publicado.</p>
<a class="btn full" href="{{ route('operation.preview.site-screen') }}" target="_blank" rel="noopener">Abrir em página inteira</a>
@endif
@endsection
