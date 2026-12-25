@props(['site', 'admin' => false])

@php
    $brandIcons = app(\App\Services\BrandIconCatalog::class);
    $mode = $site['brand_mode'] ?? 'text';
    $icon = $brandIcons->isValid($site['brand_icon'] ?? null) ? $site['brand_icon'] : null;
    $image = $site['logo_dark'] ?: $site['logo_light'];
    $showImage = $mode === 'image' && filled($image);
    $isChristmas = ! $admin && now()->month === 12 && now()->day < 31;
@endphp

<span @class(['brand-mark-wrap', 'brand-mark-wrap--xmas' => $isChristmas])>
    @if($isChristmas)
        <svg class="brand-mark__xmas-hat" viewBox="0 0 36 28" fill="none" aria-hidden="true">
            <path d="M7 19C8.5 9.5 16.5 4 24.5 5.2C28 5.7 30.2 8.2 30.5 11.4C26.5 9.4 22.8 11.5 21.5 15.8L7 19Z" fill="url(#xmasHatGrad)" />
            <path d="M4.5 18.5C9.5 16.8 17.5 16.8 23.2 18.5C24.5 18.9 25.1 20.3 24.6 21.5C24.1 22.7 22.8 23.2 21.5 22.9C16.2 21.6 10.2 21.6 5.4 22.9C4.1 23.2 2.9 22.4 2.7 21.1C2.5 19.9 3.3 18.8 4.5 18.5Z" fill="#F8FAFC" />
            <circle cx="31.2" cy="13.2" r="3.2" fill="#F8FAFC" />
            <defs>
                <linearGradient id="xmasHatGrad" x1="8" y1="6" x2="29" y2="19" gradientUnits="userSpaceOnUse">
                    <stop stop-color="#EF4444" />
                    <stop offset="1" stop-color="#B91C1C" />
                </linearGradient>
            </defs>
        </svg>
    @endif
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
</span>
