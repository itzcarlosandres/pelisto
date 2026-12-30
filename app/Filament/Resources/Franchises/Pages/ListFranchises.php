<?php

namespace App\Filament\Resources\Franchises\Pages;

use App\Filament\Resources\Franchises\FranchiseResource;
use App\Services\FranchiseSyncService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListFranchises extends ListRecords
{
    protected static string $resource = FranchiseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sync_tmdb')
                ->label('Sincronizar desde TMDB')
                ->icon('heroicon-o-arrow-path')
                ->color('gray')
                ->requiresConfirmation()
                ->modalHeading('Sincronizar colecciones automáticamente')
                ->modalDescription('Revisará las películas con TMDB ID sin colección asignada y creará/vinculará sus sagas automáticamente.')
                ->action(function (FranchiseSyncService $sync): void {
                    $stats = $sync->syncAllMissing(limit: 100);

                    Notification::make()
                        ->title('Colecciones sincronizadas')
                        ->body("{$stats['processed']} revisadas · {$stats['linked']} vinculadas · {$stats['collections_created']} nuevas sagas.")
                        ->success()
                        ->send();
                }),
            CreateAction::make()->label('Nueva saga'),
        ];
    }
}
