<?php

namespace App\Filament\Pages;

use App\Services\SettingsService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Concerns\HasUnsavedDataChangesAlert;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;
use UnitEnum;

class ThemeSettings extends Page
{
    use HasUnsavedDataChangesAlert;

    protected string $view = 'filament.pages.theme-settings';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-paint-brush';

    protected static ?string $navigationLabel = 'Apariencia y Colores';

    protected static string|UnitEnum|null $navigationGroup = 'Apariencia';

    protected static ?int $navigationSort = 10;

    protected static ?string $title = 'Apariencia y Colores';

    public ?array $data = [];

    public const PRESETS = [
        'cinema_violet' => [
            'name' => 'Dark Cinema Violet (Por defecto)',
            'description' => 'Acabado cinematográfico oscuro con acento lavanda y violeta luminoso.',
            'accent' => '#dedaff',
            'primary' => '#6366f1',
            'bg' => '#080b11',
            'surface' => '#111620',
            'text' => '#f3f4f8',
            'muted' => '#a3aebf',
            'btn_primary_bg' => '#ede8ff',
            'btn_primary_text' => '#14102c',
            'btn_secondary_bg' => '#1e2433',
            'btn_secondary_text' => '#f1f2f8',
            'meta_bg' => '#101726',
            'meta_text' => '#e9edf7',
            'telegram_color' => '#38bdf8',
            'admin_primary' => '#6366f1',
        ],
        'neon_cyan' => [
            'name' => 'Neon Cyberpunk / Cyan',
            'description' => 'Contraste eléctrico con cian vibrante e interfaz azulada profunda.',
            'accent' => '#38bdf8',
            'primary' => '#0284c7',
            'bg' => '#050a14',
            'surface' => '#0c1527',
            'text' => '#f0f9ff',
            'muted' => '#94a3b8',
            'btn_primary_bg' => '#38bdf8',
            'btn_primary_text' => '#04111d',
            'btn_secondary_bg' => '#11223a',
            'btn_secondary_text' => '#e0f2fe',
            'meta_bg' => '#0a1628',
            'meta_text' => '#e0f2fe',
            'telegram_color' => '#38bdf8',
            'admin_primary' => '#0284c7',
        ],
        'netflix_red' => [
            'name' => 'Carmesí / Netflix Red',
            'description' => 'Inspirado en grandes salas de cine con rojo pasión sobre negro absoluto.',
            'accent' => '#f87171',
            'primary' => '#e11d48',
            'bg' => '#0a0a0c',
            'surface' => '#141419',
            'text' => '#fafafa',
            'muted' => '#a1a1aa',
            'btn_primary_bg' => '#e11d48',
            'btn_primary_text' => '#ffffff',
            'btn_secondary_bg' => '#1f191d',
            'btn_secondary_text' => '#f4f4f5',
            'meta_bg' => '#161215',
            'meta_text' => '#f4f4f5',
            'telegram_color' => '#38bdf8',
            'admin_primary' => '#e11d48',
        ],
        'golden_amber' => [
            'name' => 'Golden Amber / Premios Óscar',
            'description' => 'Elegancia y calidez con tonos dorados y ámbar sobre carbón oscuro.',
            'accent' => '#fde68a',
            'primary' => '#d97706',
            'bg' => '#0c0a09',
            'surface' => '#1c1917',
            'text' => '#fafaf9',
            'muted' => '#a8a29e',
            'btn_primary_bg' => '#f59e0b',
            'btn_primary_text' => '#1c1205',
            'btn_secondary_bg' => '#26211d',
            'btn_secondary_text' => '#fef3c7',
            'meta_bg' => '#1a1612',
            'meta_text' => '#fef3c7',
            'telegram_color' => '#38bdf8',
            'admin_primary' => '#d97706',
        ],
        'emerald_matrix' => [
            'name' => 'Emerald Matrix',
            'description' => 'Verde esmeralda nítido de alta fidelidad sobre fondo negro obsidiana.',
            'accent' => '#6ee7b7',
            'primary' => '#059669',
            'bg' => '#060d09',
            'surface' => '#0d1a13',
            'text' => '#ecfdf5',
            'muted' => '#9ca3af',
            'btn_primary_bg' => '#34d399',
            'btn_primary_text' => '#022c22',
            'btn_secondary_bg' => '#11241b',
            'btn_secondary_text' => '#ecfdf5',
            'meta_bg' => '#0b1912',
            'meta_text' => '#ecfdf5',
            'telegram_color' => '#38bdf8',
            'admin_primary' => '#059669',
        ],
        'custom' => [
            'name' => 'Personalizado',
            'description' => 'Ajuste manual libre de cada color según tus preferencias.',
            'accent' => '#dedaff',
            'primary' => '#6366f1',
            'bg' => '#080b11',
            'surface' => '#111620',
            'text' => '#f3f4f8',
            'muted' => '#a3aebf',
            'btn_primary_bg' => '#ede8ff',
            'btn_primary_text' => '#14102c',
            'btn_secondary_bg' => '#1e2433',
            'btn_secondary_text' => '#f1f2f8',
            'meta_bg' => '#101726',
            'meta_text' => '#e9edf7',
            'telegram_color' => '#38bdf8',
            'admin_primary' => '#6366f1',
        ],
    ];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->is_admin;
    }

    public function getSubheading(): string
    {
        return 'Personaliza la paleta de colores, el ambiente cinemático y la apariencia visual del sitio web y del panel de control.';
    }

    public function mount(SettingsService $settings): void
    {
        abort_unless(static::canAccess(), 403);
        $site = $settings->site();
        $this->form->fill([
            'theme_preset' => $site['theme_preset'] ?? 'cinema_violet',
            'theme_accent_color' => $site['theme_accent_color'] ?? '#dedaff',
            'theme_primary_color' => $site['theme_primary_color'] ?? '#6366f1',
            'theme_bg_color' => $site['theme_bg_color'] ?? '#080b11',
            'theme_surface_color' => $site['theme_surface_color'] ?? '#111620',
            'theme_text_color' => $site['theme_text_color'] ?? '#f3f4f8',
            'theme_muted_color' => $site['theme_muted_color'] ?? '#a3aebf',
            'theme_btn_primary_bg' => $site['theme_btn_primary_bg'] ?? '#ede8ff',
            'theme_btn_primary_text' => $site['theme_btn_primary_text'] ?? '#14102c',
            'theme_btn_secondary_bg' => $site['theme_btn_secondary_bg'] ?? '#1e2433',
            'theme_btn_secondary_text' => $site['theme_btn_secondary_text'] ?? '#f1f2f8',
            'theme_meta_bg' => $site['theme_meta_bg'] ?? '#101726',
            'theme_meta_text' => $site['theme_meta_text'] ?? '#e9edf7',
            'theme_telegram_color' => $site['theme_telegram_color'] ?? '#38bdf8',
            'admin_primary_color' => $site['admin_primary_color'] ?? '#6366f1',
        ]);
        $this->rememberData();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('reset_defaults')
                ->label('Restablecer valores originales')
                ->icon('heroicon-o-arrow-path')
                ->color('gray')
                ->requiresConfirmation()
                ->modalHeading('¿Restablecer tema por defecto?')
                ->modalDescription('Esto restablecerá todos los colores al tema Dark Cinema Violet predeterminado.')
                ->action(function (SettingsService $settings): void {
                    $default = self::PRESETS['cinema_violet'];
                    $this->form->fill([
                        'theme_preset' => 'cinema_violet',
                        'theme_accent_color' => $default['accent'],
                        'theme_primary_color' => $default['primary'],
                        'theme_bg_color' => $default['bg'],
                        'theme_surface_color' => $default['surface'],
                        'theme_text_color' => $default['text'],
                        'theme_muted_color' => $default['muted'],
                        'theme_btn_primary_bg' => $default['btn_primary_bg'],
                        'theme_btn_primary_text' => $default['btn_primary_text'],
                        'theme_btn_secondary_bg' => $default['btn_secondary_bg'],
                        'theme_btn_secondary_text' => $default['btn_secondary_text'],
                        'theme_meta_bg' => $default['meta_bg'],
                        'theme_meta_text' => $default['meta_text'],
                        'theme_telegram_color' => $default['telegram_color'],
                        'admin_primary_color' => $default['admin_primary'],
                    ]);
                    $this->save();
                }),
            Action::make('view_site')
                ->label('Ver sitio público')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->url(fn (): string => route('home'))
                ->openUrlInNewTab(),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([$this->getFormContentComponent()]);
    }

    protected function getFormContentComponent(): Component
    {
        return Form::make([EmbeddedSchema::make('form')])
            ->id('form')
            ->extraAttributes(['novalidate' => true])
            ->livewireSubmitHandler('save')
            ->footer([
                Actions::make([
                    Action::make('save')
                        ->label('Guardar y aplicar colores')
                        ->icon('heroicon-o-check')
                        ->submit('save'),
                    Action::make('view')
                        ->label('Ver en el sitio')
                        ->icon('heroicon-o-arrow-top-right-on-square')
                        ->color('gray')
                        ->url(fn (): string => route('home'))
                        ->openUrlInNewTab(),
                ])->extraAttributes(['class' => 'settings-save-bar']),
            ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Esquema de Colores Predefinido')
                    ->description('Selecciona un estilo rápido o ajusta manualmente cada color en la sección inferior.')
                    ->icon('heroicon-o-swatch')
                    ->schema([
                        Select::make('theme_preset')
                            ->label('Preset de estilo')
                            ->options(collect(self::PRESETS)->mapWithKeys(fn (array $preset, string $key): array => [$key => $preset['name']]))
                            ->default('cinema_violet')
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (string $state, Set $set): void {
                                if ($state !== 'custom' && isset(self::PRESETS[$state])) {
                                    $preset = self::PRESETS[$state];
                                    $set('theme_accent_color', $preset['accent']);
                                    $set('theme_primary_color', $preset['primary']);
                                    $set('theme_bg_color', $preset['bg']);
                                    $set('theme_surface_color', $preset['surface']);
                                    $set('theme_text_color', $preset['text']);
                                    $set('theme_muted_color', $preset['muted']);
                                    $set('theme_btn_primary_bg', $preset['btn_primary_bg']);
                                    $set('theme_btn_primary_text', $preset['btn_primary_text']);
                                    $set('theme_btn_secondary_bg', $preset['btn_secondary_bg']);
                                    $set('theme_btn_secondary_text', $preset['btn_secondary_text']);
                                    $set('theme_meta_bg', $preset['meta_bg']);
                                    $set('theme_meta_text', $preset['meta_text']);
                                    $set('theme_telegram_color', $preset['telegram_color']);
                                    $set('admin_primary_color', $preset['admin_primary']);
                                }
                            })
                            ->helperText(fn (Get $get): string => self::PRESETS[$get('theme_preset')]['description'] ?? 'Personalización manual.'),
                    ]),

                Section::make('Paleta Cromática del Sitio Público')
                    ->description('Estos colores configuran las variables CSS (:root) que utiliza todo el frontend de PelículasTorrent.')
                    ->icon('heroicon-o-computer-desktop')
                    ->columns(2)
                    ->schema([
                        ColorPicker::make('theme_accent_color')
                            ->label('Color de Acento Web (--cinema-accent)')
                            ->helperText('Brillo de botones hero, estrellas IMDb, insignias de calidad y enlaces destacados.')
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('theme_preset', 'custom')),

                        ColorPicker::make('theme_primary_color')
                            ->label('Color Primario Web (--cinema-primary)')
                            ->helperText('Color base para botones de acción secundaria, enlaces y badges activos.')
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('theme_preset', 'custom')),

                        ColorPicker::make('theme_bg_color')
                            ->label('Fondo Principal Web (--cinema-bg)')
                            ->helperText('Color base oscuro de toda la página web.')
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('theme_preset', 'custom')),

                        ColorPicker::make('theme_surface_color')
                            ->label('Fondo de Superficies (--cinema-surface)')
                            ->helperText('Fondo de tarjetas de películas, modales y contenedores de opciones.')
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('theme_preset', 'custom')),

                        ColorPicker::make('theme_text_color')
                            ->label('Texto Principal (--cinema-text)')
                            ->helperText('Color de títulos, sinopsis y texto de lectura principal.')
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('theme_preset', 'custom')),

                        ColorPicker::make('theme_muted_color')
                            ->label('Texto Secundario / Atenuado (--cinema-muted)')
                            ->helperText('Subtítulos, metadatos secundarios, año, duración y etiquetas suaves.')
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('theme_preset', 'custom')),
                    ]),

                Section::make('Botones de la Web')
                    ->description('Personaliza los botones principales (Ver descargas, Descargar, Explorar) y secundarios (Ver tráiler, Guardar, Compartir).')
                    ->icon('heroicon-o-cursor-arrow-rays')
                    ->columns(2)
                    ->schema([
                        ColorPicker::make('theme_btn_primary_bg')
                            ->label('Fondo Botón Principal (--cinema-btn-primary-bg)')
                            ->helperText('Color de fondo para "Ver descargas", "Abrir magnet" y CTA principal del Hero.')
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('theme_preset', 'custom')),

                        ColorPicker::make('theme_btn_primary_text')
                            ->label('Texto Botón Principal (--cinema-btn-primary-text)')
                            ->helperText('Color del texto e icono dentro del botón principal (asegura buen contraste).')
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('theme_preset', 'custom')),

                        ColorPicker::make('theme_btn_secondary_bg')
                            ->label('Fondo Botón Secundario (--cinema-btn-secondary-bg)')
                            ->helperText('Fondo para "Ver tráiler", "Guardar", "Compartir" y "Ver enlaces".')
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('theme_preset', 'custom')),

                        ColorPicker::make('theme_btn_secondary_text')
                            ->label('Texto Botón Secundario (--cinema-btn-secondary-text)')
                            ->helperText('Color de texto e icono para los botones secundarios.')
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('theme_preset', 'custom')),
                    ]),

                Section::make('Barra de Idiomas, Calidades y Telegram')
                    ->description('Configura la píldora informativa de calidad, tamaño e idiomas (LAT / CAS / ENG) y el botón de Telegram en las fichas.')
                    ->icon('heroicon-o-language')
                    ->columns(3)
                    ->schema([
                        ColorPicker::make('theme_meta_bg')
                            ->label('Fondo Barra de Idiomas (--cinema-meta-bg)')
                            ->helperText('Fondo de la barra "Disponible en 2160p 4K | 80 GB | LAT CAS ENG".')
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('theme_preset', 'custom')),

                        ColorPicker::make('theme_meta_text')
                            ->label('Texto Barra de Idiomas (--cinema-meta-text)')
                            ->helperText('Color del texto y etiquetas de idiomas en la barra.')
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('theme_preset', 'custom')),

                        ColorPicker::make('theme_telegram_color')
                            ->label('Color Botón Telegram (--cinema-telegram-color)')
                            ->helperText('Color de acento para la píldora "Unirse a Telegram" y el botón flotante.')
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('theme_preset', 'custom')),
                    ]),

                Section::make('Panel de Administración (Filament)')
                    ->description('Define el color primario para botones, pestañas activas e indicadores dentro de este panel.')
                    ->icon('heroicon-o-cog-6-tooth')
                    ->columns(2)
                    ->schema([
                        ColorPicker::make('admin_primary_color')
                            ->label('Color Primario del Admin')
                            ->helperText('Acentos, botones primarios y selector activo del panel de control.')
                            ->required()
                            ->live(),
                    ]),

                Section::make('Previsualización en Tiempo Real')
                    ->description('Muestra interactiva de cómo conviven los colores elegidos.')
                    ->icon('heroicon-o-eye')
                    ->schema([
                        Placeholder::make('live_preview')
                            ->hiddenLabel()
                            ->content(fn (Get $get): HtmlString => $this->renderLivePreview($get))
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    protected function renderLivePreview(Get $get): HtmlString
    {
        $accent = e($get('theme_accent_color') ?: ($get('data.theme_accent_color') ?: ($this->data['theme_accent_color'] ?? '#dedaff')));
        $primary = e($get('theme_primary_color') ?: ($get('data.theme_primary_color') ?: ($this->data['theme_primary_color'] ?? '#6366f1')));
        $bg = e($get('theme_bg_color') ?: ($get('data.theme_bg_color') ?: ($this->data['theme_bg_color'] ?? '#080b11')));
        $surface = e($get('theme_surface_color') ?: ($get('data.theme_surface_color') ?: ($this->data['theme_surface_color'] ?? '#111620')));
        $text = e($get('theme_text_color') ?: ($get('data.theme_text_color') ?: ($this->data['theme_text_color'] ?? '#f3f4f8')));
        $muted = e($get('theme_muted_color') ?: ($get('data.theme_muted_color') ?: ($this->data['theme_muted_color'] ?? '#a3aebf')));
        $btnPrimaryBg = e($get('theme_btn_primary_bg') ?: ($get('data.theme_btn_primary_bg') ?: ($this->data['theme_btn_primary_bg'] ?? '#ede8ff')));
        $btnPrimaryText = e($get('theme_btn_primary_text') ?: ($get('data.theme_btn_primary_text') ?: ($this->data['theme_btn_primary_text'] ?? '#14102c')));
        $btnSecondaryBg = e($get('theme_btn_secondary_bg') ?: ($get('data.theme_btn_secondary_bg') ?: ($this->data['theme_btn_secondary_bg'] ?? '#1e2433')));
        $btnSecondaryText = e($get('theme_btn_secondary_text') ?: ($get('data.theme_btn_secondary_text') ?: ($this->data['theme_btn_secondary_text'] ?? '#f1f2f8')));
        $metaBg = e($get('theme_meta_bg') ?: ($get('data.theme_meta_bg') ?: ($this->data['theme_meta_bg'] ?? '#101726')));
        $metaText = e($get('theme_meta_text') ?: ($get('data.theme_meta_text') ?: ($this->data['theme_meta_text'] ?? '#e9edf7')));
        $telegram = e($get('theme_telegram_color') ?: ($get('data.theme_telegram_color') ?: ($this->data['theme_telegram_color'] ?? '#38bdf8')));
        $admin = e($get('admin_primary_color') ?: ($get('data.admin_primary_color') ?: ($this->data['admin_primary_color'] ?? '#6366f1')));

        return new HtmlString(<<<HTML
            <div style="background: {$bg}; border: 1px solid rgba(255,255,255,0.12); border-radius: 16px; padding: 24px; color: {$text}; font-family: inherit; display: flex; flex-direction: column; gap: 20px; box-shadow: 0 12px 36px rgba(0,0,0,0.4); position: relative; overflow: hidden;">
                <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid rgba(255,255,255,0.08); padding-bottom: 14px; flex-wrap: wrap; gap: 10px;">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <span style="font-weight: 800; font-size: 18px; color: {$text}; letter-spacing: -0.02em;">Películas<span style="color: {$accent};">Torrent</span></span>
                        <span style="background: rgba(255,255,255,0.08); color: {$accent}; border: 1px solid {$accent}33; padding: 2px 8px; border-radius: 9999px; font-size: 10px; font-weight: 700; text-transform: uppercase;">Muestra en vivo</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 12px; font-size: 11px; color: {$muted}; flex-wrap: wrap;">
                        <span style="display: inline-flex; align-items: center; gap: 5px;">
                            <span style="width: 10px; height: 10px; border-radius: 50%; background: {$accent}; display: inline-block; box-shadow: 0 0 8px {$accent};"></span>
                            Acento
                        </span>
                        <span style="display: inline-flex; align-items: center; gap: 5px;">
                            <span style="width: 10px; height: 10px; border-radius: 50%; background: {$primary}; display: inline-block;"></span>
                            Primario
                        </span>
                        <span style="display: inline-flex; align-items: center; gap: 5px;">
                            <span style="width: 10px; height: 10px; border-radius: 50%; background: {$btnPrimaryBg}; display: inline-block; border: 1px solid rgba(255,255,255,0.2);"></span>
                            Botón
                        </span>
                        <span style="display: inline-flex; align-items: center; gap: 5px;">
                            <span style="width: 10px; height: 10px; border-radius: 50%; background: {$telegram}; display: inline-block;"></span>
                            Telegram
                        </span>
                        <span style="display: inline-flex; align-items: center; gap: 5px;">
                            <span style="width: 10px; height: 10px; border-radius: 50%; background: {$admin}; display: inline-block;"></span>
                            Admin
                        </span>
                    </div>
                </div>

                <!-- Barra de Idiomas y Telegram simulada -->
                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 10px;">
                    <div style="display: inline-flex; flex-wrap: wrap; align-items: center; gap: 10px; padding: 9px 14px; border-radius: 10px; border: 1px solid {$metaText}24; background: {$metaBg}; color: {$metaText}; font-size: 12px;">
                        <span style="color: {$accent}; font-weight: 700;">🔊 Disponible en <strong style="color: {$metaText};">2160p 4K</strong></span>
                        <span style="opacity: 0.35;">|</span>
                        <span style="font-variant-numeric: tabular-nums;">80.0 GB</span>
                        <span style="opacity: 0.35;">|</span>
                        <span style="font-weight: 700; letter-spacing: 0.04em;">🇲🇽 LAT &nbsp; 🇪🇸 CAS &nbsp; 🇺🇸 ENG</span>
                    </div>
                    <div style="display: inline-flex; align-items: center; gap: 7px; padding: 9px 14px; border-radius: 10px; border: 1px solid {$telegram}66; background: {$telegram}24; color: {$metaText}; font-size: 12px; font-weight: 650;">
                        <span style="color: {$telegram};">✈</span>
                        <span>Unirse a Telegram</span>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px;">
                    <!-- Card de Película simulada -->
                    <div style="background: {$surface}; border: 1px solid rgba(255,255,255,0.08); border-radius: 12px; padding: 18px; display: flex; flex-direction: column; gap: 10px;">
                        <span style="font-size: 11px; text-transform: uppercase; font-weight: 700; color: {$accent}; letter-spacing: 0.05em;">★ 8.8 IMDb · 2026</span>
                        <strong style="font-size: 16px; color: {$text};">Interstellar: Edición Especial</strong>
                        <p style="font-size: 12.5px; color: {$muted}; line-height: 1.5; margin: 0;">Un equipo de astronautas viaja a través de un agujero de gusano en busca de un nuevo hogar.</p>
                        <div style="display: flex; align-items: center; gap: 8px; margin-top: 6px;">
                            <span style="background: {$accent}18; color: {$accent}; border: 1px solid {$accent}40; padding: 4px 10px; border-radius: 6px; font-size: 11px; font-weight: 650;">2160p 4K</span>
                            <span style="background: rgba(16,185,129,0.15); color: #34d399; border: 1px solid rgba(16,185,129,0.3); padding: 4px 10px; border-radius: 6px; font-size: 11px; font-weight: 650;">✓ Verificado</span>
                        </div>
                    </div>

                    <!-- Botones y Controles simulados -->
                    <div style="background: {$surface}; border: 1px solid rgba(255,255,255,0.08); border-radius: 12px; padding: 18px; display: flex; flex-direction: column; gap: 14px; justify-content: center;">
                        <div style="display: flex; flex-direction: column; gap: 8px;">
                            <span style="font-size: 11px; color: {$muted}; font-weight: 600;">Botones de Ficha y Descarga:</span>
                            <div style="display: flex; flex-wrap: wrap; gap: 8px; align-items: center;">
                                <div style="background: {$btnPrimaryBg}; color: {$btnPrimaryText}; padding: 10px 18px; border-radius: 10px; font-size: 12.5px; font-weight: 700; display: inline-flex; align-items: center; gap: 7px; box-shadow: 0 4px 14px {$btnPrimaryBg}38;">
                                    <span>⬇ Ver descargas</span>
                                </div>
                                <div style="background: {$btnSecondaryBg}; color: {$btnSecondaryText}; border: 1px solid {$btnSecondaryText}24; padding: 10px 16px; border-radius: 10px; font-size: 12.5px; font-weight: 650; display: inline-flex; align-items: center; gap: 7px;">
                                    <span>▶ Ver tráiler</span>
                                </div>
                                <div style="background: {$btnSecondaryBg}; color: {$btnSecondaryText}; border: 1px solid {$btnSecondaryText}24; padding: 10px 14px; border-radius: 10px; font-size: 12.5px; font-weight: 650; display: inline-flex; align-items: center; gap: 6px;">
                                    <span>🔖 Guardar</span>
                                </div>
                            </div>
                        </div>
                        <div style="display: flex; flex-direction: column; gap: 6px;">
                            <span style="font-size: 11px; color: {$muted}; font-weight: 600;">Botón Hero y Acento Primario:</span>
                            <div style="display: flex; flex-wrap: wrap; gap: 8px; align-items: center;">
                                <div style="background: linear-gradient(135deg, {$btnPrimaryBg} 0%, {$accent} 100%); color: {$btnPrimaryText}; padding: 9px 18px; border-radius: 9999px; font-size: 12.5px; font-weight: 700; display: inline-flex; align-items: center; gap: 8px;">
                                    <span>▶ Explorar película →</span>
                                </div>
                                <div style="background: {$primary}; color: #ffffff; padding: 9px 14px; border-radius: 8px; font-size: 12px; font-weight: 600; display: inline-flex; align-items: center; gap: 6px;">
                                    <span>Catálogo</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        HTML);
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);
        $data = $this->form->getState();

        $settings = app(SettingsService::class);
        $site = $settings->site();

        $themeKeys = [
            'theme_preset',
            'theme_accent_color',
            'theme_primary_color',
            'theme_bg_color',
            'theme_surface_color',
            'theme_text_color',
            'theme_muted_color',
            'theme_btn_primary_bg',
            'theme_btn_primary_text',
            'theme_btn_secondary_bg',
            'theme_btn_secondary_text',
            'theme_meta_bg',
            'theme_meta_text',
            'theme_telegram_color',
            'admin_primary_color',
        ];

        foreach ($themeKeys as $key) {
            if (array_key_exists($key, $data)) {
                $site[$key] = $data[$key];
            }
        }

        try {
            $settings->set('site', json_encode($site, JSON_THROW_ON_ERROR));
        } catch (\Throwable $exception) {
            report($exception);
            Notification::make()
                ->title('No se pudo guardar la configuración de apariencia')
                ->body('Ocurrió un error al persistir los cambios.')
                ->danger()
                ->send();

            return;
        }

        $this->rememberData();

        Notification::make()
            ->title('Apariencia y colores actualizados')
            ->body('Los nuevos colores ya están activos en toda la plataforma.')
            ->success()
            ->send();
    }
}
