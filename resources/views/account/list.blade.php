@extends('account.shell')
@section('account-content')
<div class="account-heading"><div><h1 id="account-title">Mi lista</h1><p>Tus próximas películas y series, en un solo lugar. Solo tú puedes ver esta lista.</p></div></div>
<nav class="account-filters" aria-label="Filtrar mi lista">@foreach(['' => 'Todo', 'movie' => 'Películas', 'series' => 'Series'] as $value => $label)<a href="{{ route('account.list', $value ? ['type' => $value] : []) }}" @if(request('type', '') === $value) aria-current="true" @endif>{{ $label }}</a>@endforeach</nav>
@if($entries->isEmpty())<div class="account-empty"><x-heroicon-o-bookmark class="size-8" /><h2>Una buena historia merece guardarse</h2><p>Usa «Guardar» en cualquier película o serie. La encontrarás aquí cuando quieras volver.</p><a class="series-button series-button--primary" href="{{ route('home') }}">Explorar el catálogo</a></div>@else
<div class="account-saved-grid">@foreach($entries as $entry)<div class="account-saved-item">
    @if(\App\Services\MediaCatalog::isPublic($entry->media))@include('partials.catalog-card', ['item' => $entry->media, 'type' => $entry->media_type, 'hideSave' => true])@else<div class="account-unavailable"><x-heroicon-o-film class="size-8" /><strong>Título no disponible</strong><p>Este contenido se ha retirado del catálogo.</p></div>@endif
    <form action="{{ route('account.saved.destroy', [$entry->media_type, $entry->media_id]) }}" method="POST">@csrf @method('DELETE')<button class="account-remove" type="submit" aria-label="Quitar {{ \App\Services\MediaCatalog::isPublic($entry->media) ? $entry->media->title : 'título no disponible' }} de Mi lista">Quitar de Mi lista</button></form>
</div>@endforeach</div>{{ $entries->links() }}@endif
@endsection
