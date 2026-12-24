<?php

namespace App\Filament\Resources\NetworkSites\Pages;

use App\Filament\Resources\NetworkSites\NetworkSiteResource;
use App\Jobs\NotifyNetworkSatellitesJob;
use App\Models\NetworkSite;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;

class ManageNetworkSites extends ManageRecords
{
    protected static string $resource = NetworkSiteResource::class;

    public function getTitle(): string
    {
        return 'Red de Sitios (Web Madre)';
    }

    public function getSubheading(): ?string
    {
        return 'Autoriza tus dominios satélite para que reciban películas, series, torrents y enlaces automáticamente desde esta web.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('notify_all')
                ->label('Notificar a satélites ahora')
                ->icon('heroicon-o-bolt')
                ->color('gray')
                ->action(function (): void {
                    NotifyNetworkSatellitesJob::dispatch();

                    Notification::make()
                        ->title('Aviso enviado a la cola')
                        ->body('Los satélites activos sincronizarán los últimos cambios en segundos.')
                        ->success()
                        ->send();
                }),

            CreateAction::make()
                ->label('Autorizar nuevo satélite')
                ->icon('heroicon-o-plus')
                ->mutateDataUsing(function (array $data): array {
                    $token = NetworkSite::generateToken();
                    $data['token_hash'] = $token['hash'];
                    $data['token_prefix'] = $token['prefix'];
                    $data['filter_language'] = filled($data['filter_language'] ?? null) ? $data['filter_language'] : null;

                    session()->flash('network_new_token', $token['plain']);

                    return $data;
                })
                ->after(function (): void {
                    $plain = session('network_new_token');
                    if (is_string($plain) && $plain !== '') {
                        Notification::make()
                            ->title('Satélite autorizado — Copia su Token')
                            ->body("Pega este token en el panel del satélite (no se volverá a mostrar):\n{$plain}")
                            ->success()
                            ->persistent()
                            ->send();
                    }
                }),
        ];
    }
}
