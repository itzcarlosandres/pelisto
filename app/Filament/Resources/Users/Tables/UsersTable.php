<?php

namespace App\Filament\Resources\Users\Tables;

use App\Services\DownloadQuotaService;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        $tiers = config('membership.tiers', []);
        $tierOptions = collect($tiers)
            ->mapWithKeys(fn (array $tier, string $key): array => [$key => $tier['label'] ?? ucfirst($key)])
            ->all();

        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('email')
                    ->label('Correo')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('membership_tier')
                    ->label('Plan')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => $tiers[$state]['label'] ?? ucfirst((string) ($state ?: 'free')))
                    ->color(fn (?string $state): string => $tiers[$state]['badge_color'] ?? 'gray')
                    ->sortable(),

                TextColumn::make('membership_expires_at')
                    ->label('Vencimiento')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Sin vencimiento')
                    ->sortable(),

                TextColumn::make('free_downloads_used')
                    ->label('Descargas gratis')
                    ->formatStateUsing(fn (?int $state): string => ((int) $state).' / '.DownloadQuotaService::FREE_USER_LIMIT)
                    ->sortable(),

                IconColumn::make('is_admin')
                    ->label('Admin')
                    ->boolean()
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Registro')
                    ->since()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('membership_tier')
                    ->label('Plan')
                    ->options($tierOptions),

                TernaryFilter::make('is_admin')
                    ->label('Administrador'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
