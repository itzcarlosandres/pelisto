<?php

namespace App\Filament\Resources\MembershipCodes\Schemas;

use App\Models\MembershipCode;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class MembershipCodeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Código de membresía')
                    ->description('Un código activa un nivel de membresía al canjearlo desde la cuenta del usuario.')
                    ->icon('heroicon-o-key')
                    ->schema([
                        Grid::make(['default' => 1, 'sm' => 2])->schema([
                            TextInput::make('code')
                                ->label('Código')
                                ->required()
                                ->maxLength(64)
                                ->unique(MembershipCode::class, 'code', ignoreRecord: true)
                                ->placeholder('SUPPORTER-2026')
                                ->default(fn (): string => strtoupper(Str::random(4).'-'.Str::random(4).'-'.Str::random(4)))
                                ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? strtoupper(trim($state)) : null)
                                ->helperText('Se guarda en mayúsculas y no distingue mayúsculas al canjearlo.'),

                            Select::make('tier')
                                ->label('Nivel de membresía')
                                ->options(fn (): array => collect(config('membership.tiers', []))->map(fn (array $tier): string => $tier['label'])->all())
                                ->required()
                                ->native(false),
                        ]),
                        Grid::make(['default' => 1, 'sm' => 2])->schema([
                            TextInput::make('duration_days')
                                ->label('Duración (días)')
                                ->numeric()
                                ->minValue(1)
                                ->maxValue(3650)
                                ->helperText('Déjalo vacío para una membresía permanente.'),

                            TextInput::make('max_uses')
                                ->label('Canjes máximos')
                                ->numeric()
                                ->minValue(1)
                                ->default(1)
                                ->required(),
                        ]),
                        Grid::make(['default' => 1, 'sm' => 2])->schema([
                            DateTimePicker::make('expires_at')
                                ->label('Caduca el')
                                ->seconds(false)
                                ->helperText('Vacío = sin fecha de caducidad.'),

                            Toggle::make('is_active')
                                ->label('Código activo')
                                ->default(true),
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
