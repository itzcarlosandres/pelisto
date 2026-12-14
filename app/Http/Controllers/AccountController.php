<?php

namespace App\Http\Controllers;

use App\Models\MembershipPayment;
use App\Models\Movie;
use App\Models\Series;
use App\Services\AdminNotificationService;
use App\Services\MembershipService;
use App\Services\NowPaymentsService;
use App\Services\RecommendationService;
use Filament\Notifications\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function saved(Request $request): View|RedirectResponse
    {
        $request->validate(['type' => ['nullable', 'in:movie,series']]);
        $entries = $request->user()->savedTitles()->with('media')->when($request->filled('type'), fn ($query) => $query->where('media_type', $request->input('type')))->latest()->orderByDesc('id')->paginate(24)->withQueryString();
        if ($entries->currentPage() > $entries->lastPage()) {
            return redirect()->route('account.list', array_filter(['type' => $request->input('type'), 'page' => $entries->lastPage()]));
        }

        return view('account.list', compact('entries'));
    }

    public function comments(Request $request): View
    {
        $comments = $request->user()->comments()->with('media')->latest()->paginate(15);

        return view('account.comments', compact('comments'));
    }

    public function requests(Request $request): View
    {
        $requests = $request->user()->contentRequests()->with('available')->latest()->paginate(15);

        return view('account.requests', compact('requests'));
    }

    public function recommendations(Request $request, RecommendationService $recommendations): View
    {
        $request->validate(['type' => ['nullable', 'in:movie,series']]);
        $result = $recommendations->for($request->user(), 48);
        $items = $result['items']
            ->when($request->filled('type'), fn ($items) => $items->filter(fn (Movie|Series $item): bool => $request->input('type') === ($item instanceof Movie ? 'movie' : 'series')))
            ->values();
        $perPage = 24;
        $page = LengthAwarePaginator::resolveCurrentPage();
        $entries = new LengthAwarePaginator(
            $items->forPage($page, $perPage)->values(),
            $items->count(),
            $perPage,
            $page,
            ['path' => route('account.recommendations'), 'query' => $request->query()],
        );

        return view('account.recommendations', compact('entries', 'result'));
    }

    public function updateRecommendationPreferences(Request $request, RecommendationService $recommendations): RedirectResponse
    {
        $data = $request->validate(['enabled' => ['required', 'boolean']]);
        $user = $request->user();
        $user->update(['personalized_recommendations' => (bool) $data['enabled']]);
        $recommendations->forget($user);

        return back()->with('status', $user->personalized_recommendations ? 'Las recomendaciones personales están activadas.' : 'Las recomendaciones personales están desactivadas.');
    }

    public function destroyRecommendationHistory(Request $request, RecommendationService $recommendations): RedirectResponse
    {
        $recommendations->clearHistory($request->user());

        return back()->with('status', 'Tu historial privado de recomendaciones se eliminó.');
    }

    public function membership(Request $request): View
    {
        $grants = $request->user()->membershipGrants()->latest('starts_at')->paginate(10);
        $payments = $request->user()->membershipPayments()->latest()->limit(10)->get();

        // Bienvenida única: el primer grant activo que aún no se ha celebrado.
        $celebration = $request->user()->membershipGrants()
            ->active()
            ->whereNull('celebrated_at')
            ->latest('starts_at')
            ->first();

        if ($celebration !== null) {
            $celebration->forceFill(['celebrated_at' => now()])->save();
        }

        $nowpaymentsEnabled = app(NowPaymentsService::class)->isEnabled();

        return view('account.membership', compact('grants', 'payments', 'celebration', 'nowpaymentsEnabled'));
    }

    public function startNowPaymentsCheckout(Request $request, NowPaymentsService $nowPayments): RedirectResponse
    {
        $plans = config('membership.plans', []);

        $data = $request->validate([
            'plan' => ['required', 'string', Rule::in(array_keys($plans))],
        ]);

        if (! $nowPayments->isEnabled()) {
            return back()->withErrors(['plan' => 'NOWPayments no está habilitado en este momento.']);
        }

        $plan = $plans[$data['plan']];

        $payment = $request->user()->membershipPayments()->create([
            'tier' => $plan['tier'],
            'plan_key' => $data['plan'],
            'amount' => $plan['price'],
            'currency' => config('membership.currency', 'USD'),
            'duration_days' => $plan['days'],
            'method' => MembershipPayment::GATEWAY_NOWPAYMENTS,
            'gateway' => MembershipPayment::GATEWAY_NOWPAYMENTS,
            'gateway_status' => 'creating',
            'status' => MembershipPayment::STATUS_PENDING,
        ]);

        try {
            $invoice = $nowPayments->createInvoice(
                $payment,
                route('account.membership', ['payment' => 'success']),
                route('account.membership', ['payment' => 'cancelled']),
                route('webhooks.nowpayments'),
            );

            $payment->forceFill([
                'external_id' => $invoice['id'],
                'checkout_url' => $invoice['invoice_url'],
                'gateway_status' => 'waiting',
                'reference' => $invoice['id'],
            ])->save();

            return redirect()->away($invoice['invoice_url']);
        } catch (\Throwable $e) {
            $payment->forceFill([
                'status' => MembershipPayment::STATUS_REJECTED,
                'gateway_status' => 'error',
                'admin_note' => $e->getMessage(),
            ])->save();

            return back()->withErrors(['plan' => 'No se pudo iniciar el pago con NOWPayments: '.$e->getMessage()]);
        }
    }

    public function storeMembershipPayment(Request $request): RedirectResponse
    {
        $plans = config('membership.plans', []);
        $methods = config('membership.payment_methods', []);

        $data = $request->validate([
            'plan' => ['required', 'string', Rule::in(array_keys($plans))],
            'method' => ['required', 'string', Rule::in(array_keys($methods))],
            'reference' => ['nullable', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:500'],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);

        $plan = $plans[$data['plan']];

        $payment = $request->user()->membershipPayments()->create([
            'tier' => $plan['tier'],
            'plan_key' => $data['plan'],
            'amount' => $plan['price'],
            'currency' => config('membership.currency', 'USD'),
            'duration_days' => $plan['days'],
            'method' => $data['method'],
            'reference' => $data['reference'] ?? null,
            'note' => $data['note'] ?? null,
            'proof_path' => $request->hasFile('proof') ? $request->file('proof')->store('membership/proofs', 'public') : null,
            'status' => MembershipPayment::STATUS_PENDING,
        ]);

        AdminNotificationService::sendToAdmins(
            Notification::make()
                ->title('Nueva solicitud de membresía')
                ->body($request->user()->name.' envió un pago de '.$payment->formattedAmount().' ('.$payment->planLabel().')')
                ->warning()
        );

        return back()->with('status', 'Solicitud enviada. Activaremos tu membresía cuando el equipo confirme el pago.');
    }

    public function redeemMembership(Request $request, MembershipService $memberships): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:64'],
        ]);

        $grant = $memberships->redeem($request->user(), $data['code']);
        $label = config('membership.tiers.'.$grant->tier.'.label', $grant->tier);

        AdminNotificationService::sendToAdmins(
            Notification::make()
                ->title('Código de membresía canjeado')
                ->body($request->user()->name.' activó «'.$label.'» con el código '.$grant->reference)
                ->success()
        );

        return back()->with('status', "Membresía activada: {$label}.");
    }

    public function updateAvatar(Request $request): RedirectResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ]);

        $user = $request->user();
        $oldPath = $user->avatar_path;
        $path = $request->file('avatar')->store('avatars', 'public');

        $user->update(['avatar_path' => $path]);

        if (is_string($oldPath) && $oldPath !== '' && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        return back()->with('status', 'Foto de perfil actualizada.');
    }
}
