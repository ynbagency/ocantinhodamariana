@extends('operation.layout')
@section('title',$title)
@section('content')
<section class="card confirm" aria-labelledby="confirm-title">
 @if($image)<img src="{{ $image }}" alt="">@else<i class="ico" style="--i:url(/assets/cafetaria.svg)" aria-hidden="true"></i>@endif
 <h1 id="confirm-title" style="font-size:30px">{{ $heading }}</h1>
 <p class="muted">{{ $message }}</p>
 <div class="actions">
  @if($action)<form method="post" action="{{ $action }}">@csrf<button class="btn danger solid">{{ $confirm }}</button></form>@endif
  <a class="btn" href="{{ $cancel }}">{{ $action ? 'Cancelar' : 'Voltar' }}</a>
 </div>
</section>
@endsection
