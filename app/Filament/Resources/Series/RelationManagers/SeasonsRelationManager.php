<?php

namespace App\Filament\Resources\Series\RelationManagers;

use App\Models\Season;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SeasonsRelationManager extends RelationManager
{
    protected static string $relationship = 'seasons';

    protected static ?string $title = 'Temporadas';

    protected static ?string $modelLabel = 'temporada';

    protected static ?string $pluralModelLabel = 'temporadas';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('season_number')
                    ->label('Número de temporada')
                    ->numeric()
                    ->required(),

                TextInput::make('name')
                    ->label('Nombre')
                    ->placeholder('Ej. Temporada 1')
                    ->required(),

                DatePicker::make('air_date')
                    ->label('Fecha de estreno'),

                TextInput::make('episode_count')
                    ->label('Número de capítulos')
                    ->numeric()
                    ->default(0),

                Textarea::make('overview')
                    ->label('Sinopsis de la temporada')
                    ->rows(3)
                    ->columnSpanFull(),

                FileUpload::make('poster_path')
                    ->label('Póster de temporada')
                    ->disk('public')
                    ->directory('series/seasons')
                    ->image()
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('poster_path')
                    ->label('Póster')
                    ->disk('public')
                    ->height(50)
                    ->getStateUsing(fn (Season $record): ?string => $record->poster_url),

                TextColumn::make('season_number')
                    ->label('#')
                    ->sortable()
                    ->alignCenter(),

                TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->weight('semibold'),

                TextColumn::make('episodes_count')
                    ->label('Capítulos')
                    ->counts('episodes')
                    ->badge()
                    ->color('info')
                    ->alignCenter(),

                TextColumn::make('air_date')
                    ->label('Estreno')
                    ->date('d/m/Y')
                    ->sortable(),
            ])
            ->defaultSort('season_number', 'asc')
            ->headerActions([
                CreateAction::make(),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
