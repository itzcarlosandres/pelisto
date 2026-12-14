<?php

namespace Tests\Feature;

use App\Models\MembershipGrant;
use App\Models\MembershipPayment;
use App\Models\Setting;
use App\Models\User;
use App\Services\MembershipSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NowPaymentsIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private function enableNowPayments(string $apiKey = 'np-api-key', string $ipnSecret = 'np-ipn-secret'): void
    {
        $service = app(MembershipSettingsService::class);
        $form = $service->toForm();
        $form['nowpayments_enabled'] = true;
        $form['nowpayments_sandbox'] = true;
        $form['nowpayments_api_key'] = $apiKey;
        $form['nowpayments_ipn_secret'] = $ipnSecret;

        $service->save($service->fromForm($form));
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function signPayload(array $payload, string $secret): string
    {
        $sort = function (array $data) use (&$sort): array {
            if (! array_is_list($data)) {
                ksort($data);
            }

            foreach ($data as $key => $value) {
                if (is_array($value)) {
                    $data[$key] = $sort($value);
                }
            }

            return $data;
        };

        return hash_hmac('sha512', (string) json_encode($sort($payload), JSON_UNESCAPED_SLASHES), $secret);
    }

    public function test_nowpayments_secrets_are_encrypted_at_rest_and_decrypted_for_runtime(): void
    {
        $this->enableNowPayments('secret-api-123', 'secret-ipn-456');

        $config = app(MembershipSettingsService::class)->nowpaymentsConfig();

        $this->assertTrue($config['enabled']);
        $this->assertTrue($config['sandbox']);
        $this->assertSame('secret-api-123', $config['api_key']);
        $this->assertSame('secret-ipn-456', $config['ipn_secret']);

        $rawSetting = Setting::where('key', 'membership')->value('value');
        $this->assertStringNotContainsString('secret-api-123', (string) $rawSetting);
        $this->assertStringNotContainsString('secret-ipn-456', (string) $rawSetting);
    }

    public function test_authenticated_user_can_start_nowpayments_checkout(): void
    {
        $this->enableNowPayments();
        $user = User::factory()->create();

        Http::fake([
            'https://api-sandbox.nowpayments.io/v1/invoice' => Http::response([
                'id' => 'inv_999111',
                'invoice_url' => 'https://nowpayments.io/payment/?iid=inv_999111',
            ], 200),
        ]);

        $response = $this->actingAs($user)
            ->post(route('account.membership.nowpayments'), [
                'plan' => 'premium-1m',
            ]);

        $response->assertRedirect('https://nowpayments.io/payment/?iid=inv_999111');

        $this->assertDatabaseHas('membership_payments', [
            'user_id' => $user->id,
            'plan_key' => 'premium-1m',
            'tier' => 'premium',
            'gateway' => MembershipPayment::GATEWAY_NOWPAYMENTS,
            'external_id' => 'inv_999111',
            'gateway_status' => 'waiting',
            'status' => MembershipPayment::STATUS_PENDING,
        ]);
    }

    public function test_webhook_rejects_invalid_signature(): void
    {
        $this->enableNowPayments('api-key', 'real-secret');

        $this->postJson(route('webhooks.nowpayments'), [
            'order_id' => 'MP-1',
            'payment_status' => 'finished',
        ], [
            'x-nowpayments-sig' => 'invalid-signature',
        ])->assertForbidden();
    }

    public function test_valid_finished_webhook_activates_membership_and_is_idempotent(): void
    {
        $this->enableNowPayments('api-key', 'real-ipn-secret');
        $user = User::factory()->create(['membership_tier' => 'free']);

        $payment = $user->membershipPayments()->create([
            'tier' => 'premium',
            'plan_key' => 'premium-1m',
            'amount' => 10.00,
            'currency' => 'USD',
            'duration_days' => 30,
            'method' => MembershipPayment::GATEWAY_NOWPAYMENTS,
            'gateway' => MembershipPayment::GATEWAY_NOWPAYMENTS,
            'external_id' => 'inv_12345',
            'gateway_status' => 'waiting',
            'status' => MembershipPayment::STATUS_PENDING,
        ]);

        $payload = [
            'payment_id' => 'pay_777888',
            'invoice_id' => 'inv_12345',
            'order_id' => 'MP-'.$payment->id,
            'payment_status' => 'finished',
            'price_amount' => 10.00,
            'price_currency' => 'usd',
        ];
        $signature = $this->signPayload($payload, 'real-ipn-secret');

        $this->postJson(route('webhooks.nowpayments'), $payload, ['x-nowpayments-sig' => $signature])
            ->assertOk()
            ->assertJsonPath('activated', true);

        $user->refresh();
        $payment->refresh();

        $this->assertSame('premium', $user->membership_tier);
        $this->assertNotNull($user->membership_expires_at);
        $this->assertSame(MembershipPayment::STATUS_APPROVED, $payment->status);
        $this->assertSame('finished', $payment->gateway_status);
        $this->assertSame(1, MembershipGrant::where('user_id', $user->id)->where('source', 'nowpayments')->count());

        // Segundo envío idéntico no debe duplicar el grant
        $this->postJson(route('webhooks.nowpayments'), $payload, ['x-nowpayments-sig' => $signature])
            ->assertOk()
            ->assertJsonPath('activated', false);

        $this->assertSame(1, MembershipGrant::where('user_id', $user->id)->where('source', 'nowpayments')->count());
    }

    public function test_expired_webhook_marks_payment_rejected_without_granting_membership(): void
    {
        $this->enableNowPayments('api-key', 'real-ipn-secret');
        $user = User::factory()->create(['membership_tier' => 'free']);

        $payment = $user->membershipPayments()->create([
            'tier' => 'supporter',
            'plan_key' => 'supporter-1m',
            'amount' => 5.00,
            'currency' => 'USD',
            'duration_days' => 30,
            'method' => MembershipPayment::GATEWAY_NOWPAYMENTS,
            'gateway' => MembershipPayment::GATEWAY_NOWPAYMENTS,
            'external_id' => 'inv_expired',
            'gateway_status' => 'waiting',
            'status' => MembershipPayment::STATUS_PENDING,
        ]);

        $payload = [
            'payment_id' => 'pay_exp_1',
            'invoice_id' => 'inv_expired',
            'order_id' => 'MP-'.$payment->id,
            'payment_status' => 'expired',
            'price_amount' => 5.00,
            'price_currency' => 'usd',
        ];
        $signature = $this->signPayload($payload, 'real-ipn-secret');

        $this->postJson(route('webhooks.nowpayments'), $payload, ['x-nowpayments-sig' => $signature])
            ->assertOk()
            ->assertJsonPath('activated', false);

        $user->refresh();
        $payment->refresh();

        $this->assertSame('free', $user->membership_tier);
        $this->assertSame(MembershipPayment::STATUS_REJECTED, $payment->status);
        $this->assertSame('expired', $payment->gateway_status);
        $this->assertSame(0, MembershipGrant::where('user_id', $user->id)->count());
    }
}
