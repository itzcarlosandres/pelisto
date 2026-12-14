<?php

namespace App\Filament\Resources\ContentRequests\Schemas;

use App\Models\ContentRequest;
use App\Services\MediaCatalog;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class ContentRequestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Solicitud')->schema([
                    Placeholder::make('poster_preview')
                        ->hiddenLabel()
                        ->visible(fn (ContentRequest $record): bool => filled($record->poster_path))
                        ->content(fn (ContentRequest $record): HtmlString => new HtmlString(
                            '<img src="https://image.tmdb.org/t/p/w185'.e($record->poster_path).'" alt="'.e($record->title).'" style="width:92px;border-radius:8px;" />'
                        )),
                    Text::make(fn (ContentRequest $record): string => $record->title.' · '.($record->year ?: 'Sin año').' · '.($record->type === 'movie' ? 'Película' : 'Serie').($record->tmdb_id ? ' · TMDb #'.$record->tmdb_id : '')),
                    Text::make(fn (ContentRequest $record): string => 'Solicitado por '.$record->user->name.' ('.$record->user->email.')'),
                    Text::make(fn (ContentRequest $record): string => $record->note ?: 'Sin nota adicional.'),
                ])->columnSpanFull(),
                Section::make('Seguimiento')->description('La respuesta será visible únicamente para el solicitante.')->schema([
                    Select::make('status')->label('Estado')->options(ContentRequest::STATUSES)->required()->live(),
                    Select::make('available_id')->label('Ficha pública disponible')->helperText('Solo se admiten fichas publicadas del mismo tipo.')->searchable()->visible(fn (Get $get): bool => $get('status') === 'available')->required(fn (Get $get): bool => $get('status') === 'available')
                        ->getSearchResultsUsing(fn (string $search, ContentRequest $record): array => MediaCatalog::query($record->type)->where('title', 'like', '%'.$search.'%')->limit(30)->pluck('title', 'id')->all())
                        ->getOptionLabelUsing(fn ($value, ContentRequest $record): ?string => MediaCatalog::query($record->type)->find($value)?->title)
                        ->rules([fn (ContentRequest $record): \Closure => function (string $attribute, mixed $value, \Closure $fail) use ($record): void {
                            if ($value && ! MediaCatalog::query($record->type)->whereKey($value)->exists()) {
                                $fail('Selecciona una ficha pública del mismo tipo.');
                            }
                        }]),
                    Textarea::make('admin_reply')->label('Respuesta al solicitante')->maxLength(2000)->rows(5)->columnSpanFull(),
                ])->columnSpanFull(),
            ]);
    }
}
