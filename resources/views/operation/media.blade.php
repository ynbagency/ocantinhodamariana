@extends('operation.layout')
@section('title','Fotografias')
@section('shell','app-shell')
@section('content')

<header class="topbar"><div><small>OPERAÇÃO</small><h1>Fotografias</h1></div></header>
@if(session('status'))<div class="notice" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="alert error" role="alert">{{ $errors->first() }}</div>@endif
<section class="card"><h2>Adicionar fotografia</h2>
<form method="post" enctype="multipart/form-data" action="{{ route('operation.media.store') }}" class="form-grid">@csrf
<label class="span-2">Imagem<input type="file" name="image" accept="image/jpeg,image/png,image/webp" required><small>JPEG, PNG ou WebP · máximo 12 MB e 40 megapíxeis</small></label>
<label>Título<input name="title" maxlength="120"><small>Só para a encontrar aqui. Ex.: «Picanha na grelha».</small></label>
<label>Descrição para quem não vê a imagem<input name="alt_text" maxlength="160"><small>O que se vê na fotografia, numa frase. Ex.: «Picanha fatiada com arroz e batata frita». Se ficar vazio, usamos o nome do prato.</small></label>
<label>Ponto focal horizontal<input type="number" name="focal_x" min="0" max="1" step=".01" value=".5"></label>
<label>Ponto focal vertical<input type="number" name="focal_y" min="0" max="1" step=".01" value=".5"></label>
<div><button class="btn primary">Carregar fotografia</button></div></form></section>
<section class="card"><div class="section-head"><div><h2>Biblioteca</h2><p class="muted">O original fica guardado em privado. O site e a TV usam versões redimensionadas, sem metadados de localização. Só fotografias usadas em pratos ou conteúdos ficam visíveis ao público.</p></div></div>
<div class="media-grid">@forelse($assets as $asset)
<article class="media-card">
<img src="{{ $asset->operatorUrl('thumb') }}" alt="{{ $asset->alt_text ?? '' }}" style="object-position:{{ $asset->focal_x*100 }}% {{ $asset->focal_y*100 }}%">
<div class="media-meta"><strong>{{ $asset->title }}</strong><small>{{ $asset->width }}×{{ $asset->height }} · {{ number_format($asset->size_bytes/1024/1024,1,',','.') }} MB</small>
@if(!$asset->alt_text)<small class="badge warn" style="justify-self:start">Sem descrição</small>@endif
<form method="post" action="{{ route('operation.media.focus',$asset) }}" class="focus-form">@csrf
<label style="grid-column:1/-1">Descrição<input name="alt_text" maxlength="160" value="{{ $asset->alt_text }}" placeholder="O que se vê na fotografia"></label>
<label>Foco X<input type="number" name="focal_x" min="0" max="1" step=".01" value="{{ $asset->focal_x }}"></label>
<label>Foco Y<input type="number" name="focal_y" min="0" max="1" step=".01" value="{{ $asset->focal_y }}"></label>
<button class="btn sm">Guardar</button></form>
<a class="btn sm danger" href="{{ route('operation.media.delete',$asset) }}">Apagar</a></div></article>
@empty<p>Ainda não existem fotografias.</p>@endforelse</div>
{{ $assets->links() }}</section>
@endsection
