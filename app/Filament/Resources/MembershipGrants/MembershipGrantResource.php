<?php

namespace App\Filament\Resources\MembershipGrants;

use App\Filament\Resources\MembershipGrants\Pages\CreateMembershipGrant;
use App\Filament\Resources\MembershipGrants\Pages\EditMembershipGrant;
use App\Filament\Resources\MembershipGrants\Pages\ListMembershipGrants;
use App\Filament\Resources\MembershipGrants\Schemas\MembershipGrantForm;
use App\Filament\Resources\MembershipGrants\Tables\MembershipGrantsTable;
use App\Models\MembershipGrant;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class MembershipGrantResource extends Resource
{
    protected static ?string $model = MembershipGrant::class;

    protected static ?string $modelLabel = 'membresía';

    protected static ?string $pluralModelLabel = 'membresías';

    protected static ?string $navigationLabel = 'Membresías otorgadas';

    protected static string|UnitEnum|null $navigationGroup = 'Comunidad';

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-star';

    public static function form(Schema $schema): Schema
    {
        return MembershipGrantForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MembershipGrantsTable::configure($table);
    }

    public static function getNavigationBadge(): ?string
    {
        $members = User::query()->where('membership_tier', '!=', config('membership.default_tier', 'free'))->count();

        return $members > 0 ? (string) $members : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'success';
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMembershipGrants::route('/'),
            'create' => CreateMembershipGrant::route('/create'),
            'edit' => EditMembershipGrant::route('/{record}/edit'),
        ];
    }
}
