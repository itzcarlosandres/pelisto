<?php

namespace App\Filament\Resources\Franchises;

use App\Filament\Resources\Franchises\Pages\CreateFranchise;
use App\Filament\Resources\Franchises\Pages\EditFranchise;
use App\Filament\Resources\Franchises\Pages\ListFranchises;
use App\Filament\Resources\Franchises\Schemas\FranchiseForm;
use App\Filament\Resources\Franchises\Tables\FranchisesTable;
use App\Models\Franchise;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class FranchiseResource extends Resource
{
    protected static ?string $model = Franchise::class;

    protected static ?string $modelLabel = 'saga';

    protected static ?string $pluralModelLabel = 'sagas y franquicias';

    protected static ?string $navigationLabel = 'Sagas / Colecciones';

    protected static string|UnitEnum|null $navigationGroup = 'Catálogo';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    public static function form(Schema $schema): Schema
    {
        return FranchiseForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FranchisesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFranchises::route('/'),
            'create' => CreateFranchise::route('/create'),
            'edit' => EditFranchise::route('/{record}/edit'),
        ];
    }
}
