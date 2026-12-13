<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        $tierOptions = collect(config('membership.tiers', []))
            ->mapWithKeys(fn (array $tier, string $key): array => [$key => $tier['label'] ?? ucfirst($key)])
            ->all();

        return $schema
            ->columns(['default' => 1, 'lg' => 2])
            ->components([
                Section::make('Datos de la cuenta')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nombre')
                            ->required()
                            ->maxLength(120),

                        TextInput::make('email')
                            ->label('Correo electrónico')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),

                        TextInput::make('password')
                            ->label('Contraseña')
                            ->password()
                            ->revealable()
                            ->minLength(8)
                            ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? Hash::make($state) : null)
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->helperText('En edición, déjalo vacío si no deseas cambiar la contraseña.'),

                        Toggle::make('is_admin')
                            ->label('Administrador')
                            ->helperText('Permite acceder al panel de administración.'),
                    ]),

                Section::make('Membresía y Descargas')
                    ->schema([
                        Select::make('membership_tier')
                            ->label('Plan / Nivel')
                            ->options($tierOptions)
                            ->default(config('membership.default_tier', 'free'))
                            ->required(),

                        DateTimePicker::make('membership_expires_at')
                            ->label('Vencimiento de membresía')
                            ->native(false)
                            ->helperText('Déjalo vacío para acceso sin fecha de expiración.'),

                        TextInput::make('free_downloads_used')
                            ->label('Descargas gratuitas usadas')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->helperText('El plan gratuito permite hasta 5 descargas. Pon 0 para reiniciar su cupo.'),
                    ]),
            ]);
    }
}
