<?php

namespace App\Filament\Resources\Movies\Pages;

use App\Filament\Resources\Movies\MovieResource;
use App\Services\MovieMetadataService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Enums\Width;
use Illuminate\Database\Eloquent\Model;

class EditMovie extends EditRecord
{
    protected static string $resource = MovieResource::class;

    protected Width|string|null $maxContentWidth = Width::Full;

    protected ?array $pendingCastPayload = null;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view_public')
                ->label('Ver película')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->url(fn (): string => route('movie.show', $this->record))
                ->openUrlInNewTab(),
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->pendingCastPayload = ! empty($data['cast_payload'])
            ? json_decode((string) $data['cast_payload'], true)
            : null;

        unset($data['cast_payload']);

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $record = parent::handleRecordUpdate($record, $data);

        if ($this->pendingCastPayload !== null) {
            app(MovieMetadataService::class)->syncCast($record, $this->pendingCastPayload);
            $record->save();
        }

        $this->pendingCastPayload = null;

        return $record;
    }
}
