@extends('operation.layout')
@section('title','Conteúdos')
@section('shell','app-shell')
@section('content')
@php($isEdit=$editing->exists)
@php($types=['food'=>'Comida','bulgaria'=>'Bulgária','mariana'=>'Mariana','service'=>'Serviço','promotion'=>'Promoção'])
<header class="topbar"><div><small>OPERAÇÃO</small><h1>Conteúdos da TV</h1></div><div class="actions"><a class="btn secondary" href="{{ route('operation.media') }}">Fotografias</a><a class="btn secondary" href="{{ route('operation.dashboard') }}">Voltar</a></div></header>
@if(session('status'))<div class="notice">{{ session('status') }}</div>@endif
@if($errors->any())<div class="alert error">{{ $errors->first() }}</div>@endif
<section class="card"><h2>{{ $isEdit?'Editar conteúdo':'Novo conteúdo' }}</h2>
<form method="post" action="{{ $isEdit?route('operation.editorial.update',$editing):route('operation.editorial.store') }}" class="form-grid">@csrf
<label>Família<select name="type">@foreach($types as $value=>$label)<option value="{{ $value }}" @selected(old('type',$editing->type)===$value)>{{ $label }}</option>@endforeach</select></label>
<label>Título<input name="title" maxlength="120" required value="{{ old('title',$editing->title) }}"></label>
<label>Etiqueta<input name="eyebrow" maxlength="60" value="{{ old('eyebrow',$editing->eyebrow) }}"></label>
<label>Fotografia<select name="media_asset_id"><option value="">Sem fotografia</option>@foreach($media as $asset)<option value="{{ $asset->id }}" @selected((string)old('media_asset_id',$editing->media_asset_id)===(string)$asset->id)>{{ $asset->title ?: 'Imagem '.$asset->id }}</option>@endforeach</select></label>
<label class="span-2">Texto<textarea name="body" maxlength="600" rows="4">{{ old('body',$editing->body) }}</textarea></label>
<label>Duração (s)<input type="number" name="duration_seconds" value="{{ old('duration_seconds',$editing->duration_seconds) }}" min="8" max="30"></label>
<label>Peso<input type="number" name="weight" value="{{ old('weight',$editing->weight) }}" min="1" max="100"></label>
<label>Início<input type="datetime-local" name="starts_at" value="{{ old('starts_at',$editing->starts_at?->format('Y-m-d\TH:i')) }}"></label>
<label>Fim<input type="datetime-local" name="ends_at" value="{{ old('ends_at',$editing->ends_at?->format('Y-m-d\TH:i')) }}"></label>
<label><input type="checkbox" name="active" value="1" @checked(old('active',$editing->active))> Ativo</label>
<div class="actions"><button class="btn primary">{{ $isEdit?'Guardar alterações':'Guardar' }}</button>@if($isEdit)<a class="btn secondary" href="{{ route('operation.editorial') }}">Cancelar</a>@endif</div></form>
@if($isEdit)<form method="post" action="{{ route('operation.editorial.destroy',$editing) }}" style="margin-top:16px">@csrf<button class="btn secondary">Apagar este conteúdo</button></form>@endif
</section>
<section class="card"><h2>Biblioteca editorial</h2><div class="content-list">@forelse($items as $item)<article class="content-row"><div class="content-main">@if($item->media)<img class="content-thumb" src="{{ $item->media->operatorUrl('thumb') }}" alt="">@endif<div><small>{{ mb_strtoupper($types[$item->type]??$item->type) }} · {{ $item->active?'Ativo':'Inativo' }}</small><strong>{{ $item->title }}</strong><p>{{ $item->body }}</p></div></div><div class="actions"><a class="btn secondary" href="{{ route('operation.editorial.edit',$item) }}">Editar</a><form method="post" action="{{ route('operation.editorial.toggle',$item) }}">@csrf<button class="btn secondary">{{ $item->active?'Desativar':'Ativar' }}</button></form></div></article>@empty<p>Ainda não existem conteúdos editoriais.</p>@endforelse</div></section>
@endsection
