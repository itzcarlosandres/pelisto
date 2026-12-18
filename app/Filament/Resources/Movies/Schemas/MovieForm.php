<?php

namespace App\Filament\Resources\Movies\Schemas;

use App\Filament\Resources\Movies\MovieResource;
use App\Filament\Resources\Movies\Pages\EditMovie;
use App\Filament\Resources\Movies\RelationManagers\PeopleRelationManager;
use App\Filament\SeoFields;
use App\Models\Franchise;
use App\Models\Genre;
use App\Models\Language;
use App\Models\Movie;
use App\Models\Quality;
use App\Services\MovieMetadataService;
use App\Services\TorrentParserService;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class MovieForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                // Columna principal (2/3 del ancho en pantallas grandes)
                Group::make([
                    Section::make('Autocompletado Inteligente')
                        ->description('Escribe el título para importar automáticamente datos, carátula, géneros y reparto desde TMDb o IMDb.')
                        ->icon(Heroicon::OutlinedSparkles)
                        ->compact()
                        ->collapsible()
                        ->collapsed(fn (?Movie $record): bool => (bool) $record?->exists)
                        ->extraAttributes(['class' => 'movie-form-section movie-form-search'])
                        ->schema([
                            Select::make('search_reference')
                                ->label('Buscar película')
                                ->placeholder('Escribe al menos 2 caracteres (ej. Inception, Gladiator)…')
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
                                        $set('existing_movie_id', null);
                                        $set('existing_movie_title', null);

                                        return;
                                    }

                                    [$source, $id] = explode(':', $state, 2);

                                    $metadataService = app(MovieMetadataService::class);
                                    $payload = $metadataService->prepare($source, $id);

                                    self::fillFields($set, $payload);

                                    $existing = $metadataService->findExistingMovie($payload);

                                    if ($existing) {
                                        $set('existing_movie_id', $existing->id);
                                        $set('existing_movie_title', $existing->title);

                                        Notification::make()
                                            ->title('¡Película ya registrada en el catálogo!')
                                            ->body("«{$existing->title}» ya existe en el sistema (#{$existing->id}). Se han cargado sus datos para revisión o actualización.")
                                            ->warning()
                                            ->persistent()
                                            ->actions([
                                                Action::make('open_existing')
                                                    ->label('Abrir ficha existente')
                                                    ->button()
                                                    ->url(MovieResource::getUrl('edit', ['record' => $existing]))
                                                    ->openUrlInNewTab(),
                                            ])
                                            ->send();
                                    } else {
                                        $set('existing_movie_id', null);
                                        $set('existing_movie_title', null);
                                    }
                                })
                                ->helperText('Al elegir un resultado se rellenarán automáticamente los campos y se descargarán las imágenes.')
                                ->columnSpanFull(),

                            Placeholder::make('duplicate_alert')
                                ->hiddenLabel()
                                ->visible(fn (Get $get): bool => filled($get('existing_movie_id')))
                                ->content(function (Get $get, ?Movie $record): HtmlString {
                                    $id = $get('existing_movie_id');
                                    $title = $get('existing_movie_title') ?: 'Esta película';
                                    $editUrl = $id ? MovieResource::getUrl('edit', ['record' => $id]) : '#';

                                    return new HtmlString('
                                        <div class="flex items-start gap-3 p-4 rounded-xl border border-amber-500/40 bg-amber-500/10 text-amber-900 dark:text-amber-200">
                                            <div class="flex-shrink-0 text-amber-500 mt-0.5">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                            </div>
                                            <div class="flex-1 text-xs leading-relaxed">
                                                <strong class="font-semibold block text-sm text-amber-900 dark:text-amber-100 mb-0.5">Aviso: Esta película ya existe en el catálogo</strong>
                                                <span>Ya tienes registrada <strong>«'.e($title).'»</strong> en el sistema. Puedes editar la ficha existente para añadir nuevas calidades o enlaces torrent en lugar de crear un duplicado.</span>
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

                            Hidden::make('existing_movie_id')
                                ->dehydrated(false)
                                ->default(null),

                            Hidden::make('existing_movie_title')
                                ->dehydrated(false)
                                ->default(null),

                            Hidden::make('cast_payload')
                                ->dehydrated(true)
                                ->default(null),
                        ]),

                    Section::make('Información General')
                        ->description('Título comercial, versión original y argumento.')
                        ->icon(Heroicon::OutlinedFilm)
                        ->compact()
                        ->extraAttributes(['class' => 'movie-form-section'])
                        ->schema([
                            Grid::make(['default' => 1, 'md' => 2])
                                ->schema([
                                    TextInput::make('title')
                                        ->label('Título')
                                        ->placeholder('Ej. El Origen')
                                        ->required()
                                        ->maxLength(255),

                                    TextInput::make('original_title')
                                        ->label('Título original')
                                        ->placeholder('Ej. Inception')
                                        ->maxLength(255),
                                ]),

                            Textarea::make('synopsis')
                                ->label('Sinopsis')
                                ->placeholder('Sinopsis o descripción del argumento…')
                                ->rows(3)
                                ->columnSpanFull(),

                            Textarea::make('editorial_content')
                                ->label('Contenido editorial enriquecido (HTML / IA)')
                                ->placeholder('Se genera automáticamente con DeepSeek (<h3>, <p>, <ul>, <li> y enlaces internos)…')
                                ->rows(3)
                                ->helperText('Opcional. Permite etiquetas editoriales seguras y enlaces internos del catálogo.')
                                ->columnSpanFull(),
                        ]),

                    Section::make('Ficha Técnica & Calificaciones')
                        ->description('Año, duración, notas en plataformas y enlace de tráiler.')
                        ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                        ->compact()
                        ->extraAttributes(['class' => 'movie-form-section'])
                        ->schema([
                            Grid::make(['default' => 2, 'sm' => 4])
                                ->schema([
                                    TextInput::make('release_year')
                                        ->label('Año')
                                        ->placeholder('2010')
                                        ->numeric()
                                        ->prefixIcon(Heroicon::OutlinedCalendar)
                                        ->minValue(1888)
                                        ->maxValue((int) date('Y') + 5),

                                    TextInput::make('duration_minutes')
                                        ->label('Duración')
                                        ->placeholder('148')
                                        ->numeric()
                                        ->prefixIcon(Heroicon::OutlinedClock)
                                        ->suffix('min')
                                        ->minValue(1)
                                        ->maxValue(600),

                                    TextInput::make('rating_tmdb')
                                        ->label('Rating TMDb')
                                        ->placeholder('8.4')
                                        ->numeric()
                                        ->step(0.1)
                                        ->prefixIcon(Heroicon::OutlinedStar)
                                        ->suffix('/10')
                                        ->minValue(0)
                                        ->maxValue(10),

                                    TextInput::make('imdb_rating')
                                        ->label('Rating IMDb')
                                        ->placeholder('8.8')
                                        ->numeric()
                                        ->step(0.1)
                                        ->prefixIcon(Heroicon::OutlinedStar)
                                        ->suffix('/10')
                                        ->minValue(0)
                                        ->maxValue(10),
                                ]),

                            TextInput::make('trailer_youtube_id')
                                ->label('Tráiler oficial (YouTube ID)')
                                ->prefix('youtube.com/watch?v=')
                                ->prefixIcon(Heroicon::OutlinedPlay)
                                ->placeholder('cdx31ak4KbQ')
                                ->maxLength(20)
                                ->helperText('Solo el ID del vídeo (ej. cdx31ak4KbQ).')
                                ->columnSpanFull(),
                        ]),

                    Section::make('Saga e Identificadores Técnicos')
                        ->description('Franquicia cinematográfica, URL amigable e IDs de TMDb / IMDb.')
                        ->icon(Heroicon::OutlinedLink)
                        ->compact()
                        ->extraAttributes(['class' => 'movie-form-section'])
                        ->schema([
                            Grid::make(['default' => 1, 'md' => 2])
                                ->schema([
                                    Select::make('franchise_id')
                                        ->label('Saga / Colección')
                                        ->relationship('franchise', 'name')
                                        ->searchable()
                                        ->preload()
                                        ->createOptionForm([
                                            TextInput::make('name')
                                                ->label('Nombre de la saga')
                                                ->placeholder('Ej. Saga Dune, El Señor de los Anillos')
                                                ->required()
                                                ->maxLength(255),
                                            Textarea::make('overview')
                                                ->label('Descripción / Sinopsis de la saga')
                                                ->rows(2),
                                        ])
                                        ->createOptionUsing(fn (array $data): Franchise => Franchise::create([
                                            'name' => $data['name'],
                                            'slug' => Str::slug($data['name']),
                                            'overview' => $data['overview'] ?? null,
                                        ]))
                                        ->helperText('Muestra las demás películas de la saga en la ficha pública.'),

                                    TextInput::make('slug')
                                        ->label('Slug URL')
                                        ->placeholder('el-origen-2010')
                                        ->maxLength(255)
                                        ->unique(table: Movie::class, column: 'slug', ignoreRecord: true, modifyRuleUsing: fn ($rule) => $rule->whereNull('deleted_at'))
                                        ->prefixIcon(Heroicon::OutlinedHashtag)
                                        ->validationMessages([
                                            'unique' => 'Este slug URL ya está en uso por otra película.',
                                        ])
                                        ->helperText('Se auto-genera si se deja vacío.'),

                                    TextInput::make('imdb_id')
                                        ->label('IMDb ID')
                                        ->placeholder('tt1375666')
                                        ->prefixIcon(Heroicon::OutlinedIdentification)
                                        ->maxLength(20)
                                        ->unique(table: Movie::class, column: 'imdb_id', ignoreRecord: true, modifyRuleUsing: fn ($rule) => $rule->whereNull('deleted_at'))
                                        ->validationMessages([
                                            'unique' => 'Ya existe una película con este IMDb ID en el catálogo.',
                                        ]),

                                    TextInput::make('tmdb_id')
                                        ->label('TMDb ID')
                                        ->placeholder('27205')
                                        ->numeric()
                                        ->prefixIcon(Heroicon::OutlinedIdentification)
                                        ->maxValue(9999999)
                                        ->unique(table: Movie::class, column: 'tmdb_id', ignoreRecord: true, modifyRuleUsing: fn ($rule) => $rule->whereNull('deleted_at'))
                                        ->validationMessages([
                                            'unique' => 'Ya existe una película con este TMDb ID en el catálogo.',
                                        ]),
                                ]),
                        ]),

                    // Sección Reproductor Online y Streaming
                    Section::make('Streaming y Videos Online')
                        ->description('Añade servidores de video (Streamwish, Filemoon, Voe, Doodstream, YouTube o MP4) para ver la película online directamente.')
                        ->icon(Heroicon::OutlinedPlay)
                        ->compact()
                        ->collapsed()
                        ->collapsible()
                        ->extraAttributes(['class' => 'movie-form-section'])
                        ->schema([
                            Repeater::make('videos')
                                ->relationship('videos')
                                ->label('Servidores de video en streaming')
                                ->addActionLabel('Añadir servidor de video online')
                                ->itemLabel(fn (array $state): ?string => ($state['server_name'] ?? 'Video')
                                    .(filled($state['language'] ?? null) ? ' · '.$state['language'] : '')
                                    .(filled($state['quality'] ?? null) ? ' · '.$state['quality'] : '')
                                    .(filled($state['title'] ?? null) ? ' ('.$state['title'].')' : '')
                                )
                                ->collapsible()
                                ->cloneable()
                                ->defaultItems(0)
                                ->schema([
                                    Grid::make(['default' => 1, 'md' => 12])
                                        ->schema([
                                            Select::make('server_name')
                                                ->label('Servidor')
                                                ->options([
                                                    'Streamwish' => 'Streamwish',
                                                    'Filemoon' => 'Filemoon',
                                                    'Voe' => 'Voe',
                                                    'Doodstream' => 'Doodstream',
                                                    'Streamtape' => 'Streamtape',
                                                    'YouTube' => 'YouTube',
                                                    'Directo MP4 / HLS' => 'Directo MP4 / HLS',
                                                    'Embed' => 'Embed externo',
                                                ])
                                                ->default('Streamwish')
                                                ->required()
                                                ->native(false)
                                                ->columnSpan(['default' => 12, 'md' => 4]),

                                            TextInput::make('title')
                                                ->label('Etiqueta / Opción')
                                                ->placeholder('Ej. Opción 1 (Rápido)')
                                                ->maxLength(100)
                                                ->columnSpan(['default' => 12, 'md' => 4]),

                                            Select::make('language')
                                                ->label('Audio / Idioma')
                                                ->options([
                                                    'Latino' => '🇲🇽 Español Latino',
                                                    'Castellano' => '🇪🇸 Castellano',
                                                    'Subtitulado' => '💬 Subtitulado',
                                                    'Inglés' => '🇺🇸 Inglés',
                                                ])
                                                ->default('Latino')
                                                ->required()
                                                ->native(false)
                                                ->columnSpan(['default' => 12, 'md' => 2]),

                                            Select::make('quality')
                                                ->label('Calidad')
                                                ->options([
                                                    '1080p' => '1080p Full HD',
                                                    '720p' => '720p HD',
                                                    '2160p 4K' => '2160p 4K',
                                                    'SD' => 'SD 480p',
                                                ])
                                                ->default('1080p')
                                                ->required()
                                                ->native(false)
                                                ->columnSpan(['default' => 12, 'md' => 2]),

                                            TextInput::make('embed_url')
                                                ->label('URL de reproducción / Embed (iframe o video)')
                                                ->placeholder('https://streamwish.to/e/... o https://filemoon.sx/e/...')
                                                ->required()
                                                ->columnSpan(['default' => 12, 'md' => 10]),

                                            Toggle::make('is_active')
                                                ->label('Activo')
                                                ->default(true)
                                                ->columnSpan(['default' => 12, 'md' => 2]),
                                        ]),
                                ])
                                ->columnSpanFull(),
                        ]),

                    // Sección Descargas Directas Fuera de Torrent
                    Section::make('Descargas Directas (Servidores Cloud)')
                        ->description('Enlaces directos a servidores en la nube como Mega, Mediafire, Google Drive, 1Fichier, etc.')
                        ->icon(Heroicon::OutlinedCloudArrowDown)
                        ->compact()
                        ->collapsed()
                        ->collapsible()
                        ->extraAttributes(['class' => 'movie-form-section'])
                        ->schema([
                            Repeater::make('downloadLinks')
                                ->relationship('downloadLinks')
                                ->label('Servidores de descarga directa')
                                ->addActionLabel('Añadir enlace de descarga directa (DDL)')
                                ->itemLabel(fn (array $state): ?string => ($state['server'] ?? 'Descarga')
                                    .(filled($state['quality'] ?? null) ? ' · '.$state['quality'] : '')
                                    .(! empty($state['audio_languages']) && is_array($state['audio_languages']) ? ' · '.strtoupper(implode('/', $state['audio_languages'])) : '')
                                    .(filled($state['file_size'] ?? null) ? ' · '.$state['file_size'] : '')
                                )
                                ->mutateRelationshipDataBeforeCreateUsing(function (array $data): array {
                                    $data['parts_count'] = max(1, (int) ($data['parts_count'] ?? 1));
                                    $data['server'] = trim((string) ($data['server'] ?? '')) ?: 'Mega';
                                    $data['quality'] = trim((string) ($data['quality'] ?? '')) ?: '1080p';
                                    $data['is_active'] = (bool) ($data['is_active'] ?? true);

                                    return $data;
                                })
                                ->mutateRelationshipDataBeforeSaveUsing(function (array $data): array {
                                    $data['parts_count'] = max(1, (int) ($data['parts_count'] ?? 1));
                                    $data['server'] = trim((string) ($data['server'] ?? '')) ?: 'Mega';
                                    $data['quality'] = trim((string) ($data['quality'] ?? '')) ?: '1080p';
                                    $data['is_active'] = (bool) ($data['is_active'] ?? true);

                                    return $data;
                                })
                                ->collapsible()
                                ->cloneable()
                                ->defaultItems(0)
                                ->schema([
                                    Grid::make(['default' => 1, 'md' => 12])
                                        ->schema([
                                            Select::make('server')
                                                ->label('Servidor')
                                                ->options([
                                                    'Mega' => 'Mega.nz',
                                                    'Mediafire' => 'Mediafire',
                                                    'Google Drive' => 'Google Drive',
                                                    '1Fichier' => '1Fichier',
                                                    'Qiwi' => 'Qiwi',
                                                    'Terabox' => 'Terabox',
                                                    'Pixeldrain' => 'Pixeldrain',
                                                    'Rapidgator' => 'Rapidgator',
                                                    'Otro' => 'Otro servidor',
                                                ])
                                                ->default('Mega')
                                                ->required()
                                                ->native(false)
                                                ->columnSpan(['default' => 12, 'md' => 3]),

                                            TextInput::make('url')
                                                ->label('Enlace de descarga')
                                                ->placeholder('https://mega.nz/file/...')
                                                ->required()
                                                ->columnSpan(['default' => 12, 'md' => 6]),

                                            Select::make('quality')
                                                ->label('Calidad')
                                                ->options(function (): array {
                                                    $defaults = [
                                                        '1080p' => '1080p',
                                                        '2160p 4K' => '2160p 4K',
                                                        '720p' => '720p',
                                                        'MicroHD' => 'MicroHD',
                                                        'BDRip' => 'BDRip',
                                                        'HDRip' => 'HDRip',
                                                        'WEB-DL' => 'WEB-DL',
                                                        'DVDRip' => 'DVDRip',
                                                    ];
                                                    $dbQualities = Quality::query()
                                                        ->orderBy('name')
                                                        ->pluck('name', 'name')
                                                        ->all();

                                                    return array_merge($defaults, $dbQualities);
                                                })
                                                ->default('1080p')
                                                ->searchable()
                                                ->native(false)
                                                ->columnSpan(['default' => 12, 'md' => 3]),

                                            Select::make('audio_languages')
                                                ->label('Idiomas de audio')
                                                ->multiple()
                                                ->options([
                                                    'lat' => 'Latino (LAT)',
                                                    'cas' => 'Castellano (CAS)',
                                                    'eng' => 'Inglés (ENG)',
                                                    'sub' => 'Subtitulado (VOSE)',
                                                    'dual' => 'Dual',
                                                ])
                                                ->default(['lat'])
                                                ->searchable()
                                                ->native(false)
                                                ->columnSpan(['default' => 12, 'md' => 4]),

                                            TextInput::make('file_size')
                                                ->label('Tamaño')
                                                ->placeholder('Ej. 2.4 GB')
                                                ->columnSpan(['default' => 12, 'md' => 2]),

                                            TextInput::make('password')
                                                ->label('Contraseña (opcional)')
                                                ->placeholder('Ej. peliculastorrent.org')
                                                ->columnSpan(['default' => 12, 'md' => 3]),

                                            TextInput::make('parts_count')
                                                ->label('Número de partes')
                                                ->numeric()
                                                ->minValue(1)
                                                ->default(1)
                                                ->dehydrateStateUsing(fn ($state): int => max(1, (int) ($state ?? 1)))
                                                ->columnSpan(['default' => 12, 'md' => 2]),

                                            Toggle::make('is_active')
                                                ->label('Activo')
                                                ->default(true)
                                                ->columnSpan(['default' => 12, 'md' => 1]),
                                        ]),
                                ])
                                ->columnSpanFull(),
                        ]),

                    // Sección Multienlace de Torrents (solo en creación)
                    Section::make('Enlaces Torrent y Descargas (Multienlace)')
                        ->description('Sube archivos .torrent para extraer automáticamente el magnet link, hash y tamaño por calidad, o añade enlaces magnet directamente.')
                        ->icon(Heroicon::OutlinedArrowDownTray)
                        ->compact()
                        ->visibleOn('create')
                        ->extraAttributes(['class' => 'movie-form-section'])
                        ->schema([
                            Repeater::make('torrents')
                                ->relationship('torrents')
                                ->label('Lista de descargas torrent')
                                ->addActionLabel('Añadir enlace / calidad torrent')
                                ->itemLabel(fn (array $state): ?string => ($state['quality'] ?? 'Torrent')
                                    .(filled($state['file_size'] ?? null) ? ' · '.$state['file_size'] : '')
                                    .(filled($state['codec'] ?? null) ? ' · '.$state['codec'] : '')
                                    .(filled($state['info_hash'] ?? null) ? ' · Hash: '.substr($state['info_hash'], 0, 8).'…' : '')
                                )
                                ->collapsible()
                                ->cloneable()
                                ->defaultItems(0)
                                ->schema([
                                    Grid::make(['default' => 1, 'md' => 12])
                                        ->schema([
                                            FileUpload::make('torrent_file_path')
                                                ->label('Subir archivo .torrent')
                                                ->disk('public')
                                                ->directory('torrents')
                                                ->preserveFilenames()
                                                ->acceptedFileTypes([
                                                    'application/x-bittorrent',
                                                    'application/octet-stream',
                                                    'application/x-torrent',
                                                    'text/plain',
                                                ])
                                                ->helperText('Al subir el archivo .torrent se extraerán automáticamente el magnet link, info hash, tamaño y calidad.')
                                                ->live()
                                                ->afterStateUpdated(function ($state, Set $set): void {
                                                    self::processUploadedTorrent($state, $set);
                                                })
                                                ->columnSpanFull(),

                                            Textarea::make('magnet_link')
                                                ->label('Enlace Magnet')
                                                ->rows(2)
                                                ->placeholder('magnet:?xt=urn:btih:...')
                                                ->helperText('Se completa automáticamente al subir el archivo o puedes pegarlo directamente.')
                                                ->live(onBlur: true)
                                                ->afterStateUpdated(function (?string $state, Set $set, Get $get): void {
                                                    if (! $state) {
                                                        return;
                                                    }

                                                    if (preg_match('/xt=urn:btih:([a-zA-Z0-9]+)/i', $state, $matches)) {
                                                        if (! $get('info_hash')) {
                                                            $set('info_hash', strtolower($matches[1]));
                                                        }
                                                    }

                                                    if (preg_match('/dn=([^&]+)/i', $state, $dnMatches)) {
                                                        $dn = strtolower(urldecode($dnMatches[1]));
                                                        $detected = null;
                                                        $dbQualities = Quality::where('is_active', true)->orderBy('sort_order')->get();
                                                        foreach ($dbQualities as $qualityRecord) {
                                                            $needle = strtolower($qualityRecord->name);
                                                            if (str_contains($dn, $needle) || str_contains($dn, $qualityRecord->slug)) {
                                                                $detected = $qualityRecord->name;
                                                                break;
                                                            }
                                                        }

                                                        if ($detected) {
                                                            $set('quality', $detected);
                                                        } elseif (str_contains($dn, '2160p') || str_contains($dn, '4k')) {
                                                            $set('quality', '2160p 4K');
                                                        } elseif (str_contains($dn, '1080p')) {
                                                            $set('quality', '1080p');
                                                        } elseif (str_contains($dn, '720p')) {
                                                            $set('quality', '720p');
                                                        } elseif (str_contains($dn, 'web-dl') || str_contains($dn, 'webdl')) {
                                                            $set('quality', 'WEB-DL');
                                                        } elseif (str_contains($dn, 'bdrip') || str_contains($dn, 'brrip')) {
                                                            $set('quality', 'BDRip');
                                                        }

                                                        if (str_contains($dn, 'x265') || str_contains($dn, 'hevc')) {
                                                            $set('codec', 'x265 HEVC');
                                                        } elseif (str_contains($dn, 'av1')) {
                                                            $set('codec', 'AV1');
                                                        }
                                                    }
                                                })
                                                ->columnSpanFull(),

                                            Select::make('quality')
                                                ->label('Calidad')
                                                ->options(function (): array {
                                                    $db = Quality::where('is_active', true)
                                                        ->orderBy('sort_order')
                                                        ->pluck('name', 'name')
                                                        ->toArray();

                                                    return ! empty($db) ? $db : [
                                                        '1080p' => '1080p (Full HD)',
                                                        '2160p 4K' => '2160p (4K Ultra HD)',
                                                        '720p' => '720p (HD)',
                                                        'WEB-DL' => 'WEB-DL',
                                                        'BDRip' => 'BDRip',
                                                    ];
                                                })
                                                ->default('1080p')
                                                ->required()
                                                ->searchable()
                                                ->native(false)
                                                ->columnSpan(['default' => 12, 'sm' => 6, 'md' => 3]),

                                            Select::make('codec')
                                                ->label('Códec')
                                                ->options([
                                                    'x264' => 'x264 (H.264)',
                                                    'x265 HEVC' => 'x265 (HEVC)',
                                                    'AV1' => 'AV1',
                                                ])
                                                ->default('x264')
                                                ->native(false)
                                                ->columnSpan(['default' => 12, 'sm' => 6, 'md' => 3]),

                                            TextInput::make('file_size')
                                                ->label('Tamaño')
                                                ->placeholder('Ej. 2.4 GB')
                                                ->maxLength(32)
                                                ->prefixIcon(Heroicon::OutlinedServerStack)
                                                ->columnSpan(['default' => 12, 'sm' => 6, 'md' => 3]),

                                            Hidden::make('file_size_bytes'),

                                            TextInput::make('info_hash')
                                                ->label('Info Hash')
                                                ->placeholder('Hash SHA-1')
                                                ->maxLength(40)
                                                ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? strtolower(trim($state)) : null)
                                                ->prefixIcon(Heroicon::OutlinedKey)
                                                ->helperText('Hash único extraído del torrent.')
                                                ->columnSpan(['default' => 12, 'sm' => 6, 'md' => 3]),

                                            Select::make('audio_languages')
                                                ->label('Idiomas de audio')
                                                ->multiple()
                                                ->searchable()
                                                ->options(function (): array {
                                                    $options = Language::active()
                                                        ->orderBy('sort_order')
                                                        ->orderBy('name')
                                                        ->get()
                                                        ->mapWithKeys(fn (Language $lang): array => [
                                                            $lang->code => $lang->flag.' '.$lang->name,
                                                        ])
                                                        ->all();

                                                    return ! empty($options) ? $options : [
                                                        'lat' => '🇲🇽 Español latino',
                                                        'cas' => '🇪🇸 Castellano',
                                                        'eng' => '🇺🇸 Inglés',
                                                    ];
                                                })
                                                ->afterStateHydrated(function (?array $state, callable $set): void {
                                                    if (! is_array($state)) {
                                                        return;
                                                    }
                                                    $mapped = array_map(function ($val) {
                                                        $normalized = strtolower(trim((string) $val));
                                                        if ($normalized === 'latino' || str_contains($normalized, 'latino')) {
                                                            return 'lat';
                                                        }
                                                        if ($normalized === 'castellano' || $normalized === 'español' || $normalized === 'espanol') {
                                                            return 'cas';
                                                        }
                                                        if ($normalized === 'inglés' || $normalized === 'ingles' || $normalized === 'english') {
                                                            return 'eng';
                                                        }

                                                        return $val;
                                                    }, $state);
                                                    $set('audio_languages', array_values(array_unique($mapped)));
                                                })
                                                ->dehydrateStateUsing(function (?array $state): ?array {
                                                    if (! is_array($state)) {
                                                        return null;
                                                    }
                                                    $mapped = array_map(function ($val) {
                                                        $normalized = strtolower(trim((string) $val));
                                                        if ($normalized === 'latino' || str_contains($normalized, 'latino')) {
                                                            return 'lat';
                                                        }
                                                        if ($normalized === 'castellano' || $normalized === 'español' || $normalized === 'espanol') {
                                                            return 'cas';
                                                        }
                                                        if ($normalized === 'inglés' || $normalized === 'ingles' || $normalized === 'english') {
                                                            return 'eng';
                                                        }

                                                        return $val;
                                                    }, $state);

                                                    return array_values(array_unique($mapped));
                                                })
                                                ->default(['lat', 'cas', 'eng'])
                                                ->helperText('Gestiona idiomas y banderas desde Catálogo > Idiomas.')
                                                ->columnSpan(['default' => 12, 'md' => 6]),

                                            TagsInput::make('subtitles')
                                                ->label('Subtítulos')
                                                ->placeholder('Añadir subtítulo (Enter)…')
                                                ->default(['Español', 'Inglés'])
                                                ->suggestions(['Español', 'Inglés', 'Forzados', 'Completos', 'Francés', 'Portugués'])
                                                ->columnSpan(['default' => 12, 'md' => 6]),

                                            Toggle::make('is_verified')
                                                ->label('Enlace verificado')
                                                ->default(true)
                                                ->columnSpanFull(),
                                        ]),
                                ])
                                ->columnSpanFull(),
                        ]),
                ])->columnSpan(['default' => 1, 'lg' => 2]),

                // Columna lateral (1/3 del ancho en pantallas grandes)
                Group::make([
                    Section::make('Publicación')
                        ->icon(Heroicon::OutlinedGlobeAlt)
                        ->compact()
                        ->extraAttributes(['class' => 'movie-form-section'])
                        ->schema([
                            ToggleButtons::make('status')
                                ->label('Estado')
                                ->options([
                                    'draft' => 'Borrador',
                                    'published' => 'Publicada',
                                ])
                                ->icons([
                                    'draft' => Heroicon::OutlinedPencilSquare,
                                    'published' => Heroicon::OutlinedCheckCircle,
                                ])
                                ->colors([
                                    'draft' => 'gray',
                                    'published' => 'success',
                                ])
                                ->default('draft')
                                ->inline()
                                ->fullWidth()
                                ->required(),

                            Grid::make(['default' => 1, 'sm' => 2])
                                ->schema([
                                    Toggle::make('is_featured')
                                        ->label('Destacada en portada')
                                        ->helperText('En carrusel principal.'),

                                    TextInput::make('views_count')
                                        ->label('Visualizaciones')
                                        ->prefixIcon(Heroicon::OutlinedEye)
                                        ->numeric()
                                        ->default(0)
                                        ->minValue(0),
                                ]),
                        ]),

                    Section::make('Imágenes y Carátulas')
                        ->description('Sube el póster o fondo manualmente si no se importó desde TMDb.')
                        ->icon(Heroicon::OutlinedPhoto)
                        ->compact()
                        ->extraAttributes(['class' => 'movie-form-section'])
                        ->schema([
                            Grid::make(['default' => 1, 'sm' => 2])
                                ->schema([
                                    FileUpload::make('poster_path')
                                        ->label('Póster (2:3)')
                                        ->disk('public')
                                        ->directory('movies')
                                        ->image()
                                        ->imageEditor()
                                        ->maxSize(5120),

                                    FileUpload::make('backdrop_path')
                                        ->label('Backdrop')
                                        ->disk('public')
                                        ->directory('movies')
                                        ->image()
                                        ->imageEditor()
                                        ->maxSize(5120),
                                ]),
                        ]),

                    Section::make('Ficha y Vista Previa')
                        ->icon(Heroicon::OutlinedEye)
                        ->compact()
                        ->collapsible()
                        ->extraAttributes(['class' => 'movie-form-section'])
                        ->schema([
                            Placeholder::make('movie_summary_card')
                                ->hiddenLabel()
                                ->content(function (Get $get, ?Movie $record): HtmlString {
                                    $posterValue = $get('poster_path');
                                    $posterUrl = null;
                                    if (is_string($posterValue) && $posterValue !== '') {
                                        $posterUrl = asset('storage/'.ltrim($posterValue, '/'));
                                    } elseif (is_array($posterValue) && ! empty($posterValue)) {
                                        $first = reset($posterValue);
                                        if (is_string($first) && $first !== '') {
                                            $posterUrl = asset('storage/'.ltrim($first, '/'));
                                        } elseif ($first instanceof TemporaryUploadedFile && $first->isPreviewable()) {
                                            $posterUrl = $first->temporaryUrl();
                                        }
                                    } elseif ($posterValue instanceof TemporaryUploadedFile && $posterValue->isPreviewable()) {
                                        $posterUrl = $posterValue->temporaryUrl();
                                    }
                                    $title = $get('title') ?: 'Sin título';
                                    $year = $get('release_year');
                                    $duration = $get('duration_minutes');

                                    // Recopilar calidades, pesos e idiomas de los torrents
                                    $torrents = $record?->exists
                                        ? $record->torrents()->get(['quality', 'file_size', 'audio_languages'])->toArray()
                                        : (array) ($get('torrents') ?? []);
                                    $qualities = [];
                                    $sizes = [];
                                    $languages = [];

                                    foreach ($torrents as $torrent) {
                                        if (! empty($torrent['quality']) && ! in_array($torrent['quality'], $qualities, true)) {
                                            $qualities[] = $torrent['quality'];
                                        }
                                        if (! empty($torrent['file_size']) && ! in_array($torrent['file_size'], $sizes, true)) {
                                            $sizes[] = $torrent['file_size'];
                                        }
                                        if (! empty($torrent['audio_languages']) && is_array($torrent['audio_languages'])) {
                                            foreach ($torrent['audio_languages'] as $lang) {
                                                if (! in_array($lang, $languages, true)) {
                                                    $languages[] = $lang;
                                                }
                                            }
                                        }
                                    }

                                    // Géneros asignados
                                    $genreIds = (array) ($get('genres') ?? []);
                                    $genreNames = ! empty($genreIds)
                                        ? Genre::whereIn('id', $genreIds)->pluck('name')->all()
                                        : [];

                                    // Si no hay datos cargados, mostrar tarjeta vacía minimalista
                                    if (! $posterUrl && empty($qualities) && empty($sizes) && empty($languages)) {
                                        return new HtmlString('
                                            <div class="flex items-center gap-3 p-3 border border-dashed border-gray-200 dark:border-gray-800 rounded-lg bg-gray-50/50 dark:bg-gray-900/40 text-gray-400 dark:text-gray-500">
                                                <div class="w-8 h-8 shrink-0 rounded-full bg-gray-100 dark:bg-gray-800/80 flex items-center justify-center">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                                </div>
                                                <div class="min-w-0">
                                                    <p class="text-xs font-medium text-gray-600 dark:text-gray-300">Sin vista previa</p>
                                                    <p class="text-[11px] text-gray-400 dark:text-gray-500 truncate">Importa o añade torrents</p>
                                                </div>
                                            </div>
                                        ');
                                    }

                                    $posterHtml = '';
                                    if ($posterUrl) {
                                        $posterHtml = '
                                            <div style="width:84px;height:126px;overflow:hidden;border-radius:8px;border:1px solid rgba(255,255,255,0.12);background:#09090b;">
                                                <img src="'.e($posterUrl).'" alt="'.e($title).'" style="width:100%;height:100%;object-fit:cover;display:block;" />
                                            </div>
                                        ';
                                    }

                                    $metaLine = implode(' · ', array_filter([$year, $duration ? $duration.' min' : null]));
                                    $headerHtml = '
                                        <div style="min-width:0;">
                                            <p style="margin:0;font-size:13.5px;font-weight:600;line-height:1.3;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">'.e($title).'</p>
                                            '.($metaLine ? '<p style="margin:2px 0 0;font-size:11.5px;opacity:0.65;">'.e($metaLine).'</p>' : '').'
                                        </div>
                                    ';

                                    // Generar badges de calidad
                                    $qualityBadgesHtml = '';
                                    $qualityColorMap = ! empty($qualities)
                                        ? Quality::whereIn('name', $qualities)->pluck('badge_color', 'name')->all()
                                        : [];

                                    foreach ($qualities as $q) {
                                        $color = $qualityColorMap[$q] ?? (str_contains(strtolower($q), '4k') || str_contains($q, '2160p') ? 'warning' : 'info');
                                        $cls = 'badge-color--'.$color;
                                        $qualityBadgesHtml .= '<span class="movie-badge '.$cls.'"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>'.e($q).'</span>';
                                    }

                                    // Generar badges de peso
                                    $sizeBadgesHtml = '';
                                    foreach ($sizes as $s) {
                                        $sizeBadgesHtml .= '<span class="movie-badge movie-badge--size"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2 1 3 3 3h10c2 0 3-1 3-3V7M4 7c0-2 1-3 3-3h10c2 0 3 1 3 3M4 7h16M9 11h6"/></svg>'.e($s).'</span>';
                                    }

                                    // Generar badges de idioma
                                    $langBadgesHtml = '';
                                    foreach (array_slice($languages, 0, 4) as $lang) {
                                        $langBadgesHtml .= '<span class="movie-badge movie-badge--lang"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 100-6 3 3 0 000 6z"/></svg>'.e($lang).'</span>';
                                    }

                                    // Generar badges de género con su propio badge_color
                                    $genreBadgesHtml = '';
                                    $genreRecords = ! empty($genreIds)
                                        ? Genre::whereIn('id', $genreIds)->get(['id', 'name', 'badge_color'])
                                        : collect();
                                    foreach ($genreRecords->take(5) as $gr) {
                                        $gColor = $gr->badge_color ?: 'purple';
                                        $genreBadgesHtml .= '<span class="movie-badge badge-color--'.$gColor.'">'.e($gr->name).'</span>';
                                    }

                                    $badgesSection = '';
                                    if ($qualityBadgesHtml || $sizeBadgesHtml || $langBadgesHtml || $genreBadgesHtml) {
                                        $cellStyle = 'display:flex;flex-direction:column;gap:4px;min-width:0;';
                                        $labelStyle = 'font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:0.04em;opacity:0.55;';
                                        $groupStyle = 'display:flex;flex-wrap:wrap;gap:4px;';

                                        $badgesSection = '
                                            <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px 12px;margin-top:10px;padding-top:10px;border-top:1px solid rgba(255,255,255,0.08);">
                                                '.($qualityBadgesHtml ? '<div style="'.$cellStyle.'"><span style="'.$labelStyle.'">Calidad</span><div style="'.$groupStyle.'">'.$qualityBadgesHtml.'</div></div>' : '').'
                                                '.($sizeBadgesHtml ? '<div style="'.$cellStyle.'"><span style="'.$labelStyle.'">Peso</span><div style="'.$groupStyle.'">'.$sizeBadgesHtml.'</div></div>' : '').'
                                                '.($langBadgesHtml ? '<div style="'.$cellStyle.'"><span style="'.$labelStyle.'">Audio</span><div style="'.$groupStyle.'">'.$langBadgesHtml.'</div></div>' : '').'
                                                '.($genreBadgesHtml ? '<div style="'.$cellStyle.'"><span style="'.$labelStyle.'">Géneros</span><div style="'.$groupStyle.'">'.$genreBadgesHtml.'</div></div>' : '').'
                                            </div>
                                        ';
                                    }

                                    $gridCols = $posterHtml ? '84px minmax(0,1fr)' : 'minmax(0,1fr)';

                                    return new HtmlString('
                                        <div style="display:grid;grid-template-columns:'.$gridCols.';gap:14px;align-items:start;">
                                            '.$posterHtml.'
                                            <div style="min-width:0;">
                                                '.$headerHtml.'
                                                '.$badgesSection.'
                                            </div>
                                        </div>
                                    ');
                                }),
                        ]),

                    Section::make('Géneros Cinematográficos')
                        ->description('Se extraen automáticamente al importar de TMDb o IMDb.')
                        ->icon(Heroicon::OutlinedTag)
                        ->compact()
                        ->extraAttributes(['class' => 'movie-form-section'])
                        ->schema([
                            Select::make('genres')
                                ->label('Géneros')
                                ->relationship('genres', 'name')
                                ->multiple()
                                ->preload()
                                ->searchable()
                                ->live()
                                ->createOptionForm([
                                    TextInput::make('name')
                                        ->label('Nombre del género')
                                        ->required()
                                        ->maxLength(255),
                                ])
                                ->createOptionUsing(fn (array $data): Genre => Genre::create([
                                    'name' => $data['name'],
                                    'slug' => Str::slug($data['name']),
                                ]))
                                ->helperText('Puedes añadir o quitar géneros manualmente.')
                                ->columnSpanFull(),
                        ]),

                    Section::make('Reparto y Equipo (People)')
                        ->icon(Heroicon::OutlinedUsers)
                        ->compact()
                        ->collapsible()
                        ->collapsed()
                        ->visible(fn (?Movie $record): bool => (bool) $record?->exists)
                        ->extraAttributes(['class' => 'movie-form-section'])
                        ->schema([
                            Livewire::make(PeopleRelationManager::class, fn (Movie $record): array => [
                                'ownerRecord' => $record,
                                'pageClass' => EditMovie::class,
                            ])
                                ->key('movie-people-relation-manager'),
                        ]),

                    SeoFields::section()
                        ->compact()
                        ->columnSpanFull(),
                ])->columnSpan(['default' => 1, 'lg' => 1]),
            ]);
    }

    /**
     * Procesa un archivo .torrent subido para extraer magnet link, hash, tamaño y calidad.
     */
    public static function processUploadedTorrent(mixed $state, callable $set): void
    {
        if (empty($state)) {
            return;
        }

        if (is_array($state)) {
            $state = reset($state);
        }

        $filePath = null;
        $originalName = null;

        if ($state instanceof TemporaryUploadedFile) {
            $filePath = $state->getRealPath();
            $originalName = $state->getClientOriginalName();
        } elseif (is_string($state)) {
            $originalName = basename($state);
            if (is_file($state)) {
                $filePath = $state;
            } elseif (Storage::disk('public')->exists($state)) {
                $filePath = Storage::disk('public')->path($state);
            } elseif (Storage::exists($state)) {
                $filePath = Storage::path($state);
            }
        }

        if (! $filePath || ! is_file($filePath)) {
            return;
        }

        try {
            $parsed = app(TorrentParserService::class)->parse($filePath);

            $set('info_hash', $parsed['info_hash']);
            $set('file_size', $parsed['file_size']);
            $set('file_size_bytes', $parsed['file_size_bytes']);
            $set('magnet_link', $parsed['magnet_link']);

            if ($originalName) {
                $nameLower = strtolower($originalName);
                $detectedQuality = null;
                $activeQualities = Quality::where('is_active', true)->orderBy('sort_order')->get();
                foreach ($activeQualities as $qualityRecord) {
                    $needle = strtolower($qualityRecord->name);
                    if (str_contains($nameLower, $needle) || str_contains($nameLower, $qualityRecord->slug)) {
                        $detectedQuality = $qualityRecord->name;
                        break;
                    }
                }

                if ($detectedQuality) {
                    $set('quality', $detectedQuality);
                } elseif (str_contains($nameLower, '2160p') || str_contains($nameLower, '4k')) {
                    $set('quality', '2160p 4K');
                } elseif (str_contains($nameLower, '1080p')) {
                    $set('quality', '1080p');
                } elseif (str_contains($nameLower, '720p')) {
                    $set('quality', '720p');
                } elseif (str_contains($nameLower, 'web-dl') || str_contains($nameLower, 'webdl')) {
                    $set('quality', 'WEB-DL');
                } elseif (str_contains($nameLower, 'bdrip') || str_contains($nameLower, 'brrip')) {
                    $set('quality', 'BDRip');
                }

                if (str_contains($nameLower, 'x265') || str_contains($nameLower, 'hevc')) {
                    $set('codec', 'x265 HEVC');
                } elseif (str_contains($nameLower, 'av1')) {
                    $set('codec', 'AV1');
                } elseif (str_contains($nameLower, 'x264') || str_contains($nameLower, 'h264')) {
                    $set('codec', 'x264');
                }
            }

            Notification::make()
                ->title('Torrent analizado con éxito')
                ->body("Magnet link y hash extraídos correctamente ({$parsed['file_size']}).")
                ->success()
                ->send();
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Aviso al procesar torrent')
                ->body($e->getMessage())
                ->warning()
                ->send();
        }
    }

    /**
     * Rellena los campos del formulario con los metadatos resueltos.
     */
    protected static function fillFields(Set $set, array $payload): void
    {
        $mapping = [
            'title' => 'title',
            'original_title' => 'original_title',
            'synopsis' => 'synopsis',
            'release_year' => 'release_year',
            'duration_minutes' => 'duration_minutes',
            'imdb_id' => 'imdb_id',
            'tmdb_id' => 'tmdb_id',
            'rating_tmdb' => 'rating_tmdb',
            'imdb_rating' => 'imdb_rating',
            'trailer_youtube_id' => 'trailer_youtube_id',
            'poster_path' => 'poster_path',
            'backdrop_path' => 'backdrop_path',
        ];

        foreach ($mapping as $field => $key) {
            if (! empty($payload[$key])) {
                $set($field, $payload[$key]);
            }
        }

        if (! empty($payload['genres'])) {
            $ids = collect($payload['genres'])
                ->map(fn (string $name) => Genre::firstOrCreate(
                    ['slug' => Str::slug($name)],
                    ['name' => $name]
                )->id)
                ->all();

            $set('genres', $ids);
        }

        $set('cast_payload', json_encode([
            'cast' => $payload['cast'] ?? [],
            'directors' => $payload['directors'] ?? [],
        ]));
    }

    /**
     * @return array<string, string>
     */
    protected static function searchOptions(?string $search): array
    {
        if ($search === null || strlen(trim($search)) < 2) {
            return [];
        }

        $existingImdb = Movie::whereNotNull('imdb_id')->pluck('id', 'imdb_id')->all();
        $existingTmdb = Movie::whereNotNull('tmdb_id')->pluck('id', 'tmdb_id')->all();

        return app(MovieMetadataService::class)
            ->search($search)
            ->mapWithKeys(function (array $result) use ($existingImdb, $existingTmdb): array {
                $existsLocally = ($result['source'] === 'imdb' && isset($existingImdb[$result['id']]))
                    || ($result['source'] === 'tmdb' && isset($existingTmdb[(int) $result['id']]));

                return [
                    $result['source'].':'.$result['id'] => self::searchOptionLabel($result, $existsLocally),
                ];
            })
            ->all();
    }

    protected static function optionLabel(string $value): ?string
    {
        [$source, $id] = array_pad(explode(':', $value, 2), 2, null);

        return $source && $id ? strtoupper($source).' · '.$id : $value;
    }

    /**
     * @param  array{source: string, id: string, title: string, year: ?int, poster: ?string, subtitle: ?string}  $result
     */
    protected static function searchOptionLabel(array $result, bool $existsLocally = false): string
    {
        $poster = filled($result['poster'] ?? null)
            ? '<img class="movie-search-option__poster" src="'.e($result['poster']).'" alt="" loading="lazy">'
            : '<span class="movie-search-option__poster movie-search-option__poster--empty" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" /></svg></span>';

        $year = $result['year'] ?? null;
        $source = strtoupper($result['source'] ?? $result['subtitle'] ?? 'WEB');
        $badgeClass = strtolower($source) === 'tmdb' ? 'movie-search-badge--tmdb' : 'movie-search-badge--imdb';

        $existingBadge = $existsLocally
            ? '<span class="movie-search-badge movie-search-badge--existing">EN CATÁLOGO</span>'
            : '';

        return '<span class="movie-search-option">'
            .$poster
            .'<span class="movie-search-option__content">'
            .'<span class="movie-search-option__title">'.e($result['title']).'</span>'
            .'<span class="movie-search-option__meta-row">'
            .($year ? '<span class="movie-search-option__year">'.e((string) $year).'</span>' : '')
            .'<span class="movie-search-badge '.$badgeClass.'">'.e($source).'</span>'
            .$existingBadge
            .'</span>'
            .'</span>'
            .'</span>';
    }
}
