<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Auth\Totp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

/** Segundo paso del inicio de sesión. */
class TwoFactorChallengeController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        return $this->pendingUser($request) ? view('auth.verify') : redirect()->route('login');
    }

    public function verify(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (!$user) {
            return redirect()->route('login');
        }

        $code = (string) $request->validate(['code' => 'required|string|max:32'])['code'];
        $request->attributes->set('audit', $user->email);

        $limiter = "2fa:{$user->id}";
        if (RateLimiter::tooManyAttempts($limiter, 5)) {
            return back()->withErrors(['code' => 'Demasiados intentos. Espera un minuto.']);
        }

        if (!$this->consume($user, preg_replace('/[\s-]+/', '', $code))) {
            RateLimiter::hit($limiter, 60);

            return back()->withErrors(['code' => 'El código no es válido.']);
        }

        RateLimiter::clear($limiter);
        $remember = (bool) $request->session()->pull('2fa')['remember'];
        Auth::login($user, $remember);
        $request->session()->regenerate();

        return redirect()->intended(route($user->is_admin ? 'master.index' : 'home'));
    }

    private function pendingUser(Request $request): ?User
    {
        $pending = $request->session()->get('2fa');
        if (!$pending || $pending['expires'] < now()->timestamp) {
            return null;
        }

        return User::where('is_active', true)->whereNotNull('two_factor_secret')->find($pending['id']);
    }

    /** Acepta el código de la app o un código de recuperación (de un solo uso). */
    private function consume(User $user, string $code): bool
    {
        if (preg_match('/^\d{6}$/', $code)) {
            $step = Totp::verify($user->two_factor_secret, $code, $user->two_factor_last_step);
            if ($step === null) {
                return false;
            }
            $user->forceFill(['two_factor_last_step' => $step])->save();

            return true;
        }

        $codes = $user->two_factor_recovery_codes ?? [];
        $index = array_search(hash('sha256', strtolower($code)), $codes, true);
        if ($index === false) {
            return false;
        }

        unset($codes[$index]);
        $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

        return true;
    }
}
