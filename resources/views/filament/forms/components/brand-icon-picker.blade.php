@php
    $brandIconStyle = $this->brandIconStyle ?? 'outline';
    $brandIconLimit = $this->brandIconLimit ?? 60;
    $results = $this->brandIconResults();
    $resultCount = $this->brandIconResultCount();
    $selected = $getState();
    $styles = [
        'outline' => 'Contorno',
        'solid' => 'Sólido',
        'mini' => 'Mini',
    ];
@endphp

<div class="brand-icon-picker" aria-labelledby="brand-icon-picker-title">
    <div class="brand-icon-picker__heading">
        <div>
            <h3 id="brand-icon-picker-title">Elige un icono</h3>
            <p>Explora el catálogo completo de Heroicons. La marca se actualiza al seleccionarlo.</p>
        </div>
        @if(is_string($selected) && app(\App\Services\BrandIconCatalog::class)->isValid($selected))
            <span class="brand-icon-picker__selected" aria-label="Icono seleccionado">
                <x-dynamic-component :component="$selected" class="size-4" aria-hidden="true" />
                <span>{{ app(\App\Services\BrandIconCatalog::class)->all()[$selected]['label'] }}</span>
            </span>
        @endif
    </div>

    <div class="brand-icon-picker__controls">
        <div class="brand-icon-picker__styles" role="tablist" aria-label="Estilo de icono">
            @foreach($styles as $style => $label)
                <button
                    type="button"
                    role="tab"
                    wire:click="$set('brandIconStyle', '{{ $style }}')"
                    @class(['is-active' => $brandIconStyle === $style])
                    aria-selected="{{ $brandIconStyle === $style ? 'true' : 'false' }}"
                >{{ $label }}</button>
            @endforeach
        </div>
        <div class="brand-icon-picker__search">
            <x-heroicon-o-magnifying-glass class="size-4" aria-hidden="true" />
            <label class="sr-only" for="brand-icon-search">Buscar un icono</label>
            <input id="brand-icon-search" wire:model.live.debounce.250ms="brandIconQuery" type="search" placeholder="Busca por nombre…" autocomplete="off">
        </div>
    </div>

    <div class="brand-icon-picker__summary" role="status" aria-live="polite">
        {{ $resultCount }} {{ $resultCount === 1 ? 'icono disponible' : 'iconos disponibles' }}
    </div>

    @if($results)
        <div class="brand-icon-picker__grid" wire:loading.class="is-loading" wire:target="brandIconQuery,brandIconStyle">
            @foreach($results as $name => $icon)
                <button
                    type="button"
                    wire:click="$set('data.brand_icon', '{{ $name }}')"
                    @class(['is-selected' => $selected === $name])
                    aria-pressed="{{ $selected === $name ? 'true' : 'false' }}"
                    title="{{ $icon['label'] }}"
                >
                    <div class="brand-icon-picker__icon-wrap">
                        <x-dynamic-component :component="$name" class="size-5" aria-hidden="true" />
                    </div>
                    <span>{{ $icon['label'] }}</span>
                </button>
            @endforeach
        </div>

        @if($resultCount > count($results))
            <button type="button" class="brand-icon-picker__more" wire:click="$set('brandIconLimit', {{ $brandIconLimit + 60 }})">
                Mostrar 60 más
            </button>
        @endif
    @else
        <div class="brand-icon-picker__empty">
            <x-heroicon-o-magnifying-glass class="size-5" aria-hidden="true" />
            <span>No encontramos un icono con ese nombre.</span>
        </div>
    @endif
</div>

