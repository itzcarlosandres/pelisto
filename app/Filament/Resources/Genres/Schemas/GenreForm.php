<?php

namespace App\Filament\Resources\Genres\Schemas;

use App\Models\Genre;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class GenreForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                // Columna principal (2 columnas de ancho en escritorio)
                Group::make([
                    Section::make('Información del Género')
                        ->description('Define el nombre oficial y el identificador web para este género cinematográfico.')
                        ->icon(Heroicon::OutlinedTag)
                        ->schema([
                            Grid::make(['default' => 1, 'sm' => 2])
                                ->schema([
                                    TextInput::make('name')
                                        ->label('Nombre del Género / Categoría')
                                        ->placeholder('Ej. Acción, Ciencia Ficción, Suspenso...')
                                        ->prefixIcon(Heroicon::OutlinedTag)
                                        ->required()
                                        ->maxLength(100)
                                        ->live(onBlur: true)
                                        ->afterStateUpdated(function (string $operation, ?string $state, callable $set): void {
                                            if ($operation === 'create' && filled($state)) {
                                                $set('slug', Str::slug($state));
                                            }
                                        }),

                                    TextInput::make('slug')
                                        ->label('Identificador Slug URL')
                                        ->placeholder('ej. accion, ciencia-ficcion')
                                        ->prefixIcon(Heroicon::OutlinedLink)
                                        ->helperText('Se utiliza en las URLs amigables del catálogo.')
                                        ->required()
                                        ->unique(Genre::class, 'slug', ignoreRecord: true)
                                        ->maxLength(120),
                                ]),

                            Select::make('badge_color')
                                ->label('Color de la Insignia (Badge)')
                                ->helperText('Selecciona el tono visual para diferenciar este género en las fichas y filtros.')
                                ->prefixIcon(Heroicon::OutlinedSwatch)
                                ->options([
                                    'purple' => 'Morado / Violeta',
                                    'primary' => 'Azul Índigo',
                                    'info' => 'Azul Celeste / Cyan',
                                    'success' => 'Verde Esmeralda',
                                    'warning' => 'Ámbar / Dorado',
                                    'danger' => 'Rojo Carmesí',
                                    'rose' => 'Rosa / Fucsia',
                                    'teal' => 'Verde Azulado / Teal',
                                    'gray' => 'Gris Neutro',
                                ])
                                ->default('purple')
                                ->required()
                                ->live()
                                ->native(false),

                            Textarea::make('description')
                                ->label('Descripción / Sinopsis de la Categoría')
                                ->placeholder('Describe brevemente las características de este género para SEO y guías de recomendación...')
                                ->rows(3)
                                ->maxLength(500)
                                ->columnSpanFull(),
                        ]),
                ])->columnSpan(['default' => 1, 'lg' => 2]),

                // Columna lateral (1 columna de ancho en escritorio)
                Group::make([
                    Section::make('Vista Previa en Vivo')
                        ->description('Aspecto visual en tiempo real')
                        ->icon(Heroicon::OutlinedEye)
                        ->schema([
                            Placeholder::make('badge_preview')
                                ->hiddenLabel()
                                ->content(function (Get $get, ?Genre $record): HtmlString {
                                    $name = $get('name') ?: ($record?->name ?: 'Nombre del Género');
                                    $color = $get('badge_color') ?: ($record?->badge_color ?: 'purple');
                                    $slug = $get('slug') ?: ($record?->slug ?: 'genero-slug');
                                    $moviesCount = $record ? $record->movies()->count() : 0;

                                    return new HtmlString('
                                        <div class="space-y-4">
                                            <!-- Badge destacado principal -->
                                            <div class="flex flex-col items-center justify-center p-5 rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50/70 dark:bg-gray-900/60 text-center">
                                                <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500 mb-2">Insignia Oficial</span>
                                                <div class="transform scale-110 py-1">
                                                    <span class="movie-badge badge-color--'.e($color).' px-3 py-1 text-xs font-bold rounded-md shadow-xs">
                                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                                                        </svg>
                                                        '.e($name).'
                                                    </span>
                                                </div>
                                                <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-2 font-mono">/genero/'.e($slug).'</p>
                                            </div>

                                            <!-- Contexto en cabecera de película -->
                                            <div class="p-3.5 rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-950 text-white space-y-2">
                                                <div class="flex items-center justify-between">
                                                    <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Ejemplo en Catálogo</span>
                                                    <span class="text-[10px] text-gray-500">2024 · 128 min</span>
                                                </div>
                                                <p class="text-xs font-semibold text-gray-200 truncate">Película de Muestra</p>
                                                <div class="flex flex-wrap items-center gap-1.5 pt-1">
                                                    <span class="movie-badge badge-color--'.e($color).'">'.e($name).'</span>
                                                    <span class="movie-badge badge-color--info">1080p</span>
                                                    <span class="movie-badge movie-badge--size">2.1 GB</span>
                                                </div>
                                            </div>

                                            <!-- Estadísticas del catálogo -->
                                            <div class="flex items-center justify-between p-3 rounded-xl border border-gray-100 dark:border-gray-800/80 bg-white dark:bg-gray-900/40 text-xs">
                                                <span class="text-gray-500 dark:text-gray-400">Películas asociadas</span>
                                                <span class="font-bold text-gray-900 dark:text-gray-100 px-2 py-0.5 rounded-full bg-gray-100 dark:bg-gray-800 text-[11px]">
                                                    '.$moviesCount.' títulos
                                                </span>
                                            </div>
                                        </div>
                                    ');
                                }),
                        ]),
                ])->columnSpan(['default' => 1, 'lg' => 1]),
            ]);
    }
}
