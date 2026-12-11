<?php

namespace App\Filament\Resources\Languages\Schemas;

use App\Models\Language;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class LanguageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(['default' => 1, 'sm' => 2])
                    ->schema([
                        TextInput::make('name')
                            ->label('Nombre')
                            ->required()
                            ->maxLength(80)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (?string $state, Set $set): mixed => $set('code', Str::lower(Str::slug($state ?: '')))),
                        TextInput::make('code')
                            ->label('Código corto')
                            ->required()
                            ->alphaDash()
                            ->dehydrateStateUsing(fn (?string $state): string => Str::lower($state ?? ''))
                            ->maxLength(16)
                            ->unique(Language::class, 'code', ignoreRecord: true)
                            ->helperText('Ej.: LAT, CAS o ENG.'),
                        TextInput::make('flag')
                            ->label('Bandera')
                            ->required()
                            ->maxLength(16)
                            ->default('🌐')
                            ->helperText('Usa una bandera regional o 🌐 para idioma sin país.'),
                        TextInput::make('sort_order')
                            ->label('Orden')
                            ->numeric()
                            ->minValue(0)
                            ->default(0),
                        Toggle::make('is_active')
                            ->label('Idioma activo')
                            ->helperText('Disponible al crear o editar torrents.')
                            ->default(true),
                    ]),
            ]);
    }
}
