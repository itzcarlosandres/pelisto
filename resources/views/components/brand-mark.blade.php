@props(['site', 'admin' => false])

@php
    $brandIcons = app(\App\Services\BrandIconCatalog::class);
    $mode = $site['brand_mode'] ?? 'text';
    $icon = $brandIcons->isValid($site['brand_icon'] ?? null) ? $site['brand_icon'] : null;
    $image = $site['logo_dark'] ?: $site['logo_light'];
    $showImage = $mode === 'image' && filled($image);
@endphp

@if($showImage)
    <img class="brand-mark__image" src="{{ asset('storage/'.$image) }}" alt="{{ $site['logo_alt'] }}">
@else
    <span @class(['brand-mark', 'brand-mark--admin' => $admin, 'brand-mark--icon' => $mode === 'icon_text' && $icon])>
        @if($mode === 'icon_text' && $icon)
            <x-dynamic-component :component="$icon" class="brand-mark__icon" aria-hidden="true" />
        @endif
        <span class="brand-mark__text">{{ $site['brand_text'] }}</span>
    </span>
@endif
