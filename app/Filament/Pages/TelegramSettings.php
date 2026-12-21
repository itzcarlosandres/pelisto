<?php

namespace App\Filament\Pages;

use App\Services\SettingsService;
use App\Services\TelegramPublisherService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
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

class TelegramSettings extends Page
{
    protected string $view = 'filament.pages.telegram-settings';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-paper-airplane';

    protected static ?string $navigationLabel = 'Bot de Telegram';

    protected static string|UnitEnum|null $navigationGroup = 'Herramientas';

    protected static ?int $navigationSort = 5;

    protected static ?string $title = 'Bot de Telegram';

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
            'telegram_bot_token' => (string) $settings->get('telegram_bot_token', ''),
            'telegram_channel_id' => (string) $settings->get('telegram_channel_id', ''),
            'telegram_channel_url' => (string) $settings->get('telegram_channel_url', ''),
            'telegram_button_text' => (string) $settings->get('telegram_button_text', TelegramPublisherService::defaultButtonText()),
            'telegram_autopilot_enabled' => (bool) $settings->get('telegram_autopilot_enabled', false),
            'telegram_interval_minutes' => (string) ((int) $settings->get('telegram_interval_minutes', '15') ?: 15),
            'telegram_daily_limit' => (int) $settings->get('telegram_daily_limit', '20'),
            'telegram_template' => (string) $settings->get('telegram_template', TelegramPublisherService::defaultTemplate()),
        ]);
    }

    public function getSubheading(): ?string
    {
        return 'Conecta tu Bot de Telegram para publicar automáticamente películas y series con su carátula y enlace directo.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('testConnection')
                ->label('Probar Conexión con Telegram')
                ->icon('heroicon-o-signal')
                ->color('info')
                ->action(function (TelegramPublisherService $telegram): void {
                    $state = $this->form->getRawState();
                    $result = $telegram->testConnection(
                        $state['telegram_bot_token'] ?? null,
                        $state['telegram_channel_id'] ?? null,
                    );

                    Notification::make()
                        ->title($result['ok'] ? 'Conexión exitosa' : 'Error de conexión')
                        ->body($result['message'])
                        ->{$result['ok'] ? 'success' : 'danger'}()
                        ->send();
                }),

            Action::make('dispatchNow')
                ->label('Despachar 1 Ahora')
                ->icon('heroicon-o-paper-airplane')
                ->color('primary')
                ->action(function (SettingsService $settings, TelegramPublisherService $telegram): void {
                    $this->persistSettings($settings);
                    $result = $telegram->dispatchNext(ignoreAutopilot: true, ignoreDailyLimit: true);

                    Notification::make()
                        ->title($result['dispatched'] ? 'Publicado en Telegram' : 'Sin envíos')
                        ->body($result['message'])
                        ->{$result['dispatched'] ? 'success' : 'warning'}()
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
                Section::make('Credenciales del Bot & Canal Oficial')
                    ->description('Conecta tu Bot de Telegram para publicar automáticamente novedades y alimentar la comunidad.')
                    ->icon('heroicon-o-paper-airplane')
                    ->schema([
                        TextInput::make('telegram_bot_token')
                            ->label('Token del Bot de Telegram (@BotFather)')
                            ->password()
                            ->revealable()
                            ->placeholder('123456789:AAH...')
                            ->helperText('Token privado que te entrega @BotFather tras crear el bot. Nunca lo compartas.')
                            ->columnSpanFull(),

                        Grid::make(['default' => 1, 'md' => 2])
                            ->schema([
                                TextInput::make('telegram_channel_id')
                                    ->label('ID o Username del Canal de Publicación')
                                    ->placeholder('@pelismaraton')
                                    ->helperText('Username público del canal (ej: @micanal) o su ID numérico (-100...). El bot debe ser Administrador del canal.'),

                                TextInput::make('telegram_channel_url')
                                    ->label('Enlace Público del Canal (Para Botones en la Web)')
                                    ->url()
                                    ->placeholder('https://t.me/pelismaraton')
                                    ->helperText('Enlace al que se redirige a los visitantes al hacer clic en el botón de Telegram en la web.'),
                            ]),

                        TextInput::make('telegram_button_text')
                            ->label('Texto del Botón en Ficha de Película / Serie')
                            ->placeholder(TelegramPublisherService::defaultButtonText())
                            ->maxLength(160)
                            ->columnSpanFull(),
                    ]),

                Section::make('Publicación Automática & Plantilla')
                    ->description('Disparador dosificado en segundo plano para mantener el canal activo todo el día sin saturar el VPS.')
                    ->icon('heroicon-o-bolt')
                    ->schema([
                        Toggle::make('telegram_autopilot_enabled')
                            ->label('Piloto Automático Activo')
                            ->helperText('Cuando está activo, el cron publicará 1 película o serie pendiente según el intervalo elegido hasta alcanzar el límite diario (0 = todo el día sin tope).'),

                        Select::make('telegram_interval_minutes')
                            ->label('Frecuencia de envío (Intervalo para cuidar el VPS)')
                            ->options([
                                '1' => 'Cada 1 minuto (Máxima velocidad)',
                                '5' => 'Cada 5 minutos',
                                '15' => 'Cada 15 minutos (Recomendado VPS)',
                                '30' => 'Cada 30 minutos',
                                '60' => 'Cada 1 hora',
                                '120' => 'Cada 2 horas',
                            ])
                            ->default('15')
                            ->required()
                            ->helperText('Reparte las publicaciones a lo largo del día y evita sobrecargar el servidor.'),

                        Placeholder::make('telegram_stats')
                            ->hiddenLabel()
                            ->content(function (TelegramPublisherService $telegram): HtmlString {
                                $stats = $telegram->stats();
                                $limitLabel = $stats['daily_limit'] === 0 ? '∞' : (string) $stats['daily_limit'];
                                $autopilotActive = $telegram->isAutopilotEnabled();
                                $intervalMins = $telegram->intervalMinutes();
                                $intervalText = $intervalMins >= 60 ? ($intervalMins / 60).' h' : $intervalMins.' min';
                                $settingsSvc = app(SettingsService::class);
                                $lastRun = $settingsSvc->get('telegram_last_run_at');
                                $lastError = $settingsSvc->get('telegram_last_error');

                                $badgeClass = $autopilotActive
                                    ? 'text-emerald-400'
                                    : 'text-amber-400';
                                $statusText = $autopilotActive ? "Cada {$intervalText} (Activo)" : 'Pausado';

                                $diagnosticHtml = $lastRun
                                    ? '<span>Último envío: <strong class="text-white">'.e($lastRun).'</strong></span>'
                                    : '<span class="text-amber-300">Aún no ha corrido el cron automático (asegúrate de tener <code>php artisan schedule:run</code> cada 1 min).</span>';

                                if (! empty($lastError)) {
                                    $diagnosticHtml .= '<span class="w-full rounded-lg border border-rose-500/30 bg-rose-500/10 px-2.5 py-1.5 text-rose-300">Último error: '.e($lastError).'</span>';
                                }

                                return new HtmlString(
                                    '<div class="flex flex-wrap items-center gap-x-6 gap-y-2 rounded-xl border border-white/10 bg-white/[0.02] px-4 py-3 text-xs text-gray-300">'
                                    .'<span class="inline-flex items-center gap-2"><span class="h-2 w-2 rounded-full '.($autopilotActive ? 'bg-emerald-400' : 'bg-amber-400').'"></span>Frecuencia Cron: <strong class="'.$badgeClass.'">'.$statusText.'</strong></span>'
                                    .'<span>Enviados hoy: <strong class="rounded-md border border-emerald-500/30 bg-emerald-500/10 px-2 py-0.5 text-emerald-300">'.$stats['sent_today'].' / '.$limitLabel.'</strong></span>'
                                    .'<span>En cola pendientes: <strong class="rounded-md border border-sky-500/30 bg-sky-500/10 px-2 py-0.5 text-sky-300">'.$stats['pending_count'].'</strong></span>'
                                    .'<span>Total histórico: <strong class="text-white">'.$stats['total_sent'].'</strong></span>'
                                    .$diagnosticHtml
                                    .'</div>'
                                );
                            })
                            ->columnSpanFull(),

                        TextInput::make('telegram_daily_limit')
                            ->label('Límite Máximo Diario (Tope de Envíos al Día)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(500)
                            ->default(20)
                            ->suffix('títulos / día')
                            ->helperText('Controla cuántas películas o series publicar como máximo en Telegram cada día. Ingresa 0 para desactivar el límite y enviar todos los pendientes.'),

                        Textarea::make('telegram_template')
                            ->label('Plantilla del Mensaje de Telegram')
                            ->rows(12)
                            ->helperText('Soporta formato HTML (<b>, <i>, <code>). Se envía junto a la carátula y botón directo.')
                            ->columnSpanFull(),

                        Placeholder::make('telegram_variables')
                            ->label('Variables dinámicas disponibles para usar en la plantilla')
                            ->content(new HtmlString(
                                '<div class="flex flex-wrap gap-2">'
                                .collect(['{title}', '{type}', '{year}', '{quality}', '{size}', '{genres}', '{rating}', '{synopsis}', '{url}'])
                                    ->map(fn (string $var): string => '<code class="rounded-md border border-sky-500/30 bg-sky-500/10 px-2.5 py-1 text-xs font-medium text-sky-300">'.$var.'</code>')
                                    ->implode('')
                                .'</div>'
                            ))
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public function save(SettingsService $settings): void
    {
        $this->persistSettings($settings);

        Notification::make()
            ->title('Configuración guardada')
            ->body('Los ajustes del Bot de Telegram se han actualizado correctamente.')
            ->success()
            ->send();
    }

    protected function persistSettings(SettingsService $settings): void
    {
        $state = $this->form->getState();

        $settings->set('telegram_bot_token', trim((string) ($state['telegram_bot_token'] ?? '')));
        $settings->set('telegram_channel_id', trim((string) ($state['telegram_channel_id'] ?? '')));
        $settings->set('telegram_channel_url', trim((string) ($state['telegram_channel_url'] ?? '')));
        $settings->set('telegram_button_text', trim((string) ($state['telegram_button_text'] ?? '')));
        $settings->set('telegram_autopilot_enabled', ! empty($state['telegram_autopilot_enabled']) ? '1' : '0');
        $settings->set('telegram_interval_minutes', (string) max(1, (int) ($state['telegram_interval_minutes'] ?? 15)));
        $settings->set('telegram_daily_limit', (string) max(0, (int) ($state['telegram_daily_limit'] ?? 20)));
        $settings->set('telegram_template', (string) ($state['telegram_template'] ?? TelegramPublisherService::defaultTemplate()));
    }

    public function getFormContentComponent(): Component
    {
        return Form::make([EmbeddedSchema::make('form')])
            ->id('form')
            ->livewireSubmitHandler('save')
            ->footer([
                Actions::make([
                    Action::make('save')
                        ->label('Guardar configuración')
                        ->submit('save')
                        ->keyBindings(['mod+s']),
                ]),
            ]);
    }
}
