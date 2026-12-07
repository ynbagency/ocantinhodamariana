@extends('errors.layout')
@section('title','Erro do servidor') @section('code','Erro 500') @section('icon','cafetaria')
@section('heading','Algo correu mal do nosso lado')
@section('message','Tente novamente daqui a pouco. Se quiser encomendar, ligue-nos.')
@section('actions')<a class="btn primary" href="{{ url()->current() }}">Tentar novamente</a>@endsection
