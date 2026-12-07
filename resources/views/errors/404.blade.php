@extends('errors.layout')
@section('title','Página não encontrada') @section('code','Erro 404')
@section('heading','Esta página não existe')
@section('message','Pode ter mudado de sítio. Veja os pratos de hoje ou a carta.')
@section('actions')<a class="btn primary" href="/">Ver pratos de hoje</a><a class="btn outline" href="/menu">Ver a carta</a>@endsection
