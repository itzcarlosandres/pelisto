<?php

namespace App\Filament\Resources\MembershipGrants\Tables;

use App\Models\MembershipGrant;
use App\Services\MembershipService;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class MembershipGrantsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')
                    ->label('Usuario')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('user.email')
                    ->label('Correo')
                    ->searchable()
                    ->color('gray')
                    ->toggleable(),

                TextColumn::make('tier')
                    ->label('Nivel')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => config('membership.tiers.'.$state.'.label', $state))
                    ->color(fn (string $state): string => config('membership.tiers.'.$state.'.badge_color', 'gray')),

                TextColumn::make('starts_at')
                    ->label('Desde')
                    ->dateTime('d/m/Y')
                    ->sortable(),

                TextColumn::make('ends_at')
                    ->label('Hasta')
                    ->dateTime('d/m/Y')
                    ->placeholder('Permanente')
                    ->sortable(),

                TextColumn::make('source')
                    ->label('Origen')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'code' => 'Código',
                        'payment' => 'Pago',
                        default => 'Equipo',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'code' => 'info',
                        'payment' => 'success',
                        default => 'gray',
                    }),

                TextColumn::make('created_at')
                    ->label('Creado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('starts_at', 'desc')
            ->filters([
                SelectFilter::make('tier')
                    ->label('Nivel')
                    ->options(fn (): array => collect(config('membership.tiers', []))->map(fn (array $tier): string => $tier['label'])->all()),

                SelectFilter::make('source')
                    ->label('Origen')
                    ->options([
                        'admin' => 'Equipo',
                        'code' => 'Código',
                        'payment' => 'Pago',
                    ]),

                Filter::make('active')
                    ->label('Solo vigentes')
                    ->query(fn (Builder $query): Builder => $query->active()),
            ])
            ->recordActions([
                EditAction::make(),

                Action::make('revoke')
                    ->label('Revocar membresía')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Revocar membresía del usuario')
                    ->modalDescription('Se finalizarán todos los grants vigentes de este usuario y volverá al nivel gratuito.')
                    ->visible(fn (MembershipGrant $record): bool => $record->isActive())
                    ->action(function (MembershipGrant $record): void {
                        app(MembershipService::class)->revoke($record->user);
                        Notification::make()->title('Membresía revocada')->success()->send();
                    }),

                Action::make('delete')
                    ->label('Eliminar')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function (MembershipGrant $record): void {
                        $user = $record->user;
                        $record->delete();
                        app(MembershipService::class)->recompute($user);
                        Notification::make()->title('Registro de membresía eliminado')->success()->send();
                    }),
            ])
            ->toolbarActions([
                BulkAction::make('revoke')
                    ->label('Revocar seleccionadas')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->deselectRecordsAfterCompletion()
                    ->action(function (Collection $records): void {
                        foreach ($records as $record) {
                            app(MembershipService::class)->revoke($record->user);
                        }

                        Notification::make()->title('Membresías revocadas')->success()->send();
                    }),
            ])
            ->emptyStateHeading('No hay membresías registradas')
            ->emptyStateDescription('Otorga la primera membresía o crea un código canjeable.');
    }
}
