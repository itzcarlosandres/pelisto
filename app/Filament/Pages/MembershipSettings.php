<?php

namespace App\Filament\Pages;

use App\Services\MembershipSettingsService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Repeater;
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
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use UnitEnum;

class MembershipSettings extends Page
{
    protected string $view = 'filament.pages.membership-settings';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-star';

    protected static ?string $navigationLabel = 'Ajustes de membresía';

    protected static string|UnitEnum|null $navigationGroup = 'Comunidad';

    protected static ?int $navigationSort = 6;

    protected static ?string $title = 'Ajustes de membresía';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->is_admin;
    }

    public function mount(MembershipSettingsService $settings): void
    {
        abort_unless(static::canAccess(), 403);
        $this->form->fill($settings->toForm());
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([$this->getFormContentComponent()]);
    }

    public function form(Schema $schema): Schema
    {
        $tierOptions = collect(config('membership.tiers', []))->map(fn (array $tier): string => $tier['label'])->all();
        $benefitOptions = collect(config('membership.benefits', []))->all();
        $colorOptions = [
            'gray' => 'Gris',
            'info' => 'Azul',
            'success' => 'Verde',
            'warning' => 'Ámbar',
            'danger' => 'Rojo',
            'primary' => 'Índigo',
            'purple' => 'Morado',
            'rose' => 'Rosa',
            'teal' => 'Verde azulado',
        ];

        return $schema->statePath('data')->components([
            Section::make('Acceso y Membresías')
                ->description('Controla si el sitio exige registro/membresía y límites diarios, o si todos los enlaces son públicos y gratuitos.')
                ->icon('heroicon-o-lock-open')
                ->schema([
                    Toggle::make('require_membership')
                        ->label('Exigir membresía y límites de descarga')
                        ->helperText('Desactívalo para dejar todos los enlaces (torrents, descargas directas y vídeo online) 100% públicos y sin límites mientras consigues visitas. Puedes volver a activarlo cuando quieras.')
                        ->default(true),
                    Toggle::make('show_membership_nav')
                        ->label('Mostrar botón «Membresía» en el menú')
                        ->helperText('Desactívalo para ocultar el acceso de Membresía en la barra de navegación superior y móvil.')
                        ->default(true),
                ]),

            Section::make('Moneda')
                ->description('Símbolo y código que se muestran junto a los precios.')
                ->columns(2)
                ->schema([
                    TextInput::make('currency')->label('Código de moneda')->required()->maxLength(3)->placeholder('USD'),
                    TextInput::make('currency_symbol')->label('Símbolo')->required()->maxLength(5)->placeholder('$'),
                ]),

            Section::make('NOWPayments (Pagos automáticos)')
                ->description('Activa el pago automático con criptomonedas. Cuando NOWPayments confirme el pago vía IPN, la membresía se activará al instante.')
                ->columns(2)
                ->collapsible()
                ->schema([
                    Toggle::make('nowpayments_enabled')
                        ->label('Habilitar pagos automáticos con NOWPayments')
                        ->default(false),
                    Toggle::make('nowpayments_sandbox')
                        ->label('Modo Sandbox (Pruebas)')
                        ->helperText('Actívalo solo para probar con credenciales de api-sandbox.nowpayments.io.')
                        ->default(false),
                    TextInput::make('nowpayments_api_key')
                        ->label('API Key')
                        ->password()
                        ->revealable()
                        ->maxLength(255)
                        ->helperText('Se guarda cifrada en base de datos.'),
                    TextInput::make('nowpayments_ipn_secret')
                        ->label('IPN Secret Key')
                        ->password()
                        ->revealable()
                        ->maxLength(255)
                        ->helperText('URL del Webhook IPN: '.route('webhooks.nowpayments')),
                ]),

            Section::make('Planes y precios')
                ->description('Cada plan activa un nivel durante un número de días. El precio es informativo: el cobro es manual.')
                ->schema([
                    Repeater::make('plans')
                        ->hiddenLabel()
                        ->columns(2)
                        ->collapsible()
                        ->reorderable()
                        ->addActionLabel('Añadir plan')
                        ->itemLabel(fn (array $state): ?string => filled($state['label'] ?? null) ? $state['label'].' · '.($state['price'] ?? 0) : null)
                        ->schema([
                            TextInput::make('key')->label('Identificador')->required()->maxLength(64)->alphaDash()->helperText('Ej. supporter-1m'),
                            TextInput::make('label')->label('Nombre visible')->required()->maxLength(120),
                            Select::make('tier')->label('Nivel')->options($tierOptions)->required()->native(false),
                            TextInput::make('days')->label('Duración (días)')->numeric()->minValue(1)->maxValue(3650)->required(),
                            TextInput::make('price')->label('Precio')->numeric()->minValue(0)->step('0.01')->required(),
                        ]),
                ]),

            Section::make('Métodos de pago manuales')
                ->description('Instrucciones que verá el usuario al enviar su solicitud de pago.')
                ->schema([
                    Repeater::make('payment_methods')
                        ->hiddenLabel()
                        ->columns(2)
                        ->collapsible()
                        ->reorderable()
                        ->addActionLabel('Añadir método')
                        ->itemLabel(fn (array $state): ?string => $state['label'] ?? null)
                        ->schema([
                            TextInput::make('key')->label('Identificador')->required()->maxLength(32)->alphaDash()->helperText('Ej. transfer'),
                            TextInput::make('label')->label('Nombre visible')->required()->maxLength(120),
                            Textarea::make('instructions')->label('Instrucciones')->rows(3)->required()->columnSpanFull(),
                        ]),
                ]),

            Section::make('Niveles y beneficios')
                ->description('Los niveles se referencian desde los planes; los beneficios desde los niveles.')
                ->schema([
                    Repeater::make('tiers')
                        ->label('Niveles')
                        ->columns(2)
                        ->collapsible()
                        ->addActionLabel('Añadir nivel')
                        ->itemLabel(fn (array $state): ?string => $state['label'] ?? $state['key'] ?? null)
                        ->schema([
                            TextInput::make('key')->label('Identificador')->required()->maxLength(32)->alphaDash(),
                            TextInput::make('label')->label('Nombre visible')->required()->maxLength(60),
                            Select::make('badge_color')->label('Color de la insignia')->options($colorOptions)->required()->native(false),
                            CheckboxList::make('benefits')->label('Beneficios')->options($benefitOptions)->columns(2),
                        ]),

                    Repeater::make('benefits')
                        ->label('Beneficios')
                        ->columns(2)
                        ->collapsible()
                        ->addActionLabel('Añadir beneficio')
                        ->itemLabel(fn (array $state): ?string => $state['key'] ?? null)
                        ->schema([
                            TextInput::make('key')->label('Identificador')->required()->maxLength(64)->alphaDash(),
                            TextInput::make('description')->label('Descripción')->required()->maxLength(160),
                        ]),
                ]),
        ]);
    }

    protected function getFormContentComponent(): Component
    {
        return Form::make([EmbeddedSchema::make('form')])
            ->id('form')
            ->extraAttributes(['novalidate' => true])
            ->livewireSubmitHandler('save')
            ->footer([
                Actions::make([
                    Action::make('save')->label('Guardar ajustes')->icon('heroicon-o-check')->submit('save'),
                    Action::make('view')->label('Ver membresía')->icon('heroicon-o-arrow-up-right')->color('gray')->url(fn (): string => route('membership.index'))->openUrlInNewTab(),
                ])->extraAttributes(['class' => 'settings-save-bar']),
            ]);
    }

    public function save(MembershipSettingsService $settings): void
    {
        abort_unless(static::canAccess(), 403);

        $settings->save($settings->fromForm($this->form->getState()));

        Notification::make()->title('Ajustes de membresía guardados')->success()->send();
    }
}
