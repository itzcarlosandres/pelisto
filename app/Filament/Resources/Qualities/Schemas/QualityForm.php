<?php

namespace App\Filament\Resources\Qualities\Schemas;

use App\Models\Quality;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class QualityForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                // Columna principal (2 columnas en escritorio)
                Group::make([
                    Section::make('Parámetros de Calidad de Vídeo')
                        ->description('Gestiona las resoluciones técnicas, identificadores y el badge distintivo del catálogo.')
                        ->icon(Heroicon::OutlinedSparkles)
                        ->schema([
                            Grid::make(['default' => 1, 'sm' => 2])
                                ->schema([
                                    TextInput::make('name')
                                        ->label('Nombre de la Calidad')
                                        ->placeholder('Ej. 1080p, 2160p 4K, WEB-DL, IMAX Enhanced...')
                                        ->prefixIcon(Heroicon::OutlinedSparkles)
                                        ->required()
                                        ->maxLength(50)
                                        ->live(onBlur: true)
                                        ->afterStateUpdated(function (string $operation, ?string $state, callable $set): void {
                                            if ($operation === 'create' && filled($state)) {
                                                $set('slug', Str::slug($state));
                                            }
                                        }),

                                    TextInput::make('slug')
                                        ->label('Identificador Slug')
                                        ->placeholder('ej. 1080p, 2160p-4k')
                                        ->prefixIcon(Heroicon::OutlinedLink)
                                        ->required()
                                        ->unique(Quality::class, 'slug', ignoreRecord: true)
                                        ->maxLength(60),
                                ]),

                            Grid::make(['default' => 1, 'sm' => 2])
                                ->schema([
                                    Select::make('badge_color')
                                        ->label('Color del Badge')
                                        ->helperText('Tono visual en la lista de descargas y filtros.')
                                        ->prefixIcon(Heroicon::OutlinedSwatch)
                                        ->options([
                                            'warning' => 'Ámbar / Dorado (Recomendado 4K / UHD)',
                                            'success' => 'Verde Esmeralda (Recomendado 1080p FHD)',
                                            'info' => 'Azul Celeste / Cyan (Recomendado 720p HD)',
                                            'primary' => 'Azul Índigo (Recomendado WEB-DL)',
                                            'purple' => 'Morado / Violeta (Recomendado HDR / Remux)',
                                            'orange' => 'Naranja Cálido (Recomendado HDRip)',
                                            'gray' => 'Gris Neutro (Recomendado BDRip)',
                                            'danger' => 'Rojo Carmesí (Recomendado CAM / TS)',
                                            'rose' => 'Rosa / Fucsia',
                                            'teal' => 'Verde Azulado / Teal',
                                        ])
                                        ->default('info')
                                        ->required()
                                        ->live()
                                        ->native(false),

                                    TextInput::make('resolution')
                                        ->label('Resolución Nativa')
                                        ->placeholder('Ej. 3840x2160, 1920x1080, Variable')
                                        ->prefixIcon(Heroicon::OutlinedTv)
                                        ->helperText('Resolución en píxeles de la fuente de vídeo.')
                                        ->maxLength(32),
                                ]),

                            Grid::make(['default' => 1, 'sm' => 2])
                                ->schema([
                                    TextInput::make('sort_order')
                                        ->label('Prioridad de Ordenación')
                                        ->helperText('Menor número = mayor jerarquía en los selectores.')
                                        ->prefixIcon(Heroicon::OutlinedBarsArrowDown)
                                        ->numeric()
                                        ->default(0),

                                    Toggle::make('is_active')
                                        ->label('Calidad Activa')
                                        ->helperText('Disponible inmediatamente al añadir torrents.')
                                        ->default(true),
                                ]),

                            Textarea::make('description')
                                ->label('Especificaciones Técnicas / Descripción')
                                ->placeholder('Detalles de compresión, tasas de bits habituales o perfil de ripeo...')
                                ->rows(3)
                                ->maxLength(500)
                                ->columnSpanFull(),
                        ]),
                ])->columnSpan(['default' => 1, 'lg' => 2]),

                // Columna lateral (1 columna en escritorio)
                Group::make([
                    Section::make('Vista Previa del Formato')
                        ->description('Previsualización en fichas y tablas')
                        ->icon(Heroicon::OutlinedEye)
                        ->schema([
                            Placeholder::make('quality_preview')
                                ->hiddenLabel()
                                ->content(function (Get $get, ?Quality $record): HtmlString {
                                    $name = $get('name') ?: ($record?->name ?: 'Calidad');
                                    $color = $get('badge_color') ?: ($record?->badge_color ?: 'info');
                                    $resolution = $get('resolution') ?: ($record?->resolution ?: '1920x1080');
                                    $isActive = $get('is_active') ?? ($record?->is_active ?? true);
                                    $torrentsCount = $record ? $record->torrents()->count() : 0;

                                    return new HtmlString('
                                        <div class="space-y-4">
                                            <!-- Badge destacado principal -->
                                            <div class="flex flex-col items-center justify-center p-5 rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50/70 dark:bg-gray-900/60 text-center">
                                                <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500 mb-2">Badge Oficial</span>
                                                <div class="transform scale-110 py-1">
                                                    <span class="movie-badge badge-color--'.e($color).' px-3 py-1 text-xs font-bold rounded-md shadow-xs">
                                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                                                        </svg>
                                                        '.e($name).'
                                                    </span>
                                                </div>
                                                <div class="flex items-center gap-2 mt-2">
                                                    <span class="text-[11px] text-gray-500 dark:text-gray-400 font-mono">'.e($resolution).'</span>
                                                    <span class="inline-block w-1 h-1 rounded-full bg-gray-400"></span>
                                                    <span class="text-[10px] font-bold '.($isActive ? 'text-emerald-500' : 'text-amber-500').'">
                                                        '.($isActive ? 'ACTIVO' : 'PAUSADO').'
                                                    </span>
                                                </div>
                                            </div>

                                            <!-- Contexto en lista de descargas torrent -->
                                            <div class="p-3.5 rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-950 text-white space-y-2">
                                                <div class="flex items-center justify-between">
                                                    <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Enlace en Ficha</span>
                                                    <span class="text-[10px] text-emerald-400 font-bold">2.45 GB</span>
                                                </div>
                                                <div class="flex items-center justify-between p-2 rounded-lg bg-gray-900 border border-gray-800">
                                                    <div class="flex items-center gap-2">
                                                        <span class="movie-badge badge-color--'.e($color).'">'.e($name).'</span>
                                                        <span class="text-[11px] text-gray-400 font-mono">x265 HEVC</span>
                                                    </div>
                                                    <span class="text-xs text-emerald-400 font-bold font-mono">24 Seeders</span>
                                                </div>
                                            </div>

                                            <!-- Torrents existentes con esta calidad -->
                                            <div class="flex items-center justify-between p-3 rounded-xl border border-gray-100 dark:border-gray-800/80 bg-white dark:bg-gray-900/40 text-xs">
                                                <span class="text-gray-500 dark:text-gray-400">Torrents vinculados</span>
                                                <span class="font-bold text-gray-900 dark:text-gray-100 px-2 py-0.5 rounded-full bg-gray-100 dark:bg-gray-800 text-[11px]">
                                                    '.$torrentsCount.' descargas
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
