<?php

namespace App\Filament\Resources\Movies\RelationManagers;

use App\Filament\Resources\Movies\Schemas\MovieForm;
use App\Models\Language;
use App\Models\Quality;
use Filament\Actions\AssociateAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\DissociateAction;
use Filament\Actions\DissociateBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TorrentsRelationManager extends RelationManager
{
    protected static string $relationship = 'torrents';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('quality')
                    ->label('Calidad')
                    ->options(function (): array {
                        $db = Quality::where('is_active', true)->orderBy('sort_order')->pluck('name', 'name')->toArray();

                        return ! empty($db) ? $db : [
                            '720p' => '720p',
                            '1080p' => '1080p',
                            '2160p 4K' => '2160p 4K',
                            'WEB-DL' => 'WEB-DL',
                            'BDRip' => 'BDRip',
                        ];
                    })
                    ->searchable()
                    ->required()
                    ->native(false),

                Select::make('codec')
                    ->label('Codec')
                    ->options([
                        'x264' => 'x264',
                        'x265 HEVC' => 'x265 HEVC',
                        'AV1' => 'AV1',
                    ])
                    ->native(false),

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
                    ->helperText('Gestiona idiomas y banderas desde Catálogo > Idiomas.'),

                TagsInput::make('subtitles')
                    ->label('Subtítulos')
                    ->placeholder('Español, Inglés…'),

                TextInput::make('file_size')
                    ->label('Tamaño')
                    ->placeholder('2.4 GB')
                    ->maxLength(32),

                Hidden::make('file_size_bytes'),

                TextInput::make('info_hash')
                    ->label('Info hash')
                    ->maxLength(40)
                    ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? strtolower(trim($state)) : null)
                    ->unique(ignoreRecord: true)
                    ->helperText('Se rellena automáticamente al subir el archivo .torrent.'),

                Textarea::make('magnet_link')
                    ->label('Magnet link')
                    ->rows(3)
                    ->placeholder('magnet:?xt=urn:btih:...')
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (?string $state, Set $set): void {
                        if ($state && preg_match('/xt=urn:btih:([a-zA-Z0-9]+)/i', $state, $matches)) {
                            $set('info_hash', strtolower($matches[1]));
                        }
                    })
                    ->columnSpanFull(),

                TextInput::make('seeders_count')
                    ->label('Seeders')
                    ->numeric()
                    ->default(0),

                TextInput::make('leechers_count')
                    ->label('Leechers')
                    ->numeric()
                    ->default(0),

                TextInput::make('downloads_count')
                    ->label('Descargas')
                    ->numeric()
                    ->default(0),

                Toggle::make('is_verified')
                    ->label('Verificado')
                    ->default(true),

                FileUpload::make('torrent_file_path')
                    ->label('Archivo .torrent')
                    ->disk('public')
                    ->directory('torrents')
                    ->preserveFilenames()
                    ->acceptedFileTypes([
                        'application/x-bittorrent',
                        'application/octet-stream',
                        'text/plain',
                    ])
                    ->helperText('Al subir el archivo se extraen el info hash, el tamaño y el magnet link.')
                    ->live()
                    ->afterStateUpdated(function (mixed $state, Set $set): void {
                        MovieForm::processUploadedTorrent($state, $set);
                    }),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('quality')
            ->columns([
                TextColumn::make('quality')
                    ->label('Calidad')
                    ->badge()
                    ->color(function (string $state): string {
                        $quality = Quality::where('name', $state)->first();

                        return $quality?->badge_color ?? 'info';
                    })
                    ->sortable(),

                TextColumn::make('codec')
                    ->label('Codec'),

                TextColumn::make('file_size')
                    ->label('Tamaño')
                    ->sortable(),

                TextColumn::make('audio_languages')
                    ->label('Audio')
                    ->badge()
                    ->formatStateUsing(function (mixed $state): string {
                        static $labels = null;
                        $labels ??= Language::pluck('name', 'code')->all();

                        return $labels[(string) $state] ?? strtoupper((string) $state);
                    })
                    ->toggleable(),

                TextColumn::make('info_hash')
                    ->label('Info hash')
                    ->limit(12)
                    ->copyable()
                    ->toggleable(),

                TextColumn::make('seeders_count')
                    ->label('Seeders')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('leechers_count')
                    ->label('Leechers')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('downloads_count')
                    ->label('Descargas')
                    ->numeric()
                    ->sortable(),

                IconColumn::make('is_verified')
                    ->label('Verificado')
                    ->boolean(),

                TextColumn::make('torrent_file_path')
                    ->label('Archivo')
                    ->formatStateUsing(fn (?string $state): string => $state ? 'Subido' : '—')
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('quality')
                    ->options(function (): array {
                        $db = Quality::where('is_active', true)->orderBy('sort_order')->pluck('name', 'name')->toArray();

                        return ! empty($db) ? $db : [
                            '720p' => '720p',
                            '1080p' => '1080p',
                            '2160p 4K' => '2160p 4K',
                            'WEB-DL' => 'WEB-DL',
                            'BDRip' => 'BDRip',
                        ];
                    }),

                SelectFilter::make('is_verified')
                    ->label('Verificado')
                    ->options([
                        '1' => 'Sí',
                        '0' => 'No',
                    ]),
            ])
            ->headerActions([
                CreateAction::make(),
                AssociateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DissociateAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DissociateBulkAction::make(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
