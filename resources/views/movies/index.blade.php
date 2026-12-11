@extends('layouts.app')
@section('title', 'Catálogo de Películas — PelículasTorrent')
@section('description', 'Explora el catálogo de películas. Filtra por género, año y calidad.')
@section('content')
@include('partials.catalog', ['items' => $movies, 'type' => 'movie'])
@endsection
