@extends('layouts.app')
@section('title', 'Catálogo de Series — PelículasTorrent')
@section('description', 'Explora el catálogo de series. Filtra por género, año y calidad.')
@section('content')
@include('partials.catalog', ['items' => $seriesList, 'type' => 'series'])
@endsection
