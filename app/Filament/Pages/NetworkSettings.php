<?php

namespace App\Filament\Pages;

use App\Jobs\SyncNetworkBatchJob;
use App\Services\Network\SatelliteSyncService;
use App\Services\SettingsService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;
use UnitEnum;

class NetworkSettings extends Page
{
    protected string $view = 'filament.pages.network-settings';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-globe-alt';

    protected static ?string $navigationLabel = 'Sincronización de Red';

    protected static string|UnitEnum|null $navigationGroup = 'Herramientas';

    protected static ?int $navigationSort = 7;

    protected static ?string $title = 'Sincronización de Red (Modo Satélite)';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->is_admin;
    }

    public function mount(SettingsService $settings): void
    {
        abort_unless(static::canAccess(), 403);

        $this->form->fill([
            'satellite_enabled' => filter_var($settings->get('satellite_enabled', '0'), FILTER_VALIDATE_BOOLEAN),
            'satellite_hub_url' => (string) $settings->get('satellite_hub_url', ''),
            'satellite_hub_token' => (string) $settings->get('satellite_hub_token', ''),
            'satellite_batch_size' => (string) ((int) $settings->get('satellite_batch_size', '15') ?: 15),
            'satellite_download_files' => filter_var($settings->get('satellite_download_files', '1'), FILTER_VALIDATE_BOOLEAN),
        ]);
    }

    public function getSubheading(): ?string
    {
        return 'Conecta este dominio a tu Web Madre (PelisMaratón) para recibir todo el catálogo en piloto automático sin scrapers ni consumo de IA.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('testConnection')
                ->label('Probar Conexión')
                ->icon('heroicon-o-signal')
                ->color('info')
                ->action(function (SatelliteSyncService $sync): void {
                    $state = $this->form->getRawState();
                    $result = $sync->testConnection(
                        $state['satellite_hub_url'] ?? null,
                        $state['satellite_hub_token'] ?? null,
                    );

                    Notification::make()
                        ->title($result['ok'] ? 'Conexión exitosa' : 'Error de conexión')
                        ->body($result['message'])
                        ->{$result['ok'] ? 'success' : 'danger'}()
                        ->send();
                }),

            Action::make('syncNow')
                ->label('Sincronizar Nuevos')
                ->icon('heroicon-o-arrow-path')
                ->color('primary')
                ->action(function (SettingsService $settings, SatelliteSyncService $sync): void {
                    $this->persistSettings($settings);
                    $result = $sync->sync(full: false);

                    Notification::make()
                        ->title($result['ok'] ? 'Sincronización completada' : 'Error al sincronizar')
                        ->body($result['message'])
                        ->{$result['ok'] ? 'success' : 'warning'}()
                        ->send();
                }),

            Action::make('syncFull')
                ->label('Sincronizar Catálogo Completo')
                ->icon('heroicon-o-cloud-arrow-down')
                ->color('gray')
                ->requiresConfirmation()
                ->modalHeading('¿Sincronizar todo el catálogo poco a poco?')
                ->modalDescription('Se importará en segundo plano por lotes pequeños (con pausas de 10s entre tandas) para no saturar el VPS.')
                ->action(function (SettingsService $settings, SatelliteSyncService $sync): void {
                    $this->persistSettings($settings);
                    if (! $sync->isEnabled()) {
                        Notification::make()
                            ->title('Modo Satélite desactivado')
                            ->body('Activa el interruptor "Activar Modo Satélite" antes de sincronizar.')
                            ->warning()
                            ->send();

                        return;
                    }

                    $batchSize = max(5, min(50, (int) $settings->get('satellite_batch_size', '15')));
                    $settings->set('satellite_batch_running', '1');
                    SyncNetworkBatchJob::dispatch(1, $batchSize, '', now()->toIso8601String());

                    Notification::make()
                        ->title('Sincronización gradual iniciada')
                        ->body("Se procesará en segundo plano de {$batchSize} en {$batchSize} títulos con pausas de 10s para cuidar el VPS.")
                        ->success()
                        ->send();
                }),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([$this->getFormContentComponent()]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Conexión con Web Madre')
                    ->description('Activa el Modo Satélite únicamente en los dominios secundarios. En tu Web Madre principal déjalo desactivado.')
                    ->icon('heroicon-o-link')
                    ->schema([
                        Toggle::make('satellite_enabled')
                            ->label('Activar Modo Satélite (Recibir catálogo automático)')
                            ->helperText('Cuando está activo, esta web sincroniza cada 5 minutos y al instante por webhook desde la Web Madre.'),

                        Grid::make(['default' => 1, 'md' => 2])->schema([
                            TextInput::make('satellite_hub_url')
                                ->label('URL de la Web Madre')
                                ->url()
                                ->placeholder('https://pelismaraton.cv')
                                ->helperText('Dominio principal donde publicas el contenido.'),

                            TextInput::make('satellite_hub_token')
                                ->label('Token de Autorización')
                                ->password()
                                ->revealable()
                                ->placeholder('pm_net_...')
                                ->helperText('Token generado en la Web Madre → Red de Sitios.'),
                        ]),

                        Select::make('satellite_batch_size')
                            ->label('Títulos por tanda (Protección de VPS)')
                            ->options([
                                '10' => '10 títulos por tanda (Ultra suave)',
                                '15' => '15 títulos por tanda (Recomendado 4 cores / 8 GB)',
                                '25' => '25 títulos por tanda (Equilibrado)',
                                '50' => '50 títulos por tanda (Rápido)',
                            ])
                            ->default('15')
                            ->required()
                            ->helperText('Al sincronizar el catálogo completo, procesa cada tanda con pausas de 10 segundos para no saturar CPU ni RAM.'),

                        Toggle::make('satellite_download_files')
                            ->label('Descargar carátulas (.webp) y archivos .torrent localmente')
                            ->helperText('Recomendado para que este dominio sea 100% independiente.')
                            ->default(true),
                    ]),

                Section::make('Estado de Sincronización')
                    ->description('Resumen en vivo de la conexión y títulos recibidos en este dominio.')
                    ->icon('heroicon-o-chart-bar')
                    ->schema([
                        Placeholder::make('network_status_panel')
                            ->hiddenLabel()
                            ->content(function (SettingsService $settings): HtmlString {
                                $enabled = filter_var($settings->get('satellite_enabled', '0'), FILTER_VALIDATE_BOOLEAN);
                                $batchRunning = filter_var($settings->get('satellite_batch_running', '0'), FILTER_VALIDATE_BOOLEAN);
                                $hubUrl = (string) $settings->get('satellite_hub_url', '');
                                $lastSync = (string) $settings->get('satellite_last_synced_at', '');
                                $lastError = (string) $settings->get('satellite_last_error', '');
                                $moviesCount = (int) $settings->get('satellite_movies_count', '0');
                                $seriesCount = (int) $settings->get('satellite_series_count', '0');

                                $badgeClass = $batchRunning
                                    ? 'text-indigo-300 bg-indigo-500/15 border-indigo-400/40'
                                    : ($enabled ? 'text-emerald-400 bg-emerald-500/10 border-emerald-500/30' : 'text-slate-300 bg-white/5 border-white/10');
                                $statusLabel = $batchRunning
                                    ? 'Sincronizando lotes en segundo plano...'
                                    : ($enabled ? 'Modo Satélite Activo' : 'Modo Web Madre / Independiente');
                                $hubLabel = $hubUrl !== '' ? e($hubUrl) : 'Sin configurar';
                                $syncLabel = $lastSync !== '' ? e($lastSync) : 'Aún no ejecutada';

                                $errorHtml = $lastError !== ''
                                    ? '<div class="mt-3 rounded-lg border border-rose-500/30 bg-rose-500/10 px-3 py-2 text-xs text-rose-300">Último error: '.e($lastError).'</div>'
                                    : '';

                                return new HtmlString(
                                    '<div class="rounded-xl border border-white/10 bg-white/[0.02] p-4">'
                                    .'<div class="flex flex-wrap items-center justify-between gap-3 border-b border-white/10 pb-3">'
                                    .'<span class="inline-flex items-center gap-2 rounded-full border px-3 py-1 text-xs font-semibold '.$badgeClass.'">'.$statusLabel.'</span>'
                                    .'<span class="text-xs text-gray-400">Web Madre: <strong class="text-white">'.$hubLabel.'</strong></span>'
                                    .'</div>'
                                    .'<div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-3">'
                                    .'<div class="rounded-lg border border-white/10 bg-white/[0.02] p-3"><div class="text-[11px] text-gray-400">Última sincronización</div><div class="mt-1 text-sm font-bold text-white tabular-nums">'.$syncLabel.'</div></div>'
                                    .'<div class="rounded-lg border border-white/10 bg-white/[0.02] p-3"><div class="text-[11px] text-gray-400">Películas recibidas</div><div class="mt-1 text-sm font-bold text-indigo-300 tabular-nums">'.$moviesCount.'</div></div>'
                                    .'<div class="rounded-lg border border-white/10 bg-white/[0.02] p-3"><div class="text-[11px] text-gray-400">Series recibidas</div><div class="mt-1 text-sm font-bold text-sky-300 tabular-nums">'.$seriesCount.'</div></div>'
                                    .'</div>'
                                    .$errorHtml
                                    .'</div>'
                                );
                            })
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public function save(SettingsService $settings): void
    {
        $this->persistSettings($settings);

        Notification::make()
            ->title('Configuración de red guardada')
            ->body('Los ajustes del Modo Satélite se han actualizado correctamente.')
            ->success()
            ->send();
    }

    protected function persistSettings(SettingsService $settings): void
    {
        $state = $this->form->getState();

        $settings->setMany([
            'satellite_enabled' => ! empty($state['satellite_enabled']) ? '1' : '0',
            'satellite_hub_url' => rtrim(trim((string) ($state['satellite_hub_url'] ?? '')), '/'),
            'satellite_hub_token' => trim((string) ($state['satellite_hub_token'] ?? '')),
            'satellite_batch_size' => (string) max(5, min(50, (int) ($state['satellite_batch_size'] ?? 15))),
            'satellite_download_files' => ! empty($state['satellite_download_files']) ? '1' : '0',
        ]);
    }

    protected function getFormContentComponent(): Component
    {
        return Form::make([EmbeddedSchema::make('form')])
            ->id('form')
            ->livewireSubmitHandler('save')
            ->footer([
                Actions::make([
                    Action::make('save')
                        ->label('Guardar configuración')
                        ->icon('heroicon-o-check')
                        ->submit('save'),
                ])->extraAttributes(['class' => 'settings-save-bar']),
            ]);
    }
}
