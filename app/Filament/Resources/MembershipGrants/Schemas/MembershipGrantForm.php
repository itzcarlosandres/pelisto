<?php

namespace App\Filament\Resources\MembershipGrants\Schemas;

use App\Models\User;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MembershipGrantForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Membresía otorgada')
                    ->description('El nivel del usuario se recalcula automáticamente con el grant de vencimiento más lejano.')
                    ->icon('heroicon-o-star')
                    ->schema([
                        Select::make('user_id')
                            ->label('Usuario')
                            ->relationship('user', 'name')
                            ->getOptionLabelFromRecordUsing(fn (User $record): string => $record->name.' · '.$record->email)
                            ->searchable(['name', 'email'])
                            ->preload()
                            ->required(),

                        Select::make('tier')
                            ->label('Nivel de membresía')
                            ->options(fn (): array => collect(config('membership.tiers', []))->map(fn (array $tier): string => $tier['label'])->all())
                            ->required()
                            ->native(false),

                        Grid::make(['default' => 1, 'sm' => 2])->schema([
                            DateTimePicker::make('starts_at')
                                ->label('Empieza el')
                                ->default(fn () => now())
                                ->seconds(false)
                                ->required(),

                            DateTimePicker::make('ends_at')
                                ->label('Termina el')
                                ->seconds(false)
                                ->helperText('Vacío = membresía permanente.'),
                        ]),

                        Grid::make(['default' => 1, 'sm' => 2])->schema([
                            Select::make('source')
                                ->label('Origen')
                                ->options([
                                    'admin' => 'Equipo',
                                    'code' => 'Código',
                                    'payment' => 'Pago',
                                ])
                                ->default('admin')
                                ->required()
                                ->native(false),

                            TextInput::make('reference')
                                ->label('Referencia')
                                ->maxLength(255)
                                ->helperText('Código canjeado, identificador de pago…'),
                        ]),

                        Textarea::make('note')
                            ->label('Nota interna')
                            ->rows(3)
                            ->maxLength(255)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
