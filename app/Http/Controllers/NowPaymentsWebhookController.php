<?php

namespace App\Http\Controllers;

use App\Models\MembershipPayment;
use App\Services\AdminNotificationService;
use App\Services\MembershipService;
use App\Services\NowPaymentsService;
use Filament\Notifications\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NowPaymentsWebhookController extends Controller
{
    public function __invoke(
        Request $request,
        NowPaymentsService $nowPayments,
        MembershipService $memberships,
    ): JsonResponse {
        $payload = $request->json()->all();

        if (! is_array($payload) || ! $nowPayments->verifySignature($payload, $request->header('x-nowpayments-sig'))) {
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        $payment = $this->resolvePayment($payload);

        if (! $payment) {
            return response()->json(['message' => 'Payment not found'], 404);
        }

        $paymentStatus = strtolower(trim((string) ($payload['payment_status'] ?? '')));

        if (isset($payload['price_amount']) && ((float) $payload['price_amount'] + 0.0001) < (float) $payment->amount) {
            return response()->json(['message' => 'Amount mismatch'], 422);
        }

        if (isset($payload['price_currency']) && strtolower((string) $payload['price_currency']) !== strtolower($payment->currency)) {
            return response()->json(['message' => 'Currency mismatch'], 422);
        }

        $activated = false;

        DB::transaction(function () use ($payment, $payload, $paymentStatus, $memberships, &$activated): void {
            /** @var MembershipPayment|null $locked */
            $locked = MembershipPayment::query()
                ->with('user')
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->first();

            if (! $locked) {
                return;
            }

            $externalRef = (string) ($payload['payment_id'] ?? $payload['invoice_id'] ?? $locked->external_id ?? '');

            $locked->gateway_status = $paymentStatus !== '' ? $paymentStatus : $locked->gateway_status;
            $locked->gateway_payload = $payload;

            if ($externalRef !== '' && blank($locked->reference)) {
                $locked->reference = $externalRef;
            }

            if ($paymentStatus === 'finished' && $locked->isPending()) {
                $locked->status = MembershipPayment::STATUS_APPROVED;
                $locked->reviewed_at = now();
                $locked->admin_note = 'Aprobado automáticamente vía NOWPayments'.($externalRef !== '' ? ' (ID: '.$externalRef.')' : '');
                $locked->save();

                if ($locked->user) {
                    $endsAt = $locked->duration_days !== null ? now()->addDays($locked->duration_days) : null;
                    $memberships->grant(
                        $locked->user,
                        $locked->tier,
                        $endsAt,
                        MembershipPayment::GATEWAY_NOWPAYMENTS,
                        $externalRef !== '' ? $externalRef : 'MP-'.$locked->id,
                        'Pago automático NOWPayments ('.$locked->planLabel().')',
                    );
                }

                $activated = true;

                return;
            }

            if (in_array($paymentStatus, ['failed', 'expired', 'refunded'], true) && $locked->isPending()) {
                $locked->status = MembershipPayment::STATUS_REJECTED;
                $locked->reviewed_at = now();
                $locked->admin_note = 'Pago '.$paymentStatus.' en NOWPayments.';
            }

            $locked->save();
        });

        if ($activated) {
            $payment->refresh()->loadMissing('user');
            if ($payment->user) {
                AdminNotificationService::sendToAdmins(
                    Notification::make()
                        ->title('Membresía activada vía NOWPayments')
                        ->body($payment->user->name.' pagó '.$payment->formattedAmount().' ('.$payment->planLabel().').')
                        ->success()
                );
            }
        }

        return response()->json(['ok' => true, 'activated' => $activated]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function resolvePayment(array $payload): ?MembershipPayment
    {
        $orderId = (string) ($payload['order_id'] ?? '');

        if (preg_match('/^MP-(\d+)$/', $orderId, $matches)) {
            $byOrder = MembershipPayment::query()->find((int) $matches[1]);
            if ($byOrder) {
                return $byOrder;
            }
        }

        $invoiceId = (string) ($payload['invoice_id'] ?? '');
        if ($invoiceId !== '') {
            return MembershipPayment::query()
                ->where('gateway', MembershipPayment::GATEWAY_NOWPAYMENTS)
                ->where('external_id', $invoiceId)
                ->first();
        }

        return null;
    }
}
