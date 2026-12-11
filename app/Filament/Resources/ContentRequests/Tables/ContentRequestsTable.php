<?php

namespace App\Filament\Resources\ContentRequests\Tables;

use App\Models\ContentRequest;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ContentRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('Título solicitado')->searchable()->wrap(),
                TextColumn::make('type')->label('Tipo')->formatStateUsing(fn (string $state): string => $state === 'movie' ? 'Película' : 'Serie'),
                TextColumn::make('year')->label('Año')->placeholder('—'),
                TextColumn::make('user.name')->label('Solicitante')->searchable(),
                TextColumn::make('status')->label('Estado')->formatStateUsing(fn (string $state): string => ContentRequest::STATUSES[$state] ?? $state)->badge()->color(fn (string $state): string => match ($state) {
                    'available' => 'success', 'rejected' => 'danger', 'reviewing' => 'info', default => 'warning'
                }),
                TextColumn::make('created_at')->label('Solicitado')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Estado')->options(ContentRequest::STATUSES),
                SelectFilter::make('type')->label('Tipo')->options(['movie' => 'Películas', 'series' => 'Series']),
            ])
            ->recordActions([
                EditAction::make()->label('Revisar'),
            ])
            ->modifyQueryUsing(fn ($query) => $query->with('user'))
            ->defaultSort('created_at', 'desc');
    }
}
