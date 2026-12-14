<?php

namespace Tests\Unit;

use App\Services\MembershipSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MembershipSettingsServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_defaults_come_from_the_config_file(): void
    {
        $settings = app(MembershipSettingsService::class)->all();

        $this->assertSame('USD', $settings['currency']);
        $this->assertArrayHasKey('supporter-1m', $settings['plans']);
        $this->assertArrayHasKey('transfer', $settings['payment_methods']);
    }

    public function test_saved_settings_override_defaults_and_update_the_runtime_config(): void
    {
        $service = app(MembershipSettingsService::class);
        $settings = $service->all();
        $settings['currency'] = 'EUR';
        $settings['plans']['supporter-1m']['price'] = 7.5;

        $service->save($settings);

        $this->assertSame('EUR', $service->all()['currency']);
        $this->assertSame('EUR', config('membership.currency'));
        $this->assertSame(7.5, (float) config('membership.plans.supporter-1m.price'));
        $this->assertDatabaseHas('settings', ['key' => 'membership']);
    }

    public function test_the_form_round_trip_keeps_the_configuration(): void
    {
        $service = app(MembershipSettingsService::class);
        $form = $service->toForm();
        $form['currency'] = 'COP';
        $form['plans'][0]['price'] = 9000;
        $form['payment_methods'][0]['instructions'] = 'Paga a la cuenta 123.';

        $service->save($service->fromForm($form));
        $result = $service->all();

        $this->assertSame('COP', $result['currency']);
        $this->assertSame(9000, (int) $result['plans'][array_key_first($result['plans'])]['price']);
        $this->assertSame('Paga a la cuenta 123.', $result['payment_methods'][array_key_first($result['payment_methods'])]['instructions']);
        $this->assertCount(count(config('membership.tiers')), $result['tiers']);
    }

    public function test_deleted_payment_methods_and_plans_do_not_reappear_from_defaults(): void
    {
        $service = app(MembershipSettingsService::class);
        $form = $service->toForm();

        $form['payment_methods'] = array_values(array_filter(
            $form['payment_methods'],
            fn (array $method): bool => $method['key'] !== 'transfer'
        ));
        $form['plans'] = array_values(array_filter(
            $form['plans'],
            fn (array $plan): bool => $plan['key'] !== 'supporter-1m'
        ));

        $service->save($service->fromForm($form));
        $result = $service->all();

        $this->assertArrayNotHasKey('transfer', $result['payment_methods']);
        $this->assertArrayNotHasKey('supporter-1m', $result['plans']);
    }
}