<style>
.brand-icon-picker {
    display: flex !important;
    flex-direction: column !important;
    gap: 16px !important;
    padding: 20px !important;
    border: 1px solid #1f2937 !important;
    border-radius: 14px !important;
    background: #0b0f19 !important;
    width: 100% !important;
    box-sizing: border-box !important;
}
.brand-icon-picker__heading {
    display: flex !important;
    align-items: flex-start !important;
    justify-content: space-between !important;
    flex-wrap: wrap !important;
    gap: 12px !important;
}
.brand-icon-picker__heading h3 {
    margin: 0 !important;
    font-size: 15px !important;
    font-weight: 700 !important;
    color: #f9fafb !important;
}
.brand-icon-picker__heading p {
    margin: 4px 0 0 !important;
    font-size: 12px !important;
    color: #9ca3af !important;
}
.brand-icon-picker__selected {
    display: inline-flex !important;
    align-items: center !important;
    gap: 8px !important;
    padding: 6px 14px !important;
    border-radius: 9999px !important;
    background: rgba(99, 102, 241, 0.15) !important;
    border: 1px solid rgba(99, 102, 241, 0.35) !important;
    color: #a5b4fc !important;
    font-size: 12px !important;
    font-weight: 600 !important;
}
.brand-icon-picker__controls {
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    flex-wrap: wrap !important;
    gap: 12px !important;
}
.brand-icon-picker__styles {
    display: inline-flex !important;
    align-items: center !important;
    gap: 4px !important;
    padding: 4px !important;
    background: #111827 !important;
    border: 1px solid #1f2937 !important;
    border-radius: 10px !important;
}
.brand-icon-picker__styles button {
    padding: 6px 14px !important;
    font-size: 12px !important;
    font-weight: 600 !important;
    color: #9ca3af !important;
    background: transparent !important;
    border: none !important;
    border-radius: 7px !important;
    cursor: pointer !important;
    transition: all 0.15s ease !important;
}
.brand-icon-picker__styles button:hover {
    color: #ffffff !important;
    background: rgba(255, 255, 255, 0.05) !important;
}
.brand-icon-picker__styles button.is-active {
    background: #6366f1 !important;
    color: #ffffff !important;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.3) !important;
}
.brand-icon-picker__search {
    display: flex !important;
    align-items: center !important;
    gap: 8px !important;
    padding: 8px 14px !important;
    background: #111827 !important;
    border: 1px solid #1f2937 !important;
    border-radius: 10px !important;
    color: #9ca3af !important;
    width: 260px !important;
    max-width: 100% !important;
    transition: border-color 0.15s ease !important;
}
.brand-icon-picker__search:focus-within {
    border-color: #6366f1 !important;
    box-shadow: 0 0 0 2px rgba(99, 102, 241, 0.25) !important;
    color: #ffffff !important;
}
.brand-icon-picker__search input {
    background: transparent !important;
    border: none !important;
    outline: none !important;
    color: #ffffff !important;
    font-size: 12.5px !important;
    width: 100% !important;
}
.brand-icon-picker__search input::placeholder {
    color: #6b7280 !important;
}
.brand-icon-picker__summary {
    font-size: 12px !important;
    color: #9ca3af !important;
    font-weight: 500 !important;
}
.brand-icon-picker__grid {
    display: grid !important;
    grid-template-columns: repeat(auto-fill, minmax(96px, 1fr)) !important;
    gap: 10px !important;
    transition: opacity 0.15s ease !important;
    width: 100% !important;
}
.brand-icon-picker__grid.is-loading {
    opacity: 0.5 !important;
}
.brand-icon-picker__grid button {
    display: flex !important;
    flex-direction: column !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 8px !important;
    padding: 12px 6px !important;
    min-height: 84px !important;
    background: #111827 !important;
    border: 1px solid #1f2937 !important;
    border-radius: 10px !important;
    color: #e5e7eb !important;
    text-align: center !important;
    cursor: pointer !important;
    transition: all 0.15s ease !important;
    user-select: none !important;
    width: 100% !important;
    box-sizing: border-box !important;
}
.brand-icon-picker__grid button:hover {
    background: #1f2937 !important;
    border-color: #6366f1 !important;
    color: #ffffff !important;
    transform: translateY(-2px) !important;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.4) !important;
}
.brand-icon-picker__grid button.is-selected {
    background: rgba(99, 102, 241, 0.2) !important;
    border-color: #818cf8 !important;
    color: #ffffff !important;
    box-shadow: 0 0 0 2px rgba(99, 102, 241, 0.4), 0 4px 12px rgba(0, 0, 0, 0.3) !important;
}
.brand-icon-picker__icon-wrap {
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    width: 38px !important;
    height: 38px !important;
    border-radius: 8px !important;
    background: rgba(255, 255, 255, 0.04) !important;
    color: #9ca3af !important;
    transition: all 0.15s ease !important;
}
.brand-icon-picker__grid button:hover .brand-icon-picker__icon-wrap {
    background: rgba(99, 102, 241, 0.15) !important;
    color: #818cf8 !important;
}
.brand-icon-picker__grid button.is-selected .brand-icon-picker__icon-wrap {
    background: #6366f1 !important;
    color: #ffffff !important;
}
.brand-icon-picker__grid button span {
    font-size: 10.5px !important;
    font-weight: 600 !important;
    line-height: 1.25 !important;
    max-width: 100% !important;
    overflow: hidden !important;
    text-overflow: ellipsis !important;
    display: -webkit-box !important;
    -webkit-line-clamp: 2 !important;
    -webkit-box-orient: vertical !important;
    word-break: break-word !important;
    color: inherit !important;
}
.brand-icon-picker__more {
    display: block !important;
    width: 100% !important;
    padding: 10px 16px !important;
    background: #111827 !important;
    border: 1px solid #1f2937 !important;
    border-radius: 10px !important;
    color: #a5b4fc !important;
    font-size: 12.5px !important;
    font-weight: 600 !important;
    cursor: pointer !important;
    text-align: center !important;
    transition: all 0.15s ease !important;
}
.brand-icon-picker__more:hover {
    background: #1f2937 !important;
    border-color: #6366f1 !important;
    color: #ffffff !important;
}
.brand-icon-picker__empty {
    display: flex !important;
    align-items: center !important;
    gap: 10px !important;
    padding: 16px !important;
    background: #111827 !important;
    border: 1px dashed #1f2937 !important;
    border-radius: 10px !important;
    color: #9ca3af !important;
    font-size: 13px !important;
}
</style>
