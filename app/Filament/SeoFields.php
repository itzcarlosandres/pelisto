<?php

namespace App\Filament;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;

class SeoFields
{
    public static function section(): Section
    {
        return Section::make('SEO y redes sociales')->description('Opcional. Los campos vacíos usan la configuración general y los datos de esta ficha.')->collapsed()->collapsible()->columns(2)->schema([
            TextInput::make('seo_title')->label('Título SEO')->maxLength(160)->columnSpanFull(),
            Textarea::make('seo_description')->label('Descripción SEO')->maxLength(320)->rows(3)->columnSpanFull(),
            FileUpload::make('seo_image')->label('Imagen social')->image()->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])->rules(['mimes:png,jpg,jpeg,webp'])->maxSize(5120)->disk('public')->visibility('public')->directory('seo')->columnSpanFull(),
        ])->columnSpanFull();
    }
}
