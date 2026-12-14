<?php

namespace App\Services;

use App\Models\MembershipPayment;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Cliente HTTP y verificador IPN para la pasarela de pagos NOWPayments.
 */
class NowPaymentsService
{
    public function __construct(
        protected MembershipSettingsService $membershipSettings,
    ) {}

    public function isEnabled(): bool
    {
        $config = $this->membershipSettings->nowpaymentsConfig();

        return $config['enabled'] && $config['api_key'] !== '' && $config['ipn_secret'] !== '';
    }

    public function baseUrl(): string
    {
        $config = $this->membershipSettings->nowpaymentsConfig();
        $url = $config['sandbox']
            ? config('services.nowpayments.sandbox_url', 'https://api-sandbox.nowpayments.io/v1')
            : config('services.nowpayments.base_url', 'https://api.nowpayments.io/v1');

        return rtrim((string) $url, '/');
    }

    /**
     * Crea una factura alojada (Hosted Invoice) en NOWPayments para el pago indicado.
     *
     * @return array{id: string, invoice_url: string}
     */
    public function createInvoice(
        MembershipPayment $payment,
        string $successUrl,
        string $cancelUrl,
        string $ipnUrl,
    ): array {
        $config = $this->membershipSettings->nowpaymentsConfig();

        if (! $config['enabled'] || $config['api_key'] === '') {
            throw new RuntimeException('NOWPayments no está configurado correctamente.');
        }

        $response = Http::timeout(15)
            ->acceptJson()
            ->withHeaders([
                'x-api-key' => $config['api_key'],
            ])
            ->post($this->baseUrl().'/invoice', [
                'price_amount' => (float) $payment->amount,
                'price_currency' => strtolower($payment->currency),
                'order_id' => 'MP-'.$payment->id,
                'order_description' => $payment->planLabel().' — '.config('app.name'),
                'ipn_callback_url' => $ipnUrl,
                'success_url' => $successUrl,
                'cancel_url' => $cancelUrl,
            ]);

        if (! $response->successful()) {
            $message = $response->json('message') ?: 'Error al conectar con NOWPayments (HTTP '.$response->status().').';

            throw new RuntimeException((string) $message);
        }

        $invoiceId = (string) ($response->json('id') ?? '');
        $invoiceUrl = (string) ($response->json('invoice_url') ?? '');

        if ($invoiceId === '' || $invoiceUrl === '') {
            throw new RuntimeException('NOWPayments devolvió una respuesta incompleta al crear la factura.');
        }

        return [
            'id' => $invoiceId,
            'invoice_url' => $invoiceUrl,
        ];
    }

    /**
     * Verifica la firma HMAC-SHA512 enviada en la cabecera x-nowpayments-sig.
     *
     * @param  array<string, mixed>  $payload
     */
    public function verifySignature(array $payload, ?string $signature): bool
    {
        $secret = $this->membershipSettings->nowpaymentsConfig()['ipn_secret'];
        $signature = strtolower(trim((string) $signature));

        if ($secret === '' || $signature === '') {
            return false;
        }

        $sorted = $this->sortRecursive($payload);
        $encoded = json_encode($sorted, JSON_UNESCAPED_SLASHES);

        if ($encoded === false) {
            return false;
        }

        $expected = hash_hmac('sha512', $encoded, $secret);

        return hash_equals($expected, $signature);
    }

    /**
     * Ordena recursivamente las claves asociativas según la especificación IPN de NOWPayments.
     *
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    private function sortRecursive(array $data): array
    {
        if (! array_is_list($data)) {
            ksort($data);
        }

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->sortRecursive($value);
            }
        }

        return $data;
    }
}
