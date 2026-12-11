<?php

namespace App\Filament\Resources\Franchises\Schemas;

use App\Models\Franchise;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

class FranchiseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                Group::make([
                    Section::make('Información de la Saga')
                        ->description('Define el nombre y argumento general de la colección o universo cinematográfico.')
                        ->icon(Heroicon::OutlinedSparkles)
                        ->schema([
                            Grid::make(['default' => 1, 'sm' => 2])
                                ->schema([
                                    TextInput::make('name')
                                        ->label('Nombre de la Saga / Colección')
                                        ->placeholder('Ej. Saga Dune, El Señor de los Anillos, Trilogía El Padrino...')
                                        ->prefixIcon(Heroicon::OutlinedSparkles)
                                        ->required()
                                        ->maxLength(255)
                                        ->live(onBlur: true)
                                        ->afterStateUpdated(function (string $operation, ?string $state, callable $set): void {
                                            if ($operation === 'create' && filled($state)) {
                                                $set('slug', Str::slug($state));
                                            }
                                        }),

                                    TextInput::make('slug')
                                        ->label('Identificador Slug URL')
                                        ->placeholder('ej. saga-dune, el-senor-de-los-anillos')
                                        ->prefixIcon(Heroicon::OutlinedLink)
                                        ->required()
                                        ->unique(Franchise::class, 'slug', ignoreRecord: true)
                                        ->maxLength(255),
                                ]),

                            Textarea::make('overview')
                                ->label('Descripción / Sinopsis de la saga')
                                ->placeholder('Describe el argumento común, cronología o detalles de esta franquicia...')
                                ->rows(4)
                                ->maxLength(2000),
                        ]),
                ])->columnSpan(['default' => 1, 'lg' => 2]),

                Group::make([
                    Section::make('Metadatos Externos')
                        ->icon(Heroicon::OutlinedCircleStack)
                        ->schema([
                            TextInput::make('tmdb_id')
                                ->label('TMDb Collection ID')
                                ->placeholder('Ej. 726872')
                                ->numeric()
                                ->prefixIcon(Heroicon::OutlinedHashtag)
                                ->helperText('Identificador de colección oficial en The Movie Database.'),
                        ]),
                ])->columnSpan(['default' => 1, 'lg' => 1]),
            ]);
    }
}
