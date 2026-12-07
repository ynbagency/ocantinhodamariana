@extends('errors.layout')
@section('title','Sessão expirada') @section('code','Sessão expirada') @section('icon','cafetaria')
@section('heading','A página esteve aberta muito tempo')
@section('message','Por segurança, volte atrás, atualize a página e tente de novo. Nada foi gravado.')
@section('actions')<a class="btn primary" href="{{ url()->previous() }}">Voltar atrás</a><a class="btn outline" href="/">Ir para o início</a>@endsection
