@php
    $torrentMetadata = app(\App\Services\CardTorrentMetadataService::class)->for($media, $cardLanguages, $cardQualityPriorities);
    $telegramUrl = $site['telegram_channel_url'] ?? '';
@endphp

@if($torrentMetadata || !empty($telegramUrl))
    <div class="detail-meta-row">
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

        @if(!empty($telegramUrl))
            <a class="detail-telegram-pill" href="{{ $telegramUrl }}" target="_blank" rel="noopener noreferrer" title="{{ $site['telegram_button_text'] ?? 'Únete a nuestro Telegram' }}">
                <span class="detail-telegram-pill__icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="currentColor" class="size-3.5"><path d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z"/></svg>
                </span>
                <span>Unirse a Telegram</span>
            </a>
        @endif
    </div>
@endif
