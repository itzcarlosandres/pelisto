@extends('account.shell')
@section('account-content')
@php
    $user = auth()->user();
    $badge = $user->membershipBadge();
    $tier = config('membership.tiers.'.$badge['tier'], []);
    $isDefaultTier = $badge['tier'] === config('membership.default_tier');
@endphp

@if($celebration)
    @php
        $celebrationTier = config('membership.tiers.'.$celebration->tier, []);
        $celebrationLabel = $celebrationTier['label'] ?? ucfirst($celebration->tier);
    @endphp
    <div class="membership-celebration" x-data="membershipConfetti" role="status">
        <div class="membership-confetti" aria-hidden="true">
            <template x-for="piece in pieces" :key="piece.id">
                <i :style="`left:${piece.left}%;width:${piece.width}px;height:${piece.height}px;background:${piece.color};border-radius:${piece.radius};animation-delay:${piece.delay}s;animation-duration:${piece.duration}s;--spin:${piece.spin}deg`"></i>
            </template>
        </div>
        <div class="membership-celebration__copy">
            <span class="membership-celebration__icon"><x-heroicon-s-sparkles class="size-6" /></span>
            <div>
                <h2>¡Bienvenido a {{ $celebrationLabel }}!</h2>
                <p>
                    Tu membresía ya está activa.
                    @if($celebration->ends_at)
                        Vence el {{ $celebration->ends_at->translatedFormat('d \d\e F \d\e Y') }}.
                    @endif
                    Disfruta de las descargas y la reproducción online.
                </p>
            </div>
        </div>
    </div>
@endif

<div class="account-heading">
    <div>
        <h1 id="account-title">Membresía</h1>
        <p>Tu nivel actual y los beneficios activos en esta cuenta.</p>
    </div>
    <a class="series-button series-button--secondary" href="{{ route('membership.index') }}">Ver niveles</a>
</div>

@if(request('payment') === 'success')
    <div class="account-status" role="status">
        @if($isDefaultTier)
            Tu pago está siendo confirmado en la red. En cuanto NOWPayments envíe la confirmación final, tu membresía se activará automáticamente.
        @else
            ¡Pago confirmado! Tu membresía ya está activa.
        @endif
    </div>
@elseif(request('payment') === 'cancelled')
    <div class="account-hint" role="status">Has cancelado el pago en NOWPayments. Puedes intentarlo nuevamente cuando quieras.</div>
@endif

<section class="membership-status" aria-labelledby="membership-status-title">
    <div class="membership-status__head">
        <h2 id="membership-status-title">{{ $tier['label'] ?? ucfirst($badge['tier']) }}</h2>
        <span class="membership-badge membership-badge--{{ $badge['color'] }}">{{ $badge['label'] }}</span>
    </div>
    <p class="membership-status__meta">
        @if($isDefaultTier)
            Plan gratuito. Canjea un código para desbloquear extras.
        @elseif($user->membership_expires_at)
            Vence el {{ $user->membership_expires_at->translatedFormat('d \d\e F \d\e Y') }}.
        @else
            Membresía permanente, sin fecha de vencimiento.
        @endif
    </p>
    @if(! empty($tier['benefits']))
        <ul>
            @foreach($tier['benefits'] as $benefit)
                <li><x-heroicon-o-check class="size-4" />{{ config('membership.benefits.'.$benefit, $benefit) }}</li>
            @endforeach
        </ul>
    @endif
</section>

@php
    $manualMethods = config('membership.payment_methods', []);
    $defaultMethod = old('method', ! empty($nowpaymentsEnabled) ? 'nowpayments' : array_key_first($manualMethods));
@endphp

