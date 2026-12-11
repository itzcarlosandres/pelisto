@php
    $torrentMetadata = app(\App\Services\CardTorrentMetadataService::class)->for($media, $cardLanguages, $cardQualityPriorities);
@endphp

@if($torrentMetadata)
    <div class="detail-torrent-metadata" aria-label="Información de la mejor versión disponible">
        <div class="detail-torrent-metadata__primary">
            <x-heroicon-o-speaker-wave class="size-4" aria-hidden="true" />
            <span>Disponible en</span>
            <strong>{{ $torrentMetadata['quality'] }}</strong>
            @if($torrentMetadata['size'])
                <span class="detail-torrent-metadata__size">{{ $torrentMetadata['size'] }}</span>
            @endif
        </div>
        @if($torrentMetadata['languages']->isNotEmpty())
            <div class="detail-torrent-metadata__languages" aria-label="Idiomas de audio">
                @foreach($torrentMetadata['languages'] as $language)
                    <span title="{{ $language->name }}">
                        <span aria-hidden="true" @class([
                            'poster-card__flag',
                            'poster-card__flag--mx' => $language->code === 'lat',
                            'poster-card__flag--es' => $language->code === 'cas',
                            'poster-card__flag--us' => $language->code === 'eng',
                        ])>@unless(in_array($language->code, ['lat', 'cas', 'eng'], true)){{ $language->flag }}@endunless</span>
                        <b>{{ Str::upper($language->code) }}</b>
                        <span class="sr-only">{{ $language->name }}</span>
                    </span>
                @endforeach
            </div>
        @endif
    </div>
@endif
