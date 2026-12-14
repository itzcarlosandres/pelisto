<?php

namespace App\Filament\Resources\MembershipPayments\Tables;

use App\Models\MembershipPayment;
use App\Services\MembershipService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;

class MembershipPaymentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')
                    ->label('Usuario')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('user.email')
                    ->label('Correo')
                    ->searchable()
                    ->color('gray')
                    ->toggleable(),

                TextColumn::make('plan_key')
                    ->label('Plan')
                    ->formatStateUsing(fn (MembershipPayment $record): string => $record->planLabel()),

                TextColumn::make('amount')
                    ->label('Importe')
                    ->formatStateUsing(fn (MembershipPayment $record): string => $record->formattedAmount())
                    ->sortable(),

                TextColumn::make('method')
                    ->label('Método')
                    ->formatStateUsing(fn (MembershipPayment $record): string => $record->methodLabel())
                    ->description(fn (MembershipPayment $record): ?string => $record->gateway === MembershipPayment::GATEWAY_NOWPAYMENTS && $record->gateway_status ? 'Estado pasarela: '.$record->gateway_status : null),

                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'approved' => 'Aprobada',
                        'rejected' => 'Rechazada',
                        default => 'Pendiente',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'warning',
                    }),

                TextColumn::make('reference')
                    ->label('Referencia')
                    ->limit(24)
                    ->placeholder('Sin referencia')
                    ->toggleable(),

                TextColumn::make('created_at')
                    ->label('Solicitada')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        'pending' => 'Pendiente',
                        'approved' => 'Aprobada',
                        'rejected' => 'Rechazada',
                    ])
                    ->default('pending'),

                SelectFilter::make('method')
                    ->label('Método')
                    ->options(fn (): array => ['nowpayments' => 'NOWPayments (Cripto)'] + collect(config('membership.payment_methods', []))->map(fn (array $method): string => $method['label'])->all()),

                SelectFilter::make('tier')
                    ->label('Nivel')
                    ->options(fn (): array => collect(config('membership.tiers', []))->map(fn (array $tier): string => $tier['label'])->all()),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Aprobar')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Aprobar pago y activar membresía')
                    ->modalDescription('Se marcará la solicitud como aprobada y se otorgará el nivel con la duración del plan.')
                    ->visible(fn (MembershipPayment $record): bool => $record->isPending())
                    ->action(function (MembershipPayment $record): void {
                        DB::transaction(function () use ($record): void {
                            $record->update([
                                'status' => MembershipPayment::STATUS_APPROVED,
                                'reviewed_by' => auth()->id(),
                                'reviewed_at' => now(),
                            ]);

                            app(MembershipService::class)->grant(
                                $record->user,
                                $record->tier,
                                $record->duration_days !== null ? now()->addDays($record->duration_days) : null,
                                'payment',
                                'Pago #'.$record->id,
                                $record->planLabel(),
                                auth()->id(),
                            );
                        });

                        Notification::make()->title('Pago aprobado y membresía activada')->success()->send();
                    }),

                Action::make('reject')
                    ->label('Rechazar')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Rechazar solicitud')
                    ->schema([
                        Textarea::make('admin_note')
                            ->label('Motivo del rechazo')
                            ->required()
                            ->maxLength(500),
                    ])
                    ->visible(fn (MembershipPayment $record): bool => $record->isPending())
                    ->action(function (MembershipPayment $record, array $data): void {
                        $record->update([
                            'status' => MembershipPayment::STATUS_REJECTED,
                            'admin_note' => $data['admin_note'],
                            'reviewed_by' => auth()->id(),
                            'reviewed_at' => now(),
                        ]);

                        Notification::make()->title('Solicitud rechazada')->danger()->send();
                    }),

                Action::make('proof')
                    ->label('Comprobante')
                    ->icon('heroicon-o-paper-clip')
                    ->visible(fn (MembershipPayment $record): bool => filled($record->proof_path))
                    ->url(fn (MembershipPayment $record): string => asset('storage/'.$record->proof_path))
                    ->openUrlInNewTab(),
            ])
            ->emptyStateHeading('No hay solicitudes de membresía')
            ->emptyStateDescription('Cuando un usuario envíe un pago manual, aparecerá aquí para su revisión.');
    }
}