@if(! empty($nowpaymentsEnabled) || count($manualMethods) > 0)
<section class="membership-purchase" aria-labelledby="membership-purchase-title">
    <h2 id="membership-purchase-title">Adquirir membresía</h2>
    <p>Elige un plan y el método de pago que prefieras.</p>
    <form class="account-form"
          method="POST"
          action="{{ $defaultMethod === 'nowpayments' ? route('account.membership.nowpayments') : route('account.membership.payment.store') }}"
          :action="method === 'nowpayments' ? '{{ route('account.membership.nowpayments') }}' : '{{ route('account.membership.payment.store') }}'"
          enctype="multipart/form-data"
          x-data="{ method: @js($defaultMethod) }">
        @csrf
        <div class="account-form__pair">
            <div>
                <label for="membership-plan">Plan</label>
                <select id="membership-plan" name="plan" required>
                    @foreach(config('membership.plans', []) as $key => $plan)
                        <option value="{{ $key }}" @selected(old('plan') === $key)>{{ $plan['label'] }} · {{ config('membership.currency_symbol', '$') }}{{ number_format($plan['price'], 2) }}</option>
                    @endforeach
                </select>
                @include('account.error', ['field' => 'plan'])
            </div>
            <div>
                <label for="membership-method">Método de pago</label>
                <select id="membership-method" name="method" x-model="method" required>
                    @if(! empty($nowpaymentsEnabled))
                        <option value="nowpayments">NOWPayments (Cripto · activación automática)</option>
                    @endif
                    @foreach($manualMethods as $key => $method)
                        <option value="{{ $key }}">{{ $method['label'] }}</option>
                    @endforeach
                </select>
                @include('account.error', ['field' => 'method'])
            </div>
        </div>

        @if(! empty($nowpaymentsEnabled))
            <p class="account-hint" x-show="method === 'nowpayments'" @if($defaultMethod !== 'nowpayments') x-cloak @endif>
                Paga con USDT, BTC u otras criptomonedas en NOWPayments. Tu membresía se activará automáticamente al confirmarse el pago.
            </p>
        @endif

        @foreach($manualMethods as $key => $method)
            <p class="account-hint" x-show="method === '{{ $key }}'" @if($defaultMethod !== $key) x-cloak @endif>{{ $method['instructions'] }}</p>
        @endforeach

        <div x-show="method !== 'nowpayments'" @if($defaultMethod === 'nowpayments') x-cloak @endif>
            <label for="membership-reference">Referencia del pago <span class="account-hint">(opcional)</span></label>
            <input id="membership-reference" name="reference" value="{{ old('reference') }}" maxlength="120" placeholder="ID de transacción, número de comprobante…" :disabled="method === 'nowpayments'">
            @include('account.error', ['field' => 'reference'])

            <label for="membership-proof">Comprobante <span class="account-hint">(opcional, JPG/PNG/WebP/PDF, máx. 5 MB)</span></label>
            <input id="membership-proof" name="proof" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" :disabled="method === 'nowpayments'">
            @include('account.error', ['field' => 'proof'])

            <label for="membership-note">Nota para el equipo <span class="account-hint">(opcional)</span></label>
            <textarea id="membership-note" name="note" rows="3" maxlength="500" :disabled="method === 'nowpayments'">{{ old('note') }}</textarea>
            @include('account.error', ['field' => 'note'])
        </div>

        <div style="display:flex;justify-content:center;padding-top:4px;">
            <button class="series-button series-button--primary" type="submit" x-text="method === 'nowpayments' ? 'Pagar con NOWPayments' : 'Enviar solicitud de pago'">
                {{ $defaultMethod === 'nowpayments' ? 'Pagar con NOWPayments' : 'Enviar solicitud de pago' }}
            </button>
        </div>
    </form>
</section>
@endif

@if($payments->isNotEmpty())
<section aria-labelledby="membership-payments-title">
    <div class="section-heading"><h2 id="membership-payments-title">Mis solicitudes de pago</h2></div>
    <div class="membership-history">
        @foreach($payments as $payment)
            <div class="membership-history__row">
                <div>
                    <strong>{{ $payment->planLabel() }}</strong>
                    <span class="membership-history__meta">· {{ $payment->formattedAmount() }} · {{ $payment->methodLabel() }}</span>
                </div>
                <div class="membership-history__meta">
                    @if($payment->gateway_status)
                        <span>{{ $payment->gateway_status }}</span> ·
                    @endif
                    <span class="membership-payment-status membership-payment-status--{{ $payment->status }}">{{ match ($payment->status) { 'approved' => 'Aprobada', 'rejected' => 'Rechazada', default => 'Pendiente' } }}</span>
                    {{ $payment->created_at->translatedFormat('d M Y') }}
                    @if($payment->isPending() && $payment->checkout_url)
                        · <a href="{{ $payment->checkout_url }}" target="_blank" rel="noopener noreferrer">Continuar pago</a>
                    @endif
                </div>
            </div>
            @if($payment->admin_note)<p class="account-hint">{{ $payment->admin_note }}</p>@endif
        @endforeach
    </div>
</section>
@endif

<section class="membership-redeem" aria-labelledby="membership-redeem-title">
    <h2 id="membership-redeem-title">Canjear código</h2>
    <p>Introduce el código que te haya dado el equipo o un miembro. Los códigos no distinguen mayúsculas.</p>
    <form class="account-form" method="POST" action="{{ route('account.membership.redeem') }}">
        @csrf
        <div class="membership-redeem__row">
            <div style="flex:1;min-width:200px">
                <label for="membership-code">Código</label>
                <input id="membership-code" name="code" value="{{ old('code') }}" maxlength="64" required autocomplete="off" placeholder="SUPPORTER-2026" @error('code') aria-invalid="true" aria-describedby="membership-code-error" @enderror>
                @include('account.error', ['field' => 'code'])
            </div>
            <button class="series-button series-button--primary" type="submit">Canjear</button>
        </div>
    </form>
</section>

<section aria-labelledby="membership-history-title">
    <div class="section-heading"><h2 id="membership-history-title">Historial</h2></div>
    @if($grants->isEmpty())
        <p class="account-hint">Todavía no hay membresías registradas en esta cuenta.</p>
    @else
        <div class="membership-history">
            @foreach($grants as $grant)
                <div class="membership-history__row">
                    <div>
                        <strong>{{ config('membership.tiers.'.$grant->tier.'.label', $grant->tier) }}</strong>
                        <span class="membership-history__meta">· {{ match ($grant->source) { 'code' => 'Código', 'payment' => 'Pago', 'nowpayments' => 'NOWPayments', default => 'Equipo' } }}</span>
                    </div>
                    <div class="membership-history__meta">
                        {{ $grant->starts_at->translatedFormat('d M Y') }} →
                        {{ $grant->ends_at?->translatedFormat('d M Y') ?? 'sin vencimiento' }}
                    </div>
                </div>
            @endforeach
        </div>
        {{ $grants->links() }}
    @endif
</section>
@endsection
