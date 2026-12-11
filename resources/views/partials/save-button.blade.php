@php
    $saved = auth()->check() && in_array($type.':'.$item->id, app('account.saved-keys'), true);
    $compact = $compact ?? false;
    $returnTo = parse_url(\App\Services\MediaCatalog::url($item), PHP_URL_PATH);
@endphp
@auth
<form class="{{ $compact ? 'poster-save' : 'detail-save' }}" method="POST" action="{{ route('account.saved.store', [$type, $item->id]) }}" x-data="saveTitle(@js($saved), @js(route('account.saved.store', [$type, $item->id])), @js($type.':'.$item->id))" @submit.prevent="toggle()" @saved-title-updated.window="if ($event.detail.key === key) saved = $event.detail.saved">
    @csrf @if($saved)<input type="hidden" name="_method" value="DELETE">@endif
    <button type="submit" class="{{ $compact ? 'poster-save__button' : 'detail-save__button series-button series-button--secondary' }}" :disabled="busy" :aria-pressed="saved" :aria-label="(saved ? 'Quitar de Mi lista: ' : 'Guardar en Mi lista: ') + @js($item->title)" aria-label="{{ $saved ? 'Quitar de Mi lista: ' : 'Guardar en Mi lista: ' }}{{ $item->title }}" :title="saved ? 'Quitar de Mi lista' : 'Guardar en Mi lista'" :class="{ 'is-saved': saved }"><x-heroicon-o-bookmark class="{{ $compact ? 'size-4' : 'size-5' }}" /><span @class(['sr-only' => $compact]) x-text="busy ? 'Guardando…' : (saved ? 'Quitar de Mi lista' : 'Guardar')">{{ $saved ? 'Quitar de Mi lista' : 'Guardar' }}</span></button>
    <p class="account-save-error" role="alert" x-show="error" x-text="error" x-cloak></p>
</form>
@else
<a class="{{ $compact ? 'poster-save poster-save__button' : 'detail-save__button series-button series-button--secondary' }}" href="{{ route('login', ['return' => $returnTo]) }}" aria-label="Guardar {{ $item->title }} en Mi lista"><x-heroicon-o-bookmark class="{{ $compact ? 'size-4' : 'size-5' }}" /><span @class(['sr-only' => $compact])>Guardar</span></a>
@endauth
