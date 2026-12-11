@php
    $discoveryLanes = $titles->values()->chunk(max(1, (int) ceil($titles->count() / 4)));
@endphp

<section class="home-discovery" x-data="discoveryPicker(@js($titles))" :class="{ 'is-in-view': inView }" aria-labelledby="discovery-heading">
    <div class="home-discovery__copy">
        <div>
            <h2 id="discovery-heading">{{ $title }}</h2>
            <p>Deja que el catálogo te proponga una historia para esta noche.</p>
        </div>
        <ul class="home-discovery__promises" aria-label="Cómo funciona">
            <li><x-heroicon-o-squares-2x2 class="size-5" /><span><strong>Películas y series</strong><small>Una selección de títulos publicados.</small></span></li>
            <li><x-heroicon-o-sparkles class="size-5" /><span><strong>Una idea en un toque</strong><small>Elige algo distinto sin salir de Home.</small></span></li>
            <li><x-heroicon-o-arrow-path class="size-5" /><span><strong>¿No te convence?</strong><small>Vuelve a intentarlo las veces que quieras.</small></span></li>
        </ul>
        <div class="home-discovery__actions">
            <button class="home-discovery__choose" type="button" @click="pick()" :aria-describedby="selected ? 'discovery-result' : null">
                <x-heroicon-o-arrow-path class="size-5" x-bind:class="{ 'is-spinning': choosing }" />
                <span x-text="selected ? 'Probar otra opción' : 'Descubrir algo nuevo'"></span>
            </button>
            <a x-cloak x-show="selected" class="home-discovery__result" id="discovery-result" :href="selected?.url">
                <span><small x-text="selected?.type"></small><strong x-text="selected?.title"></strong></span>
                <x-heroicon-o-arrow-up-right class="size-5" />
            </a>
        </div>
        <p class="sr-only" aria-live="polite" x-text="announcement"></p>
    </div>
    <div class="home-discovery__reel" aria-hidden="true">
        <div class="home-discovery__reel-frame"></div>
        <div class="home-discovery__lanes">
            @foreach($discoveryLanes as $lane)
                <div class="home-discovery__lane home-discovery__lane--{{ $loop->iteration }}">
                    <div class="home-discovery__lane-track">
                        @foreach([$lane, $lane] as $sequence)
                            @foreach($sequence as $title)
                                <img src="{{ $title['poster'] }}" alt="" loading="lazy" decoding="async">
                            @endforeach
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
