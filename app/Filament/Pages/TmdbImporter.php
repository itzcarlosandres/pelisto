<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Movies\MovieResource;
use App\Filament\Resources\Series\SeriesResource;
use App\Models\Movie;
use App\Models\Series;
use App\Services\TmdbImporterService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;

class TmdbImporter extends Page
{
    protected string $view = 'filament.pages.tmdb-importer';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCloudArrowDown;

    protected static ?string $navigationLabel = 'Importador TMDB';

    protected static string|\UnitEnum|null $navigationGroup = 'Catálogo';

    protected static ?int $navigationSort = 3;

    protected static ?string $title = 'Importador TMDB';

    public string $type = 'movie';

    public string $query = '';

    /** @var array<int, array<string, mixed>> */
    public array $results = [];

    /** @var array<string, mixed>|null */
    public ?array $selected = null;

    public ?string $errorMessage = null;

    public bool $hasSearched = false;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->is_admin;
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public function getSubheading(): ?string
    {
        return 'Encuentra un título, revisa sus datos y complétalo antes de publicarlo.';
    }

    public function updatedType(): void
    {
        $this->results = [];
        $this->selected = null;
        $this->errorMessage = null;
        $this->hasSearched = false;
    }

    public function search(TmdbImporterService $importer): void
    {
        abort_unless(static::canAccess(), 403);

        $data = $this->validate([
            'type' => ['required', 'in:movie,series'],
            'query' => ['required', 'string', 'min:2', 'max:120'],
        ], [
            'query.required' => 'Escribe un título para buscar.',
            'query.min' => 'Escribe al menos 2 caracteres.',
        ]);

        $this->selected = null;
        $this->errorMessage = null;
        $this->hasSearched = true;

        try {
            $this->results = $importer->search($data['type'], trim($data['query']))->all();

            if (! $importer->isAvailable()) {
                $this->results = [];
                $this->errorMessage = 'Configura una API key de TMDB en Configuración antes de buscar.';
            }
        } catch (\Throwable $exception) {
            report($exception);
            $this->results = [];
            $this->errorMessage = 'No pudimos conectar con TMDB. Conservamos tu búsqueda para que puedas reintentarla.';
        }
    }

    public function review(int $tmdbId, TmdbImporterService $importer): void
    {
        abort_unless(static::canAccess(), 403);
        $this->errorMessage = null;

        try {
            $preview = $importer->preview($this->type, $tmdbId);
            $existing = $preview['existing'];
            unset($preview['existing']);

            $preview['existing_url'] = $existing instanceof Movie
                ? MovieResource::getUrl('edit', ['record' => $existing])
                : ($existing instanceof Series ? SeriesResource::getUrl('edit', ['record' => $existing]) : null);
            $preview['existing_is_archived'] = $existing?->trashed() ?? false;
            $this->selected = $preview;
        } catch (ValidationException $exception) {
            $this->errorMessage = $exception->validator->errors()->first();
        } catch (\Throwable $exception) {
            report($exception);
            $this->errorMessage = 'No pudimos cargar la ficha de TMDB. Vuelve a intentarlo.';
        }
    }

    public function importSelected(TmdbImporterService $importer): void
    {
        abort_unless(static::canAccess(), 403);

        if (! isset($this->selected['id'])) {
            $this->errorMessage = 'Selecciona un resultado antes de importarlo.';

            return;
        }

        try {
            $result = $importer->import($this->type, (int) $this->selected['id']);
            $record = $result['record'];

            if ($record->trashed()) {
                Notification::make()
                    ->title('El título está archivado')
                    ->body('Ya existe un registro archivado con este TMDB ID. Restáuralo desde su catálogo antes de volver a importarlo.')
                    ->warning()
                    ->send();

                return;
            }

            Notification::make()
                ->title($result['existed'] ? 'Este título ya existe' : 'Borrador importado')
                ->body($result['existed'] ? 'Abrimos la ficha existente para evitar un duplicado.' : 'Completa torrents, idiomas y estado antes de publicarlo.')
                ->success()
                ->send();

            $url = $record instanceof Movie
                ? MovieResource::getUrl('edit', ['record' => $record])
                : SeriesResource::getUrl('edit', ['record' => $record]);
            $this->redirect($url, navigate: true);
        } catch (ValidationException $exception) {
            $this->errorMessage = $exception->validator->errors()->first();
        } catch (\Throwable $exception) {
            report($exception);
            $this->errorMessage = 'No se pudo importar el título. No se guardaron cambios parciales; inténtalo otra vez.';
        }
    }
}
