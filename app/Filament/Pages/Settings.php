<?php

namespace App\Filament\Pages;

use App\Models\Movie;
use App\Models\Quality;
use App\Models\Series;
use App\Services\BrandIconCatalog;
use App\Services\DeepSeekService;
use App\Services\HomeLayoutService;
use App\Services\HotTitleService;
use App\Services\SettingsService;
use App\Services\TmdbService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Forms\Components\ViewField;
use Filament\Notifications\Notification;
use Filament\Pages\Concerns\HasUnsavedDataChangesAlert;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use UnitEnum;

class Settings extends Page
{
    use HasUnsavedDataChangesAlert;

    protected string $view = 'filament.pages.settings';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationLabel = 'Configuración';

    protected static string|UnitEnum|null $navigationGroup = 'Sistema';

    protected static ?int $navigationSort = 90;

    protected static ?string $title = 'Configuración';

    protected function hasUnsavedDataChangesAlert(): bool
    {
        return true;
    }

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public string $brandIconStyle = 'outline';

    public string $brandIconQuery = '';

    public int $brandIconLimit = 60;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->is_admin;
    }

    public function getSubheading(): string
    {
        return 'Tu identidad, tu catálogo y la forma de descubrirlo. Todos los cambios se aplican al guardar.';
    }

    /** @return array<string, string> */
    protected function messages(): array
    {
        return [
            'required' => 'Completa este campo.',
            'integer' => 'Introduce un número entero.',
            'numeric' => 'Introduce un número válido.',
            'min' => 'No se alcanzó el mínimo permitido (:min).',
            'max' => 'Se superó el límite permitido (:max).',
            'min.numeric' => 'El valor mínimo es :min.',
            'max.numeric' => 'El valor máximo es :max.',
            'max.string' => 'Usa como máximo :max caracteres.',
            'max.file' => 'El archivo no puede superar :max KB.',
            'in' => 'Elige una opción válida.',
            'image' => 'Selecciona una imagen válida.',
            'mimes' => 'Formato de imagen no permitido.',
            'mimetypes' => 'Formato de imagen no permitido.',
            'regex' => 'Selecciona una película o serie válida.',
        ];
    }

    public function mount(SettingsService $settings): void
    {
        abort_unless(static::canAccess(), 403);
        $requestedTab = request()->query('tab');
        if (is_string($requestedTab) && str_contains($requestedTab, '::')) {
            $tab = Str::before($requestedTab, '::');
            if (in_array($tab, ['identidad', 'seo', 'inicio', 'bienvenida', 'slider', 'peliculas', 'series', 'integraciones', 'descargas', 'mantenimiento'], true)) {
                $this->redirectRoute('filament.admin.pages.settings', ['tab' => $tab]);

                return;
            }
        }
        $this->form->fill([
            ...$settings->site(),
            'tmdb_api_key' => $settings->get('tmdb_api_key', ''),
            'deepseek_api_key' => $settings->get('deepseek_api_key', ''),
        ]);
        $this->rememberData();
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([$this->getFormContentComponent()]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Configuración del sitio')->persistTabInQueryString('tab')->extraAttributes(['class' => 'site-settings-tabs'])->tabs([
                Tab::make('Identidad')->key('identidad', isInheritable: false)->icon('heroicon-o-finger-print')->schema([
                    Section::make('Una identidad, en todo el sitio')->description('La web pública y el panel comparten el nombre, los logos y el favicon.')->columns(2)->schema([
                        TextInput::make('name')->validationMessages($this->messages())->label('Nombre del sitio')->required()->maxLength(100)->live(onBlur: true),
                        TextInput::make('brand_text')->validationMessages($this->messages())->label('Marca de texto')->required()->maxLength(40)->live(onBlur: true)->helperText('Se usa en los modos de texto e icono + texto.'),
                        ToggleButtons::make('brand_mode')->validationMessages($this->messages())->label('Estilo de marca')->options(BrandIconCatalog::MODES)->icons(['image' => 'heroicon-o-photo', 'icon_text' => 'heroicon-o-sparkles', 'text' => 'heroicon-o-chat-bubble-bottom-center-text'])->grouped()->inline()->required()->rules([Rule::in(array_keys(BrandIconCatalog::MODES))])->live()->columnSpanFull(),
                        $this->brandIconPicker(),
                        TextInput::make('tagline')->validationMessages($this->messages())->label('Descripción breve')->maxLength(200)->columnSpanFull(),
                        TextInput::make('footer')->validationMessages($this->messages())->label('Texto del pie de página')->maxLength(250)->columnSpanFull(),
                        TextInput::make('logo_alt')->validationMessages($this->messages())->label('Texto alternativo del logo')->required()->maxLength(100),
                        $this->image('favicon', 'Favicon', true),
                        $this->image('pwa_icon', 'Icono de App (PWA)', true)->helperText('Opcional (PNG cuadrado 512×512). Si está vacío, usa automáticamente el Favicon de la web.'),
                        $this->image('logo_light', 'Logo para fondo claro')->visible(fn (Get $get): bool => $get('brand_mode') === 'image')->dehydratedWhenHidden(),
                        $this->image('logo_dark', 'Logo para fondo oscuro')->visible(fn (Get $get): bool => $get('brand_mode') === 'image')->dehydratedWhenHidden(),
                        $this->number('logo_height', 'Alto del logo (px)', 24, 96, 36)->live()->helperText('Ajusta la altura del logo en la barra superior (24 a 96 px).')->visible(fn (Get $get): bool => $get('brand_mode') === 'image')->dehydratedWhenHidden(),
                        $this->number('logo_max_width', 'Ancho máximo del logo (px)', 120, 420, 260)->live()->helperText('Ancho máximo permitido en escritorio (120 a 420 px).')->visible(fn (Get $get): bool => $get('brand_mode') === 'image')->dehydratedWhenHidden(),
                        $this->number('logo_radius', 'Bordes redondeados del logo (px)', 0, 24, 0)->live()->helperText('Útil si usas un icono cuadrado como logo (0 a 24 px).')->visible(fn (Get $get): bool => $get('brand_mode') === 'image')->dehydratedWhenHidden(),
                        Placeholder::make('brand_preview')->label('Vista previa')->content(fn (Get $get): HtmlString => $this->brandPreview($get))->columnSpanFull(),
                    ]),
                ]),
                Tab::make('SEO')->key('seo', isInheritable: false)->icon('heroicon-o-magnifying-glass')->schema([
                    Section::make('Cómo aparece tu sitio')->description('Títulos, descripciones e imágenes para buscadores y redes sociales.')->columns(2)->schema([
                        ...$this->pageSeo('home', 'Inicio'), ...$this->pageSeo('movies', 'Catálogo de películas'), ...$this->pageSeo('series', 'Catálogo de series'),
                        $this->template('movie_template', 'Plantilla de películas'), $this->template('series_template', 'Plantilla de series'),
                        $this->image('social_image', 'Imagen social predeterminada')->columnSpanFull(),
                        Toggle::make('indexable')->label('Permitir indexación en producción')->helperText('En local y pruebas siempre se envía noindex. Robots y sitemap respetan este ajuste.')->columnSpanFull(),
                        Placeholder::make('seo_preview')->label('Vista previa orientativa')->content(fn (Get $get): HtmlString => new HtmlString('<div class="settings-seo-preview"><small>'.e(url('/')).'</small><strong>'.e($get('home_title')).'</strong><p>'.e($get('home_description')).'</p></div>'))->columnSpanFull(),
                        Placeholder::make('social_preview')->label('Tarjeta social orientativa')->content(fn (Get $get): HtmlString => new HtmlString('<div class="settings-social-preview">'.($this->previewUrl($get('social_image')) ? '<img alt="" src="'.e($this->previewUrl($get('social_image'))).'">' : '').'<div><small>'.e($get('name')).'</small><strong>'.e($get('home_title')).'</strong><p>'.e($get('home_description')).'</p></div></div>'))->columnSpanFull(),
                        Placeholder::make('seo_endpoints')->label('Archivos automáticos')->content(fn (): HtmlString => new HtmlString('<a href="'.e(route('seo.sitemap')).'" target="_blank" rel="noopener">Ver sitemap ↗</a> · <a href="'.e(route('seo.robots')).'" target="_blank" rel="noopener">Ver robots ↗</a> · <a href="'.e(route('seo.manifest')).'" target="_blank" rel="noopener">Ver manifest PWA ↗</a>'))->columnSpanFull(),
                        Placeholder::make('seo_diagnostics')->label('Diagnóstico rápido de SEO')->content(fn (Get $get): HtmlString => $this->seoDiagnostics($get))->columnSpanFull(),
                    ]),
                ]),
                Tab::make('Inicio')->key('inicio', isInheritable: false)->icon('heroicon-o-home')->schema([
                    Section::make('Recomendaciones personales')->description('Los visitantes verán una selección editorial y popular. Los usuarios identificados recibirán títulos afines a su lista y a las fichas visitadas durante 30 días.')->columns(2)->schema([
                        Toggle::make('recommendations_enabled')->label('Mostrar recomendaciones en el inicio')->default(true),
                        $this->number('recommendations_count', 'Títulos visibles', 4, 24, 12),
                        $this->mediaRepeater('recommendation_items', 48)->label('Respaldo editorial')->helperText('Se muestra primero a visitantes y a cuentas sin señales suficientes. El orden de esta lista se conserva.')->columnSpanFull(),
                    ]),
                    Section::make('Secciones de la portada')->contained(false)->description('Reordena las secciones y abre una para editarla. Los cambios se aplican al guardar.')->schema([
                        Repeater::make('home_sections')->validationMessages($this->messages())->label('Secciones del inicio')->hiddenLabel()->extraAttributes(['class' => 'settings-home-editor'])->addActionLabel('Añadir sección')->addAction(fn (Action $action): Action => $action->color('gray'))->deleteAction(fn (Action $action): Action => $action->color('gray')->tooltip('Eliminar sección'))->reorderableWithButtons()->collapsible()->collapsed()->itemLabel(fn (array $state): HtmlString => $this->homeSectionLabel($state))->maxItems(20)->columns(1)->schema([
                            Group::make([
                                TextInput::make('title')->validationMessages($this->messages())->label('Título de la sección')->required()->maxLength(100)->live(onBlur: true)->columnSpan(['md' => 2]),
                                Toggle::make('enabled')->label('Visible en la portada')->default(true)->live()->inline(false),
                            ])->columns(['md' => 3]),
                            Group::make([
                                Select::make('type')->validationMessages($this->messages())->label('Qué mostrar')->options(['latest_movies' => 'Últimas películas', 'latest_series' => 'Últimas series', 'latest_documentales' => 'Últimos documentales', 'upcoming_releases' => 'Próximos estrenos (TMDb automático)', 'quality_movies' => 'Películas por calidad', 'manual_movies' => 'Películas elegidas', 'manual_series' => 'Series elegidas', 'discovery' => 'Selector “¿No sabes qué ver?”'])->required()->default('latest_movies')->live(),
                                $this->number('count', 'Cantidad de títulos', 1, 48, 7)->live(onBlur: true)->visible(fn (Get $get): bool => $get('type') !== 'discovery')->dehydratedWhenHidden(),
                                Select::make('sort')->validationMessages($this->messages())->label('Orden automático')->options(HomeLayoutService::SORTS)->required()->default('date')->visible(fn (Get $get): bool => ! in_array($get('type'), ['discovery', 'upcoming_releases'], true) && ! str_starts_with($get('type') ?? '', 'manual_'))->dehydratedWhenHidden(),
                                Select::make('quality')->validationMessages($this->messages())->label('Calidad')->options(fn (): array => Quality::where('is_active', true)->orderBy('sort_order')->pluck('name', 'name')->all() + collect(config('site.home_sections'))->pluck('quality')->filter()->mapWithKeys(fn (string $quality): array => [$quality => $quality])->all())->visible(fn (Get $get): bool => $get('type') === 'quality_movies')->required(),
                            ])->columns(['md' => 2]),
                            Fieldset::make('Columnas por dispositivo')->visible(fn (Get $get): bool => $get('type') !== 'discovery')->schema([
                                $this->number('desktop', 'Escritorio', 3, 8, 7),
                                $this->number('tablet', 'Tablet', 2, 4, 4),
                                $this->number('mobile', 'Móvil', 1, 3, 2),
                            ])->columns(['default' => 3, 'lg' => 3]),
                            $this->mediaRepeater('items', 48)->helperText('El orden de esta lista será el orden en la portada.')->visible(fn (Get $get): bool => str_starts_with($get('type') ?? '', 'manual_'))->columnSpanFull(),
                        ]),
                    ]),
                ]),
                Tab::make('Bienvenida')->key('bienvenida', isInheritable: false)->icon('heroicon-o-sparkles')->schema([
                    Section::make('Pantalla de bienvenida (Portal)')->description('Muestra una portada limpia de entrada antes del catálogo completo. Puedes activarla o quitarla cuando quieras.')->columns(2)->schema([
                        Toggle::make('welcome_enabled')->label('Activar pantalla de bienvenida en la raíz (/)')->helperText('Si está activa, la ruta / muestra este portal y el catálogo principal pasa a /descubrir.')->live()->columnSpanFull(),
                        TextInput::make('welcome_search_placeholder')->validationMessages($this->messages())->label('Texto del buscador')->required()->maxLength(120),
                        TextInput::make('welcome_cta_label')->validationMessages($this->messages())->label('Texto del botón principal')->required()->maxLength(50),
                        Toggle::make('welcome_show_search')->label('Mostrar buscador central')->default(true),
                        Toggle::make('welcome_show_filters')->label('Mostrar accesos rápidos (idiomas y calidades)')->default(true),
                        Toggle::make('welcome_show_latest')->label('Mostrar carrusel de últimas incorporaciones')->default(true)->live(),
                        $this->number('welcome_latest_count', 'Títulos en el carrusel', 6, 24, 12)->visible(fn (Get $get): bool => (bool) $get('welcome_show_latest'))->dehydratedWhenHidden(),
                        TextInput::make('welcome_latest_title')->validationMessages($this->messages())->label('Título del carrusel')->required()->maxLength(80)->visible(fn (Get $get): bool => (bool) $get('welcome_show_latest'))->dehydratedWhenHidden()->columnSpanFull(),
                        Placeholder::make('welcome_preview_link')->label('Vista previa')->content(fn (): HtmlString => new HtmlString('<a href="'.e(route('welcome.preview')).'" target="_blank" rel="noopener">Abrir pantalla de bienvenida en nueva pestaña ↗</a>'))->columnSpanFull(),
                    ]),
                ]),
                Tab::make('Slider')->key('slider', isInheritable: false)->icon('heroicon-o-photo')->schema([
                    Section::make('Historias en primer plano')->description('Dos títulos en escritorio, uno en móvil. El visitante siempre puede pausar y navegar.')->columns(2)->schema([
                        Toggle::make('slider_enabled')->label('Mostrar slider'),
                        Toggle::make('slider_autoplay')->label('Avance automático'),
                        Select::make('slider_mode')->validationMessages($this->messages())->label('Selección')->options(['automatic' => 'Automática: destacados y recientes', 'manual' => 'Manual: películas y series'])->required()->live(),
                        $this->number('slider_count', 'Máximo de títulos', 1, 12, 6),
                        $this->number('slider_interval', 'Segundos entre cambios', 5, 15, 8),
                        $this->mediaRepeater('slider_items', 12)->visible(fn (Get $get): bool => $get('slider_mode') === 'manual')->columnSpanFull(),
                    ]),
                ]),
                $this->catalogTab('movies', 'Películas', 'heroicon-o-film'),
                $this->catalogTab('series', 'Series', 'heroicon-o-tv'),
                Tab::make('Integraciones')->key('integraciones', isInheritable: false)->icon('heroicon-o-puzzle-piece')->schema([
                    Section::make('Estado de la conexión')->schema([Placeholder::make('tmdb_status')->label('TMDB')->content(fn (): string => $this->tmdbStatus())]),
                    Section::make('TheMovieDB (TMDB)')->description('La clave se guarda cifrada y tiene prioridad sobre TMDB_API_KEY del archivo .env.')->schema([
                        TextInput::make('tmdb_api_key')->validationMessages($this->messages())->label('API key de TMDB')->password()->revealable()->maxLength(255)->autocomplete(false),
                        Actions::make([Action::make('test')->label('Probar conexión')->icon('heroicon-o-signal')->color('gray')->action(fn () => $this->testConnection())]),
                    ]),
                    Section::make('Inteligencia Artificial (DeepSeek)')
                        ->description('Genera sinopsis originales, contenido editorial enriquecido con enlaces internos y metadatos SEO al crear o importar películas y series.')
                        ->columns(2)
                        ->schema([
                            Toggle::make('deepseek_enabled')
                                ->label('Generación automática con DeepSeek al crear / importar')
                                ->helperText('Si está activo, cada película o serie nueva se enriquecerá en segundo plano.')
                                ->default(false),
                            Toggle::make('deepseek_auto_seo')
                                ->label('Generar también Título y Descripción SEO')
                                ->helperText('Rellena automáticamente seo_title y seo_description.')
                                ->default(true),
                            TextInput::make('deepseek_api_key')
                                ->validationMessages($this->messages())
                                ->label('API key de DeepSeek')
                                ->password()
                                ->revealable()
                                ->maxLength(255)
                                ->autocomplete(false)
                                ->helperText('Se guarda cifrada en la base de datos.'),
                            Select::make('deepseek_model')
                                ->label('Modelo de DeepSeek')
                                ->options([
                                    'deepseek-flash' => 'DeepSeek Flash (rápido y económico)',
                                    'deepseek-v4-pro' => 'DeepSeek V4 Pro (máxima calidad)',
                                ])
                                ->default('deepseek-flash')
                                ->native(false),
                            Actions::make([
                                Action::make('test_deepseek')
                                    ->label('Probar conexión DeepSeek')
                                    ->icon('heroicon-o-sparkles')
                                    ->color('gray')
                                    ->action(fn () => $this->testDeepSeekConnection()),
                            ])->columnSpanFull(),
                        ]),
                    Section::make('Código personalizado en el encabezado (<head>)')
                        ->description('Inserta etiquetas <meta>, Google Analytics, Google Tag Manager, AdSense o scripts de verificación en la cabecera de la web pública.')
                        ->schema([
                            Textarea::make('custom_head_code')
                                ->label('Código HTML / Scripts para <head>')
                                ->rows(8)
                                ->maxLength(20000)
                                ->placeholder("<!-- Ejemplo: Google Analytics / Tag Manager / Meta de verificación -->\n<script async src=\"https://www.googletagmanager.com/gtag/js?id=G-XXXXXXXXXX\"></script>")
                                ->helperText('Se inyecta justo antes de </head> en todas las páginas públicas (nunca dentro del panel de administración).')
                                ->validationMessages($this->messages()),
                        ]),
                ]),
                Tab::make('Descargas')->key('descargas', isInheritable: false)->icon('heroicon-o-arrow-down-tray')->schema([
                    Section::make('Una página para cada descarga')->description('Películas, temporadas y capítulos abren una página interna con sus enlaces. Los enlaces se administran desde la ficha de cada título.')->columns(2)->schema([
                        TextInput::make('downloads_title')->label('Título de la página')->required()->maxLength(100)->validationMessages($this->messages())->columnSpanFull(),
                        Textarea::make('downloads_instructions')->label('Instrucciones para el visitante')->maxLength(1000)->rows(3)->validationMessages($this->messages())->columnSpanFull()->helperText('Texto opcional. No admite HTML.'),
                    ]),
                    Section::make('Información de los enlaces')->description('Estos ajustes se aplican a las descargas de películas y series. Los datos vacíos no se muestran.')->columns(2)->schema([
                        Toggle::make('downloads_show_size')->label('Tamaño del archivo'),
                        Toggle::make('downloads_show_codec')->label('Codec de vídeo'),
                        Toggle::make('downloads_show_languages')->label('Idiomas de audio'),
                        Toggle::make('downloads_show_subtitles')->label('Subtítulos'),
                        Toggle::make('downloads_show_seeders')->label('Seeders disponibles'),
                        Toggle::make('downloads_show_verified')->label('Estado de verificación'),
                        Toggle::make('downloads_allow_reports')->label('Permitir reportar enlaces')->helperText('Los reportes llegan a Moderación → Reports.'),
                    ]),
                ]),
                Tab::make('Mantenimiento')->key('mantenimiento', isInheritable: false)->icon('heroicon-o-wrench-screwdriver')->schema([
                    Section::make('Modo mantenimiento')
                        ->description('Activa una pantalla moderna de mantenimiento en la web pública y en el launcher. Los administradores siguen accediendo con normalidad.')
                        ->columns(2)
                        ->schema([
                            Toggle::make('maintenance_enabled')
                                ->label('Activar modo mantenimiento')
                                ->helperText('Bloquea temporalmente el catálogo público con estado HTTP 503.')
                                ->columnSpanFull(),
                            TextInput::make('maintenance_title')
                                ->label('Título principal')
                                ->required()
                                ->maxLength(120)
                                ->validationMessages($this->messages()),
                            TextInput::make('maintenance_eta')
                                ->label('Tiempo estimado (opcional)')
                                ->placeholder('Ej. Volvemos en ~15 minutos')
                                ->maxLength(100)
                                ->validationMessages($this->messages()),
                            Textarea::make('maintenance_message')
                                ->label('Mensaje para los visitantes')
                                ->rows(3)
                                ->maxLength(600)
                                ->validationMessages($this->messages())
                                ->columnSpanFull(),
                        ]),
                ]),
            ]),
        ])->statePath('data');
    }

    private function image(string $name, string $label, bool $favicon = false): FileUpload
    {
        return FileUpload::make($name)->validationMessages($this->messages())->label($label)->image()->acceptedFileTypes($favicon ? ['image/png'] : ['image/png', 'image/jpeg', 'image/webp'])->rules($favicon ? ['mimes:png'] : ['mimes:png,jpg,jpeg,webp'])->maxSize(5120)->disk('public')->visibility('public')->directory('site-assets')->imagePreviewHeight('100')->helperText($favicon ? 'PNG. Máximo 5 MB.' : 'PNG, JPEG o WebP. Máximo 5 MB.');
    }

    private function brandIconPicker(): ViewField
    {
        return ViewField::make('brand_icon')
            ->label('Icono de marca')
            ->view('filament.forms.components.brand-icon-picker')
            ->visible(fn (Get $get): bool => $get('brand_mode') === 'icon_text')
            ->dehydratedWhenHidden()
            ->required(fn (Get $get): bool => $get('brand_mode') === 'icon_text')
            ->rules([Rule::in(array_keys(app(BrandIconCatalog::class)->all()))])
            ->columnSpanFull();
    }

    private function number(string $name, string $label, int $min, int $max, int $default): TextInput
    {
        return TextInput::make($name)->validationMessages([...$this->messages(), 'max' => 'El valor máximo es :max.', 'min' => 'El valor mínimo es :min.'])->label($label)->numeric()->integer()->required()->minValue($min)->maxValue($max)->default($default);
    }

    /** @return array<Component> */
    private function columns(string $prefix = ''): array
    {
        return [$this->number($prefix.'desktop', 'Columnas · escritorio', 3, 8, 7), $this->number($prefix.'tablet', 'Columnas · tablet', 2, 4, 4), $this->number($prefix.'mobile', 'Columnas · móvil', 1, 3, 2)];
    }

    private function catalogTab(string $prefix, string $label, string $icon): Tab
    {
        return Tab::make($label)->key(Str::slug($label), isInheritable: false)->icon($icon)->schema([Section::make('Presentación del catálogo')->description('El orden inicial se usa hasta que el visitante elija otro. Los filtros y la paginación se conservan.')->columns(2)->schema([
            $this->number($prefix.'_per_page', 'Títulos por página', 12, 60, 28),
            Select::make($prefix.'_sort')->validationMessages($this->messages())->label('Orden inicial')->options(HomeLayoutService::SORTS)->required(),
            ...$this->columns($prefix.'_'),
            $this->number($prefix.'_related', 'Recomendaciones por ficha', 1, 48, 12),
        ])]);
    }

    /** @param array<string, mixed> $state */
    private function homeSectionLabel(array $state): HtmlString
    {
        $type = match ($state['type'] ?? '') {
            'latest_series' => 'Últimas series',
            'latest_documentales' => 'Últimos documentales',
            'upcoming_releases' => 'Próximos estrenos',
            'manual_series' => 'Series elegidas',
            'manual_movies' => 'Películas elegidas',
            'discovery' => 'Selector de títulos',
            'quality_movies' => $state['quality'] ?? 'Por calidad',
            default => 'Últimas películas',
        };
        $status = ($state['enabled'] ?? true) ? 'Visible' : 'Oculta';

        return new HtmlString('<span class="settings-home-summary"><span>'.e($state['title'] ?? 'Nueva sección').'</span> <small>'.e($type).' · '.(int) ($state['count'] ?? 7).' títulos · '.$status.'</small></span>');
    }

    /** @return array<Component> */
    private function pageSeo(string $prefix, string $label): array
    {
        return [TextInput::make($prefix.'_title')->validationMessages($this->messages())->label($label.' · título SEO')->required()->maxLength(160)->live(onBlur: true), Textarea::make($prefix.'_description')->validationMessages($this->messages())->label($label.' · descripción')->required()->maxLength(320)->rows(3)->live(onBlur: true)];
    }

    private function template(string $name, string $label): TextInput
    {
        return TextInput::make($name)->validationMessages($this->messages())->label($label)->required()->maxLength(160)->helperText('Variables: {titulo}, {anio}, {sitio}. Cada ficha puede sustituir este valor.')->rules([fn (): \Closure => function (string $attribute, mixed $value, \Closure $fail): void {
            preg_match_all('/\{[^}]*\}/', (string) $value, $matches);
            if (array_diff($matches[0], ['{titulo}', '{anio}', '{sitio}'])) {
                $fail('Solo se permiten {titulo}, {anio} y {sitio}.');
            }
        }]);
    }

    private function mediaRepeater(string $name, int $max): Repeater
    {
        return Repeater::make($name)->validationMessages($this->messages())->label('Selección y orden')->addActionLabel('Elegir título')->reorderableWithButtons()->dehydratedWhenHidden()->maxItems($max)->default([])->schema([
            Select::make('reference')->validationMessages($this->messages())->label('Película o serie')->required()->searchable()->getSearchResultsUsing(function (string $search, Get $get): array {
                $results = [];
                foreach (['movie' => Movie::class, 'series' => Series::class] as $type => $model) {
                    $sectionType = $get('../../type');
                    if (($sectionType === 'manual_movies' && $type !== 'movie') || ($sectionType === 'manual_series' && $type !== 'series')) {
                        continue;
                    }
                    foreach ($model::published()->where('title', 'like', '%'.$search.'%')->orderBy('title')->limit(15)->get(['id', 'title']) as $item) {
                        $results[$type.':'.$item->id] = ($type === 'movie' ? 'Película · ' : 'Serie · ').$item->title;
                    }
                }

                return $results;
            })->getOptionLabelUsing(function (?string $value): ?string {
                if (! $value || ! preg_match('/^(movie|series):([1-9][0-9]*)$/D', $value, $parts)) {
                    return null;
                }
                $model = $parts[1] === 'movie' ? Movie::class : Series::class;

                return $model::published()->find($parts[2])?->title ?? 'Título no disponible';
            })->rules(['regex:/^(movie|series):[1-9][0-9]*$/D']),
        ]);
    }

    private function previewUrl(mixed $state): ?string
    {
        $value = is_array($state) ? reset($state) : $state;
        if ($value instanceof TemporaryUploadedFile) {
            return $value->isPreviewable() ? $value->temporaryUrl() : null;
        }

        return is_string($value) && str_starts_with($value, 'site-assets/') ? asset('storage/'.$value) : null;
    }

    private function brandPreview(Get $get): HtmlString
    {
        $light = $this->previewUrl($get('logo_light')) ?: $this->previewUrl($get('logo_dark'));
        $dark = $this->previewUrl($get('logo_dark')) ?: $light;
        $site = [
            'brand_mode' => $get('brand_mode'),
            'brand_icon' => $get('brand_icon'),
            'brand_text' => $get('brand_text'),
            'logo_dark' => null,
            'logo_light' => null,
            'logo_alt' => $get('logo_alt'),
        ];
        $render = function (?string $url) use ($get, $site): string {
            if ($get('brand_mode') === 'image' && $url) {
                $height = max(24, min(96, (int) ($get('logo_height') ?: 36)));
                $maxWidth = max(120, min(420, (int) ($get('logo_max_width') ?: 260)));
                $radius = max(0, min(24, (int) ($get('logo_radius') ?: 0)));

                return '<img src="'.e($url).'" alt="'.e($get('logo_alt')).'" style="height: '.$height.'px; max-width: '.$maxWidth.'px; width: auto; object-fit: contain; border-radius: '.$radius.'px;">';
            }

            return view('components.brand-mark', ['site' => $site])->render();
        };

        return new HtmlString('<div class="settings-brand-previews"><div class="settings-brand-preview settings-brand-preview--light">'.$render($light).'<span>Fondo claro</span></div><div class="settings-brand-preview">'.$render($dark).'<span>Fondo oscuro</span></div></div>');
    }

    private function seoDiagnostics(Get $get): HtmlString
    {
        $isProd = app()->isProduction();
        $isHttps = str_starts_with((string) config('app.url'), 'https://') || request()->isSecure();
        $indexableOpt = (bool) $get('indexable');
        $effectiveIndexable = $isProd && $indexableOpt;

        $badge = static function (bool $ok, string $okText, string $failText): string {
            $color = $ok ? '#34d399' : '#fbbf24';
            $icon = $ok ? '✓' : '⚠';

            return '<div style="display:flex;align-items:center;gap:8px;font-size:13px;"><span style="color:'.$color.';font-weight:700;">'.$icon.'</span><span>'.e($ok ? $okText : $failText).'</span></div>';
        };

        $html = '<div style="display:grid;gap:6px;padding:12px 14px;border-radius:10px;border:1px solid rgba(255,255,255,0.12);background:rgba(255,255,255,0.03);">'
            .$badge($isProd, 'Entorno: Producción (APP_ENV=production)', 'Entorno actual: '.app()->environment().' (cambia APP_ENV=production en .env para indexar)')
            .$badge($isHttps, 'HTTPS activo en APP_URL / petición', 'HTTPS no detectado en APP_URL ('.config('app.url').')')
            .$badge($effectiveIndexable, 'Indexación efectiva: ACTIVA (index, follow + sitemap completo)', 'Indexación efectiva: DESACTIVADA (se enviará noindex)')
            .'</div>';

        return new HtmlString($html);
    }

    /** @return array<string, array{label: string, style: string}> */
    public function brandIconResults(): array
    {
        return app(BrandIconCatalog::class)->matching($this->brandIconStyle, $this->brandIconQuery, $this->brandIconLimit);
    }

    public function brandIconResultCount(): int
    {
        return app(BrandIconCatalog::class)->countMatching($this->brandIconStyle, $this->brandIconQuery);
    }

    public function updatedBrandIconStyle(): void
    {
        $this->brandIconLimit = 60;
    }

    public function updatedBrandIconQuery(): void
    {
        $this->brandIconLimit = 60;
    }

    protected function getFormContentComponent(): Component
    {
        return Form::make([EmbeddedSchema::make('form')])->id('form')->extraAttributes(['novalidate' => true])->livewireSubmitHandler('save')->footer([Actions::make([
            Action::make('save')->label('Guardar cambios')->icon('heroicon-o-check')->submit('save'),
            Action::make('clearCache')->label('Limpiar caché')->icon('heroicon-o-arrow-path')->color('gray')->action('clearSiteCache'),
            Action::make('view')->label('Ver sitio')->icon('heroicon-o-arrow-up-right')->color('gray')->url(fn (): string => route('home'))->openUrlInNewTab(),
        ])->extraAttributes(['class' => 'settings-save-bar'])]);
    }

    public function clearSiteCache(): void
    {
        abort_unless(static::canAccess(), 403);
        app(HomeLayoutService::class)->flushCache();
        Cache::forget(HotTitleService::CACHE_KEY);
        Cache::forget('catalog.nav_genres');
        Cache::forget('catalog.nav_qualities');
        Cache::forget('catalog.nav_years');
        Cache::forget('catalog.languages_data');
        Cache::forget('catalog.quality_priorities');
        Cache::forget('catalog.quality_colors');
        Notification::make()->title('Caché limpiada')->body('El inicio, menú y etiquetas HOT se actualizarán al instante.')->success()->send();
    }

    protected function tmdbStatus(): string
    {
        if (app(SettingsService::class)->get('tmdb_api_key')) {
            return 'Clave guardada en la base de datos (cifrada). La búsqueda y las imágenes de TMDB están activas.';
        }

        return filled(config('services.tmdb.key')) ? 'Clave tomada del archivo .env (TMDB_API_KEY).' : 'No hay ninguna API key configurada. Solo está disponible la integración con IMDb.';
    }

    public function testConnection(): void
    {
        abort_unless(static::canAccess(), 403);
        $key = trim((string) ($this->data['tmdb_api_key'] ?? ''));
        if ($key === '') {
            Notification::make()->title('Introduce una API key')->warning()->send();

            return;
        }
        $result = app(TmdbService::class)->validateApiKey($key);
        Notification::make()->title($result['valid'] ? 'Conexión correcta' : 'Conexión fallida')->body($result['valid'] ? 'API key válida.' : $result['message'])->status($result['valid'] ? 'success' : 'danger')->send();
    }

    public function testDeepSeekConnection(): void
    {
        abort_unless(static::canAccess(), 403);
        $key = trim((string) ($this->data['deepseek_api_key'] ?? ''));
        if ($key === '') {
            Notification::make()->title('Introduce una API key de DeepSeek')->warning()->send();

            return;
        }
        $result = app(DeepSeekService::class)->validateApiKey($key);
        Notification::make()
            ->title($result['valid'] ? 'Conexión DeepSeek correcta' : 'Conexión DeepSeek fallida')
            ->body($result['valid'] ? 'API key válida y lista para generar contenido.' : $result['message'])
            ->status($result['valid'] ? 'success' : 'danger')
            ->send();
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);
        $data = $this->form->getState();
        $key = trim((string) ($data['tmdb_api_key'] ?? ''));
        $deepseekKey = trim((string) ($data['deepseek_api_key'] ?? ''));
        $deepseekEnabled = ! empty($data['deepseek_enabled']) ? '1' : '0';
        $deepseekAutoSeo = ! empty($data['deepseek_auto_seo']) ? '1' : '0';
        $deepseekModel = trim((string) ($data['deepseek_model'] ?? 'deepseek-flash')) ?: 'deepseek-flash';
        $site = array_intersect_key($data, config('site'));
        $site['home_sections'] = array_values($site['home_sections'] ?? []);
        $hasDiscoverySection = false;
        $site['home_sections'] = array_values(array_filter($site['home_sections'], function (array $section) use (&$hasDiscoverySection): bool {
            if (($section['type'] ?? null) !== 'discovery') {
                return true;
            }

            if ($hasDiscoverySection) {
                return false;
            }

            $hasDiscoverySection = true;

            return true;
        }));
        foreach ($site['home_sections'] as &$section) {
            $section['items'] = array_values($section['items'] ?? []);
            $section['quality'] ??= null;
        }
        unset($section);
        $site['slider_items'] = array_values($site['slider_items'] ?? []);
        try {
            app(SettingsService::class)->setMany([
                'site' => json_encode($site, JSON_THROW_ON_ERROR),
                'tmdb_api_key' => $key === '' ? null : $key,
                'deepseek_api_key' => $deepseekKey === '' ? null : $deepseekKey,
                'deepseek_enabled' => $deepseekEnabled,
                'deepseek_auto_seo' => $deepseekAutoSeo,
                'deepseek_model' => $deepseekModel,
            ]);
        } catch (\Throwable $exception) {
            report($exception);
            Notification::make()->title('No se pudo guardar')->body('No se aplicaron los cambios. Tus datos se conservan; vuelve a intentarlo.')->danger()->send();

            return;
        }
        $this->rememberData();
        app(HomeLayoutService::class)->flushCache();
        Notification::make()->title('Configuración guardada')->body('Los cambios ya están activos en el sitio.')->success()->send();
    }
}
