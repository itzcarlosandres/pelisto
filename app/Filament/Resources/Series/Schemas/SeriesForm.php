<?php

namespace App\Filament\Resources\Series\Schemas;

use App\Filament\Resources\Series\SeriesResource;
use App\Filament\SeoFields;
use App\Models\Genre;
use App\Services\SeriesMetadataService;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;

class SeriesForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                SeoFields::section(),
                // Columna principal (2/3 de ancho)
                Group::make([
                    Section::make('Autocompletado Inteligente de Series')
                        ->description('Escribe el título para importar automáticamente datos, carátulas, géneros, temporadas y capítulos desde TMDb.')
                        ->icon(Heroicon::OutlinedSparkles)
                        ->compact()
                        ->schema([
                            Select::make('search_reference')
                                ->label('Buscar serie')
                                ->placeholder('Escribe al menos 2 caracteres (ej. Breaking Bad, Stranger Things, Dark)…')
                                ->searchable()
                                ->live()
                                ->dehydrated(false)
                                ->allowHtml()
                                ->optionsLimit(10)
                                ->prefixIcon(Heroicon::OutlinedMagnifyingGlass)
                                ->getSearchResultsUsing(fn (string $search): array => self::searchOptions($search))
                                ->getOptionLabelUsing(fn (string $value): ?string => self::optionLabel($value))
                                ->afterStateUpdated(function (?string $state, Set $set): void {
                                    if (! $state || ! str_contains($state, ':')) {
                                        $set('existing_series_id', null);
                                        $set('existing_series_title', null);

                                        return;
                                    }

                                    [$source, $id] = explode(':', $state, 2);

                                    $metadataService = app(SeriesMetadataService::class);
                                    $payload = $metadataService->prepare($source, $id);

                                    self::fillFields($set, $payload);

                                    $existing = $metadataService->findExistingSeries($payload);

                                    if ($existing) {
                                        $set('existing_series_id', $existing->id);
                                        $set('existing_series_title', $existing->title);

                                        Notification::make()
                                            ->title('¡Serie ya registrada en el catálogo!')
                                            ->body("«{$existing->title}» ya existe en el sistema (#{$existing->id}). Se han cargado sus datos para revisión o actualización.")
                                            ->warning()
                                            ->persistent()
                                            ->actions([
                                                Action::make('open_existing')
                                                    ->label('Abrir ficha existente')
                                                    ->button()
                                                    ->url(SeriesResource::getUrl('edit', ['record' => $existing]))
                                                    ->openUrlInNewTab(),
                                            ])
                                            ->send();
                                    } else {
                                        $set('existing_series_id', null);
                                        $set('existing_series_title', null);
                                    }
                                })
                                ->helperText('Al elegir un resultado se rellenarán automáticamente todos los campos y carátulas.')
                                ->columnSpanFull(),

                            Placeholder::make('duplicate_alert')
                                ->hiddenLabel()
                                ->visible(fn (Get $get): bool => filled($get('existing_series_id')))
                                ->content(function (Get $get): HtmlString {
                                    $id = $get('existing_series_id');
                                    $title = $get('existing_series_title') ?: 'Esta serie';
                                    $editUrl = $id ? SeriesResource::getUrl('edit', ['record' => $id]) : '#';

                                    return new HtmlString('
                                        <div class="flex items-start gap-3 p-4 rounded-xl border border-amber-500/40 bg-amber-500/10 text-amber-900 dark:text-amber-200">
                                            <div class="flex-shrink-0 text-amber-500 mt-0.5">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                            </div>
                                            <div class="flex-1 text-xs leading-relaxed">
                                                <strong class="font-semibold block text-sm text-amber-900 dark:text-amber-100 mb-0.5">Aviso: Esta serie ya existe en el catálogo</strong>
                                                <span>Ya tienes registrada <strong>«'.e($title).'»</strong> en el sistema. Puedes editar la ficha existente para añadir nuevas temporadas o torrents.</span>
                                                <div class="mt-2.5">
                                                    <a href="'.e($editUrl).'" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-amber-500 text-white hover:bg-amber-600 transition-colors shadow-sm">
                                                        <span>Abrir ficha existente para editar</span>
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    ');
                                })
                                ->columnSpanFull(),

                            Toggle::make('auto_sync_seasons')
                                ->label('Importar temporadas y capítulos automáticamente')
                                ->helperText('Si está activado, al guardar la serie se descargarán y registrarán automáticamente todas sus temporadas y episodios.')
                                ->default(true)
                                ->dehydrated(true)
                                ->columnSpanFull(),

                            Hidden::make('existing_series_id')
                                ->dehydrated(false)
                                ->default(null),

                            Hidden::make('existing_series_title')
                                ->dehydrated(false)
                                ->default(null),

                            Hidden::make('cast_payload')
                                ->dehydrated(true)
                                ->default(null),
                        ]),

                    Section::make('Información General')
                        ->description('Título de la serie, título original y sinopsis argumental.')
                        ->icon(Heroicon::OutlinedTv)
                        ->compact()
                        ->schema([
                            Grid::make(['default' => 1, 'md' => 2])
                                ->schema([
                                    TextInput::make('title')
                                        ->label('Título en español')
                                        ->placeholder('Ej. Juego de Tronos')
                                        ->required()
                                        ->maxLength(255),

                                    TextInput::make('original_title')
                                        ->label('Título original')
                                        ->placeholder('Ej. Game of Thrones')
                                        ->maxLength(255),
                                ]),

                            Textarea::make('synopsis')
                                ->label('Sinopsis')
                                ->placeholder('Argumento general de la serie…')
                                ->rows(3)
                                ->columnSpanFull(),

                            Textarea::make('editorial_content')
                                ->label('Contenido editorial enriquecido (HTML / IA)')
                                ->placeholder('Se genera automáticamente con DeepSeek (<h3>, <p>, <ul>, <li> y enlaces internos)…')
                                ->rows(3)
                                ->helperText('Opcional. Permite etiquetas editoriales seguras y enlaces internos del catálogo.')
                                ->columnSpanFull(),
                        ]),

                    Section::make('Temporadas & Emisión')
                        ->description('Número de temporadas, episodios y años de emisión.')
                        ->icon(Heroicon::OutlinedCalendar)
                        ->compact()
                        ->schema([
                            Grid::make(['default' => 2, 'sm' => 4])
                                ->schema([
                                    TextInput::make('first_air_year')
                                        ->label('Año de inicio')
                                        ->numeric()
                                        ->placeholder('2011'),

                                    TextInput::make('end_year')
                                        ->label('Año fin')
                                        ->numeric()
                                        ->placeholder('2019'),

                                    TextInput::make('number_of_seasons')
                                        ->label('Temporadas')
                                        ->numeric()
                                        ->default(1),

                                    TextInput::make('number_of_episodes')
                                        ->label('Capítulos totales')
                                        ->numeric()
                                        ->default(1),
                                ]),

                            Grid::make(['default' => 1, 'sm' => 3])
                                ->schema([
                                    TextInput::make('rating_tmdb')
                                        ->label('Nota TMDb')
                                        ->numeric()
                                        ->step('0.1')
                                        ->placeholder('8.5'),

                                    TextInput::make('imdb_rating')
                                        ->label('Nota IMDb')
                                        ->numeric()
                                        ->step('0.1')
                                        ->placeholder('9.2'),

                                    TextInput::make('trailer_youtube_id')
                                        ->label('YouTube Trailer ID')
                                        ->placeholder('dQw4w9WgXcQ'),
                                ]),
                        ]),
                ])->columnSpan(['default' => 1, 'lg' => 2]),

                // Columna lateral (1/3 de ancho)
                Group::make([
                    Section::make('Estado y Publicación')
                        ->compact()
                        ->schema([
                            ToggleButtons::make('status')
                                ->label('Estado')
                                ->options([
                                    'published' => 'Publicada',
                                    'returning' => 'En emisión',
                                    'ended' => 'Finalizada',
                                    'draft' => 'Borrador',
                                ])
                                ->colors([
                                    'published' => 'success',
                                    'returning' => 'info',
                                    'ended' => 'warning',
                                    'draft' => 'gray',
                                ])
                                ->default('published')
                                ->inline()
                                ->required(),

                            Toggle::make('is_featured')
                                ->label('Destacada en portada')
                                ->default(false),

                            Select::make('genres')
                                ->label('Géneros')
                                ->relationship('genres', 'name')
                                ->multiple()
                                ->preload()
                                ->searchable(),
                        ]),

                    Section::make('Multimedia')
                        ->compact()
                        ->schema([
                            FileUpload::make('poster_path')
                                ->label('Póster vertical (2:3)')
                                ->disk('public')
                                ->directory('series/posters')
                                ->image()
                                ->imageEditor(),

                            FileUpload::make('backdrop_path')
                                ->label('Fondo horizontal (Backdrop)')
                                ->disk('public')
                                ->directory('series/backdrops')
                                ->image()
                                ->imageEditor(),
                        ]),

                    Section::make('Identificadores Externos')
                        ->compact()
                        ->schema([
                            TextInput::make('tmdb_id')
                                ->label('TMDb ID')
                                ->numeric()
                                ->readOnly(),

                            TextInput::make('imdb_id')
                                ->label('IMDb ID')
                                ->maxLength(20)
                                ->readOnly(),

                            TextInput::make('slug')
                                ->label('Slug URL')
                                ->helperText('Se generará automáticamente si se deja vacío.')
                                ->maxLength(255),
                        ]),
                ])->columnSpan(['default' => 1, 'lg' => 1]),
            ]);
    }

    protected static function searchOptions(string $search): array
    {
        if (strlen(trim($search)) < 2) {
            return [];
        }

        try {
            $metadataService = app(SeriesMetadataService::class);
            $results = $metadataService->search($search);

            $options = [];
            foreach ($results as $item) {
                $key = "{$item['source']}:{$item['id']}";
                $title = e($item['title']);
                $year = $item['year'] ? " ({$item['year']})" : '';
                $badge = e($item['subtitle'] ?? 'TMDb');
                $posterHtml = $item['poster']
                    ? '<img src="'.e($item['poster']).'" class="w-8 h-11 object-cover rounded shadow flex-shrink-0" alt="" />'
                    : '<div class="w-8 h-11 bg-slate-800 rounded flex items-center justify-center text-[10px] text-slate-400 font-bold flex-shrink-0">TV</div>';

                $options[$key] = '
                    <div class="flex items-center gap-3 py-1 text-left">
                        '.$posterHtml.'
                        <div class="flex-1 min-w-0">
                            <div class="font-medium text-sm text-slate-900 dark:text-slate-100 truncate">'.$title.$year.'</div>
                            <div class="text-[11px] text-indigo-500 font-semibold">'.$badge.'</div>
                        </div>
                    </div>';
            }

            return $options;
        } catch (\Throwable) {
            return [];
        }
    }

    protected static function optionLabel(string $value): ?string
    {
        if (! str_contains($value, ':')) {
            return $value;
        }

        return 'Serie seleccionada (#'.explode(':', $value, 2)[1].')';
    }

    protected static function fillFields(Set $set, array $payload): void
    {
        $fields = [
            'title', 'original_title', 'synopsis', 'first_air_year', 'end_year',
            'tmdb_id', 'imdb_id', 'rating_tmdb', 'imdb_rating', 'trailer_youtube_id',
            'number_of_seasons', 'number_of_episodes',
        ];

        foreach ($fields as $field) {
            if (array_key_exists($field, $payload) && $payload[$field] !== null) {
                $set($field, $payload[$field]);
            }
        }

        if (! empty($payload['poster_path'])) {
            $set('poster_path', $payload['poster_path']);
        }

        if (! empty($payload['backdrop_path'])) {
            $set('backdrop_path', $payload['backdrop_path']);
        }

        if (! empty($payload['genres'])) {
            $genreIds = Genre::whereIn('name', $payload['genres'])->pluck('id')->toArray();
            if (! empty($genreIds)) {
                $set('genres', $genreIds);
            }
        }

        $set('cast_payload', json_encode([
            'cast' => $payload['cast'] ?? [],
            'creators' => $payload['creators'] ?? [],
        ]));
    }
}
