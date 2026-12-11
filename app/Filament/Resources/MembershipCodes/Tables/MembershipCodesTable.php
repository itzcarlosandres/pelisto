<?php

namespace App\Filament\Resources\MembershipCodes\Tables;

use App\Models\MembershipCode;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MembershipCodesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Código')
                    ->searchable()
                    ->sortable()
                    ->fontFamily('mono')
                    ->copyable()
                    ->copyMessage('Código copiado'),

                TextColumn::make('tier')
                    ->label('Nivel')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => config('membership.tiers.'.$state.'.label', $state))
                    ->color(fn (string $state): string => config('membership.tiers.'.$state.'.badge_color', 'gray')),

                TextColumn::make('duration_days')
                    ->label('Duración')
                    ->formatStateUsing(fn (?int $state): string => $state ? $state.' días' : 'Permanente'),

                TextColumn::make('uses')
                    ->label('Canjes')
                    ->badge()
                    ->formatStateUsing(fn (MembershipCode $record): string => $record->uses.' / '.$record->max_uses)
                    ->color(fn (MembershipCode $record): string => $record->isRedeemable() ? 'success' : 'gray'),

                TextColumn::make('expires_at')
                    ->label('Caduca')
                    ->dateTime('d/m/Y')
                    ->placeholder('Sin caducidad')
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('Activo')
                    ->boolean(),

                TextColumn::make('created_at')
                    ->label('Creado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('tier')
                    ->label('Nivel')
                    ->options(fn (): array => collect(config('membership.tiers', []))->map(fn (array $tier): string => $tier['label'])->all()),

                TernaryFilter::make('is_active')
                    ->label('Activo'),

                Filter::make('redeemable')
                    ->label('Solo canjeables')
                    ->query(fn (Builder $query): Builder => $query->redeemable()),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('No hay códigos de membresía')
            ->emptyStateDescription('Crea el primer código para activar membresías desde la cuenta de los usuarios.');
    }
}
