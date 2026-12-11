@extends('account.shell')
@section('account-content')
<div class="account-heading">
    <div>
        <h1 id="account-title">Para ti</h1>
        <p>{{ $result['personalized'] ? 'Títulos elegidos a partir de tu lista y de las fichas visitadas recientemente.' : 'Una selección editorial para que encuentres tu próxima historia.' }}</p>
    </div>
</div>
<section class="account-personalization" aria-labelledby="personalization-heading">
    <div>
        <h2 id="personalization-heading">Recomendaciones personales</h2>
        <p>Usamos solo Mi lista y tus fichas visitadas durante 30 días. Nunca se usan búsquedas, comentarios ni descargas.</p>
    </div>
    <div class="account-personalization__actions">
        <form method="POST" action="{{ route('account.recommendations.preferences') }}">
            @csrf
            @method('PATCH')
            <input type="hidden" name="enabled" value="{{ auth()->user()->personalized_recommendations ? '0' : '1' }}">
            <button class="series-button series-button--secondary" type="submit">{{ auth()->user()->personalized_recommendations ? 'Desactivar personalización' : 'Activar personalización' }}</button>
        </form>
        <form method="POST" action="{{ route('account.recommendations.history.destroy') }}">
            @csrf
            @method('DELETE')
            <button class="account-remove" type="submit">Borrar historial</button>
        </form>
    </div>
</section>
<nav class="account-filters" aria-label="Filtrar recomendaciones">
    @foreach(['' => 'Todo', 'movie' => 'Películas', 'series' => 'Series'] as $value => $label)
    <a href="{{ route('account.recommendations', $value ? ['type' => $value] : []) }}" @if(request('type', '') === $value) aria-current="true" @endif>{{ $label }}</a>
    @endforeach
</nav>
@if($entries->isEmpty())
<div class="account-empty">
    <x-heroicon-o-sparkles class="size-8" />
    <h2>Aún estamos conociendo tus gustos</h2>
    <p>Guarda o visita algunas fichas para crear una selección personal. Mientras tanto, explora el catálogo.</p>
    <a class="series-button series-button--primary" href="{{ route('home') }}">Explorar el catálogo</a>
</div>
@else
<div class="account-saved-grid">
    @foreach($entries as $item)
    <div class="account-saved-item">
        @include('partials.catalog-card', ['item' => $item, 'type' => $item instanceof \App\Models\Series ? 'series' : 'movie'])
    </div>
    @endforeach
</div>
{{ $entries->links() }}
@endif
@endsection
