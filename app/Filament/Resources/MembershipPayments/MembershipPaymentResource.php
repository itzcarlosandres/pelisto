<?php

namespace App\Filament\Resources\MembershipPayments;

use App\Filament\Resources\MembershipPayments\Pages\ListMembershipPayments;
use App\Filament\Resources\MembershipPayments\Tables\MembershipPaymentsTable;
use App\Models\MembershipPayment;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use UnitEnum;

class MembershipPaymentResource extends Resource
{
    protected static ?string $model = MembershipPayment::class;

    protected static ?string $modelLabel = 'solicitud de membresía';

    protected static ?string $pluralModelLabel = 'solicitudes de membresía';

    protected static ?string $navigationLabel = 'Pagos de membresía';

    protected static string|UnitEnum|null $navigationGroup = 'Comunidad';

    protected static ?int $navigationSort = 5;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    public static function table(Table $table): Table
    {
        return MembershipPaymentsTable::configure($table);
    }

    public static function getNavigationBadge(): ?string
    {
        $pending = MembershipPayment::query()->pending()->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMembershipPayments::route('/'),
        ];
    }
}
