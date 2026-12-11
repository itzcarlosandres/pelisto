<?php

namespace App\Filament\Resources\ContentRequests;

use App\Filament\Resources\ContentRequests\Pages\EditContentRequest;
use App\Filament\Resources\ContentRequests\Pages\ListContentRequests;
use App\Filament\Resources\ContentRequests\Schemas\ContentRequestForm;
use App\Filament\Resources\ContentRequests\Tables\ContentRequestsTable;
use App\Models\ContentRequest;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ContentRequestResource extends Resource
{
    protected static ?string $model = ContentRequest::class;

    protected static ?string $modelLabel = 'pedido';

    protected static ?string $pluralModelLabel = 'Pedidos';

    protected static string|\UnitEnum|null $navigationGroup = 'Comunidad';

    public static function canViewAny(): bool
    {
        return (bool) auth()->user()?->is_admin;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return (bool) auth()->user()?->is_admin;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        if (! static::canViewAny()) {
            return null;
        }

        $count = ContentRequest::where('status', 'pending')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'info';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Pedidos pendientes de revisar';
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxStack;

    public static function form(Schema $schema): Schema
    {
        return ContentRequestForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ContentRequestsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListContentRequests::route('/'),
            'edit' => EditContentRequest::route('/{record}/edit'),
        ];
    }
}
