<?php

namespace App\Filament\Resources\Series\RelationManagers;

use App\Models\Episode;
use App\Models\Language;
use App\Models\Quality;
use App\Services\TorrentParserService;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;

class TorrentsRelationManager extends RelationManager
{
    protected static string $relationship = 'torrents';

    protected static ?string $title = 'Enlaces Torrent & Magnets';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('season_id')
                    ->label('Temporada asignada')
                    ->options(fn (): array => $this->getOwnerRecord()->seasons()->pluck('name', 'id')->toArray())
                    ->placeholder('Pack Serie Completa (Sin temporada específica)')
                    ->searchable()
                    ->live(),

                Select::make('episode_id')
                    ->label('Capítulo asignado')
                    ->options(function (Get $get): array {
                        $seasonId = $get('season_id');
                        if (! $seasonId) {
                            return [];
                        }

                        return Episode::where('season_id', $seasonId)
                            ->orderBy('episode_number')
                            ->get(['id', 'episode_number', 'name'])
                            ->mapWithKeys(fn (Episode $episode): array => [
                                $episode->id => 'Capítulo '.$episode->episode_number.' · '.$episode->name,
                            ])
                            ->all();
                    })
                    ->placeholder('Pack Temporada Completa')
                    ->searchable()
                    ->visible(fn (Get $get): bool => filled($get('season_id'))),

                Select::make('quality')
                    ->label('Calidad')
                    ->options(function (): array {
                        $db = Quality::where('is_active', true)->orderBy('sort_order')->pluck('name', 'name')->toArray();

                        return ! empty($db) ? $db : [
                            '720p' => '720p',
                            '1080p' => '1080p',
                            '2160p 4K' => '2160p 4K',
                            'WEB-DL' => 'WEB-DL',
                            'HDTV' => 'HDTV',
                        ];
                    })
                    ->searchable()
                    ->required(),

                Select::make('codec')
                    ->label('Codec')
                    ->options([
                        'x264' => 'x264',
                        'x265 HEVC' => 'x265 HEVC',
                        'AV1' => 'AV1',
                    ]),

                Select::make('audio_languages')
                    ->label('Idiomas de audio')
                    ->multiple()
                    ->searchable()
                    ->options(fn (): array => Language::active()->orderBy('sort_order')->orderBy('name')->get()->mapWithKeys(fn (Language $language): array => [$language->code => $language->flag.' '.$language->name])->all())
                    ->helperText('Gestiona idiomas y banderas desde Catálogo > Idiomas.'),

                TagsInput::make('subtitles')
                    ->label('Subtítulos')
                    ->suggestions(['Español', 'Inglés', 'Forzados', 'Completos']),

                TextInput::make('file_size')
                    ->label('Tamaño')
                    ->placeholder('Ej. 1.45 GB o 18.2 GB (Pack)'),

                Hidden::make('file_size_bytes'),

                TextInput::make('magnet_link')
                    ->label('Enlace Magnet')
                    ->placeholder('magnet:?xt=urn:btih:...')
                    ->columnSpanFull(),

                FileUpload::make('torrent_file_path')
                    ->label('Archivo .torrent')
                    ->disk('public')
                    ->directory('torrents')
                    ->acceptedFileTypes(['application/x-bittorrent', '.torrent'])
                    ->live()
                    ->afterStateUpdated(function ($state, Set $set): void {
                        if (! $state) {
                            return;
                        }

                        if (is_string($state)) {
                            try {
                                $parsed = app(TorrentParserService::class)->parse(Storage::disk('public')->path($state));
                                $set('info_hash', $parsed['info_hash']);
                                $set('file_size', $parsed['file_size']);
                                $set('file_size_bytes', $parsed['file_size_bytes']);
                                $set('magnet_link', $parsed['magnet_link']);
                            } catch (\Throwable) {
                                return;
                            }
                        }
                    })
                    ->columnSpanFull(),

                TextInput::make('info_hash')
                    ->label('Info Hash')
                    ->maxLength(40),

                Toggle::make('is_verified')
                    ->label('Torrent Verificado')
                    ->default(true),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('season.name')
                    ->label('Temporada')
                    ->default('Serie Completa')
                    ->badge()
                    ->color('info'),

                TextColumn::make('episode.name')
                    ->label('Capítulo')
                    ->default('Pack Temporada')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('quality')
                    ->label('Calidad')
                    ->badge()
                    ->color('warning'),

                TextColumn::make('file_size')
                    ->label('Tamaño')
                    ->alignCenter(),

                IconColumn::make('is_verified')
                    ->label('Verificado')
                    ->boolean()
                    ->alignCenter(),

                TextColumn::make('downloads_count')
                    ->label('Descargas')
                    ->numeric()
                    ->alignCenter(),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
