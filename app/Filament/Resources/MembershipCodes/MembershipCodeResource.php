<?php

namespace App\Filament\Resources\MembershipCodes;

use App\Filament\Resources\MembershipCodes\Pages\CreateMembershipCode;
use App\Filament\Resources\MembershipCodes\Pages\EditMembershipCode;
use App\Filament\Resources\MembershipCodes\Pages\ListMembershipCodes;
use App\Filament\Resources\MembershipCodes\Schemas\MembershipCodeForm;
use App\Filament\Resources\MembershipCodes\Tables\MembershipCodesTable;
use App\Models\MembershipCode;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class MembershipCodeResource extends Resource
{
    protected static ?string $model = MembershipCode::class;

    protected static ?string $modelLabel = 'código de membresía';

    protected static ?string $pluralModelLabel = 'códigos de membresía';

    protected static ?string $navigationLabel = 'Códigos de membresía';

    protected static string|UnitEnum|null $navigationGroup = 'Comunidad';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-key';

    public static function form(Schema $schema): Schema
    {
        return MembershipCodeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MembershipCodesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMembershipCodes::route('/'),
            'create' => CreateMembershipCode::route('/create'),
            'edit' => EditMembershipCode::route('/{record}/edit'),
        ];
    }
}
