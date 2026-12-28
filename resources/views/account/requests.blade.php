@extends('account.shell')
@section('account-content')
@php
    $fulfilledNotifications = auth()->user()
        ->unreadNotifications()
        ->where('type', \App\Notifications\ContentRequestAvailableNotification::class)
        ->get();
    if ($fulfilledNotifications->isNotEmpty()) {
        $fulfilledNotifications->markAsRead();
    }
@endphp
<div class="account-heading"><div><h1 id="account-title">Mis pedidos</h1><p>Solicita un título y sigue la respuesta del equipo desde aquí.</p></div><a class="series-button series-button--primary" href="{{ route('account.requests.create') }}"><x-heroicon-o-plus class="size-4" />Nuevo pedido</a></div>
@if($fulfilledNotifications->isNotEmpty())
<div class="account-reply" style="margin-bottom: 16px; border-color: rgba(52, 211, 153, 0.35);">
    <strong>¡Buenas noticias!</strong>
    @foreach($fulfilledNotifications as $notification)
        <p class="account-plaintext">{{ $notification->data['message'] ?? 'Tu pedido ya está disponible.' }} @if(! empty($notification->data['url']))<a href="{{ $notification->data['url'] }}" style="color: #6ee7b7; text-decoration: underline;">Ver ahora</a>@endif</p>
    @endforeach
</div>
@endif
@forelse($requests as $entry)<article class="account-row"><div class="account-row__meta"><span class="account-status account-status--{{ $entry->status }}">{{ \App\Models\ContentRequest::STATUSES[$entry->status] }}</span><time datetime="{{ $entry->created_at->toAtomString() }}">{{ $entry->created_at->format('d/m/Y') }}</time></div><h2>{{ $entry->title }}</h2><p class="account-hint">{{ $entry->type === 'movie' ? 'Película' : 'Serie' }} @if($entry->year) · {{ $entry->year }} @endif</p>@if($entry->note)<p class="account-plaintext">{{ $entry->note }}</p>@endif @if($entry->admin_reply)<div class="account-reply"><strong>Respuesta del equipo</strong><p class="account-plaintext">{{ $entry->admin_reply }}</p></div>@endif @if($entry->available_url)<a class="series-button series-button--secondary" href="{{ $entry->available_url }}">Ver título disponible <x-heroicon-o-arrow-up-right class="size-4" /></a>@elseif($entry->status === 'available')<p class="account-hint">La ficha vinculada ya no está disponible.</p>@endif</article>@empty<div class="account-empty"><x-heroicon-o-inbox class="size-8" /><h2>¿Falta algo que quieres ver?</h2><p>Pide una película o serie. El equipo revisará tu solicitud y podrás seguir su estado aquí.</p><a class="series-button series-button--secondary" href="{{ route('account.requests.create') }}">Hacer mi primer pedido</a></div>@endforelse
{{ $requests->links() }}
@endsection
