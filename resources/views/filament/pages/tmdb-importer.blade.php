<x-filament-panels::page>
    <div class="tmdb-importer">
        <section class="tmdb-importer__search" aria-labelledby="tmdb-search-heading">
            <div class="tmdb-importer__intro">
                <div class="tmdb-importer__mark"><x-heroicon-o-sparkles class="size-5" /></div>
                <div>
                    <h2 id="tmdb-search-heading">Importa películas y series desde TMDB</h2>
                    <p>Los títulos se guardan como borradores para que puedas revisar todo antes de publicarlos.</p>
                </div>
            </div>

            <form wire:submit="search" class="tmdb-importer__form">
                <div class="tmdb-importer__types" role="group" aria-label="Tipo de contenido">
                    <button type="button" wire:click="$set('type', 'movie')" @class(['is-active' => $type === 'movie'])><x-heroicon-o-film class="size-4" /> Películas</button>
                    <button type="button" wire:click="$set('type', 'series')" @class(['is-active' => $type === 'series'])><x-heroicon-o-tv class="size-4" /> Series</button>
                </div>
                <div class="tmdb-importer__query">
                    <x-heroicon-o-magnifying-glass class="size-5" aria-hidden="true" />
                    <input wire:model="query" type="search" maxlength="120" placeholder="Busca por título…" aria-label="Buscar en TMDB">
                    <x-filament::button type="submit" wire:loading.attr="disabled" wire:target="search"><span wire:loading.remove wire:target="search">Buscar</span><span wire:loading wire:target="search">Buscando…</span></x-filament::button>
                </div>
                @error('query')<p class="tmdb-importer__message tmdb-importer__message--error">{{ $message }}</p>@enderror
            </form>
        </section>

        @if($errorMessage)
            <div class="tmdb-importer__message tmdb-importer__message--error" role="alert">
                <x-heroicon-o-exclamation-circle class="size-5" />
                <span>{{ $errorMessage }}</span>
                @if($query)<button type="button" wire:click="search">Reintentar</button>@endif
            </div>
        @endif

        @if($selected)
            <section class="tmdb-importer__review" aria-labelledby="tmdb-review-heading">
                <div class="tmdb-importer__review-art">
                    @if($selected['poster_url'])<img src="{{ $selected['poster_url'] }}" alt="Póster de {{ $selected['title'] }}">@else<x-heroicon-o-photo class="size-8" />@endif
                </div>
                <div class="tmdb-importer__review-copy">
                    <span>Revisión antes de importar</span>
                    <h2 id="tmdb-review-heading">{{ $selected['title'] }}</h2>
                    <p class="tmdb-importer__review-meta">{{ $selected['type'] === 'movie' ? 'Película' : 'Serie' }}@if($selected['year']) · {{ $selected['year'] }}@endif · TMDB #{{ $selected['id'] }}</p>
                    @if($selected['synopsis'])<p>{{ \Illuminate\Support\Str::limit($selected['synopsis'], 280) }}</p>@else<p>TMDB no incluyó una sinopsis para este título.</p>@endif
                </div>
                <div class="tmdb-importer__review-actions">
                    @if($selected['existing_url'] && ! $selected['existing_is_archived'])
                        <p>Este título ya forma parte del catálogo.</p>
                        <x-filament::button tag="a" href="{{ $selected['existing_url'] }}" color="gray"><x-heroicon-o-pencil-square class="size-4" /> Abrir para editar</x-filament::button>
                    @elseif($selected['existing_is_archived'])
                        <p>Existe un registro archivado con este identificador.</p>
                    @else
                        <p>Se creará como borrador y no será público todavía.</p>
                        <x-filament::button wire:click="importSelected" wire:loading.attr="disabled" wire:target="importSelected"><x-heroicon-o-arrow-down-tray class="size-4" /> <span wire:loading.remove wire:target="importSelected">Importar como borrador</span><span wire:loading wire:target="importSelected">Importando…</span></x-filament::button>
                    @endif
                </div>
            </section>
        @endif

        @if($results)
            <section class="tmdb-importer__results" aria-label="Resultados de TMDB">
                <div class="tmdb-importer__results-heading"><h2>Resultados</h2><span>{{ count($results) }} encontrados</span></div>
                <div class="tmdb-importer__result-list">
                    @foreach($results as $result)
                        <button wire:key="tmdb-result-{{ $type }}-{{ $result['id'] }}" wire:click="review({{ $result['id'] }})" type="button" class="tmdb-importer__result">
                            <span class="tmdb-importer__poster">@if($result['poster_url'])<img src="{{ $result['poster_url'] }}" alt="">@else<x-heroicon-o-photo class="size-5" />@endif</span>
                            <span class="tmdb-importer__result-copy"><strong>{{ $result['title'] }}</strong><small>{{ $type === 'movie' ? 'Película' : 'Serie' }}@if($result['year']) · {{ $result['year'] }}@endif</small>@if($result['overview'])<em>{{ \Illuminate\Support\Str::limit($result['overview'], 130) }}</em>@endif</span>
                            <x-heroicon-o-arrow-right class="tmdb-importer__result-arrow size-5" />
                        </button>
                    @endforeach
                </div>
            </section>
        @elseif($hasSearched && ! $errorMessage)
            <div class="tmdb-importer__empty"><x-heroicon-o-magnifying-glass class="size-7" /><h2>No encontramos coincidencias</h2><p>Prueba otro título, una ortografía distinta o una búsqueda más corta.</p></div>
        @elseif(! $hasSearched)
            <div class="tmdb-importer__empty"><x-heroicon-o-sparkles class="size-7" /><h2>Busca por título para empezar una nueva importación.</h2><p>Podrás revisar la ficha antes de crear el borrador.</p></div>
        @endif
    </div>
</x-filament-panels::page>
