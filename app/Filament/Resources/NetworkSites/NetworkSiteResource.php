<?php

namespace App\Filament\Resources\NetworkSites;

use App\Filament\Resources\NetworkSites\Pages\ManageNetworkSites;
use App\Models\NetworkSite;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class NetworkSiteResource extends Resource
{
    protected static ?string $model = NetworkSite::class;

    protected static ?string $modelLabel = 'satélite';

    protected static ?string $pluralModelLabel = 'satélites';

    protected static ?string $navigationLabel = 'Red de Sitios (Hub)';

    protected static string|UnitEnum|null $navigationGroup = 'Herramientas';

    protected static ?int $navigationSort = 6;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-share';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->is_admin;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'md' => 2])->schema([
                TextInput::make('name')
                    ->label('Nombre del sitio satélite')
                    ->placeholder('Ej. CinePlay LAT')
                    ->required()
                    ->maxLength(120),

                TextInput::make('url')
                    ->label('URL del sitio satélite')
                    ->placeholder('https://cineplay.lat')
                    ->url()
                    ->required()
                    ->maxLength(255),

                Select::make('filter_type')
                    ->label('Contenido autorizado')
                    ->options([
                        'all' => 'Todo el catálogo (Películas y Series)',
                        'movies' => 'Solo Películas',
                        'series' => 'Solo Series',
                    ])
                    ->default('all')
                    ->required(),

                Select::make('filter_language')
                    ->label('Filtro por idioma')
                    ->options([
                        '' => 'Todos los idiomas',
                        'lat' => 'Solo Latino (LAT)',
                        'cas' => 'Solo Castellano (CAS)',
                        'eng' => 'Solo Inglés (ENG)',
                    ])
                    ->default(''),
            ]),

            Toggle::make('is_active')
                ->label('Satélite activo (autorizado para sincronizar)')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label('Satélite')
                    ->searchable()
                    ->weight('bold')
                    ->description(fn (NetworkSite $record): string => $record->url),

                TextColumn::make('filter_type')
                    ->label('Contenido')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'movies' => 'Solo Películas',
                        'series' => 'Solo Series',
                        default => 'Todo',
                    })
                    ->color('info'),

                TextColumn::make('filter_language')
                    ->label('Idioma')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => filled($state) ? strtoupper($state) : 'Todos')
                    ->color(fn (?string $state): string => filled($state) ? 'warning' : 'gray'),

                TextColumn::make('token_prefix')
                    ->label('Token')
                    ->fontFamily('mono')
                    ->copyable(false),

                TextColumn::make('synced_items_count')
                    ->label('Sincronizados')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('last_synced_at')
                    ->label('Última sincronización')
                    ->since()
                    ->placeholder('Nunca'),

                IconColumn::make('is_active')
                    ->label('Activo')
                    ->boolean(),
            ])
            ->recordActions([
                Action::make('toggle_active')
                    ->label(fn (NetworkSite $record): string => $record->is_active ? 'Pausar' : 'Activar')
                    ->icon(fn (NetworkSite $record): string => $record->is_active ? 'heroicon-o-pause-circle' : 'heroicon-o-play-circle')
                    ->color(fn (NetworkSite $record): string => $record->is_active ? 'warning' : 'success')
                    ->action(function (NetworkSite $record): void {
                        $record->update(['is_active' => ! $record->is_active]);
                    }),

                Action::make('regenerate_token')
                    ->label('Regenerar Token')
                    ->icon('heroicon-o-key')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalHeading('¿Regenerar Token de Autorización?')
                    ->modalDescription('El token anterior dejará de funcionar de inmediato y deberás pegarlo en el satélite.')
                    ->action(function (NetworkSite $record): void {
                        $token = NetworkSite::generateToken();
                        $record->update([
                            'token_hash' => $token['hash'],
                            'token_prefix' => $token['prefix'],
                        ]);

                        Notification::make()
                            ->title('Nuevo Token generado')
                            ->body("Copia este token ahora (no se volverá a mostrar):\n{$token['plain']}")
                            ->success()
                            ->persistent()
                            ->send();
                    }),

                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageNetworkSites::route('/'),
        ];
    }
}
