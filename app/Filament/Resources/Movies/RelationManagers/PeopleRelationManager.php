<?php

namespace App\Filament\Resources\Movies\RelationManagers;

use Filament\Actions\AssociateAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\DissociateAction;
use Filament\Actions\DissociateBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PeopleRelationManager extends RelationManager
{
    protected static string $relationship = 'people';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('role')
                    ->label('Rol')
                    ->options([
                        'actor' => 'Actor',
                        'director' => 'Director',
                    ])
                    ->required()
                    ->native(false),

                TextInput::make('character_name')
                    ->label('Personaje')
                    ->maxLength(255)
                    ->helperText('Solo para actores.'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                ImageColumn::make('profile_path')
                    ->label('Foto')
                    ->disk('public')
                    ->circular()
                    ->height(40)
                    ->getStateUsing(fn ($record): ?string => $record->profile_path
                        ? asset('storage/'.$record->profile_path)
                        : null),

                TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('pivot.role')
                    ->label('Rol')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'director' ? 'Director' : 'Actor'),

                TextColumn::make('pivot.character_name')
                    ->label('Personaje')
                    ->placeholder('—')
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('pivot.role')
                    ->label('Rol')
                    ->options([
                        'actor' => 'Actor',
                        'director' => 'Director',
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
