<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterAccountRequest;
use App\Models\Movie;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AccountAuthController extends Controller
{
    public function login(Request $request): View
    {
        $return = $request->input('return');
        if (is_string($return) && preg_match('#^/(?:pelicula|serie)/[a-zA-Z0-9_-]+$#D', $return)) {
            $request->session()->put('url.intended', url($return));
        }

        return view('account.auth', ['mode' => 'login', 'posters' => $this->posters()]);
    }

    public function register(): View
    {
        return view('account.auth', ['mode' => 'register', 'posters' => $this->posters()]);
    }

    public function store(RegisterAccountRequest $request): RedirectResponse
    {
        $user = User::create([...$request->safe()->only(['name', 'email', 'password']), 'is_admin' => false]);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('account.list'))->with('status', 'Tu cuenta está lista. Empieza a guardar tus títulos.');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255'], 'password' => ['required', 'string', 'max:128']]);
        $data['email'] = mb_strtolower(trim($data['email']));
        if (! Auth::attempt($data, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'El correo o la contraseña no son correctos.'])->onlyInput('email');
        }
        $request->session()->regenerate();

        return redirect()->intended(route('account.list'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function forgot(): View
    {
        return view('account.auth', ['mode' => 'forgot', 'posters' => $this->posters()]);
    }

    public function sendReset(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        try {
            Password::sendResetLink(['email' => mb_strtolower(trim($data['email']))]);
        } catch (\Throwable $exception) {
            report($exception);

            return back()->withInput()->withErrors(['email' => 'No pudimos procesar la recuperación. Vuelve a intentarlo.']);
        }

        return back()->with('status', 'Si ese correo tiene una cuenta, recibirás las instrucciones de recuperación.');
    }

    public function reset(string $token, Request $request): View
    {
        return view('account.auth', ['mode' => 'reset', 'token' => $token, 'email' => $request->query('email', ''), 'posters' => $this->posters()]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'token' => ['required', 'string'], 'password' => ['required', 'string', 'min:12', 'max:128', 'confirmed']]);
        $data['email'] = mb_strtolower(trim($data['email']));
        $status = Password::reset($data, function (User $user, string $password): void {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', 'Contraseña actualizada. Ya puedes acceder.')
            : back()->withInput($request->only('email'))->withErrors(['email' => 'El enlace no es válido o ha caducado. Solicita uno nuevo.']);
    }

    /**
     * Pósteres públicos para el fondo animado de las pantallas de acceso.
     *
     * @return array<int, string>
     */
    private function posters(): array
    {
        return Movie::query()
            ->where('status', 'published')
            ->whereNotNull('poster_path')
            ->where('poster_path', '!=', '')
            ->latest('id')
            ->limit(18)
            ->get()
            ->map(fn (Movie $movie): string => $movie->poster_url)
            ->all();
    }
}
