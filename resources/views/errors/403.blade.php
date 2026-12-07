@extends('errors.layout')
@section('title','Sem acesso') @section('code','Erro 403') @section('icon','cafetaria')
@section('heading','Esta página não está disponível para si')
@section('message','Se precisa de acesso, peça a quem gere o restaurante.')
@section('actions')<a class="btn primary" href="/">Ir para o início</a>@endsection
