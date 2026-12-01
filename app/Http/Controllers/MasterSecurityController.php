<?php

namespace App\Http\Controllers;

use App\Services\Auth\Totp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MasterSecurityController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $secret = $uri = null;

        if (!$user->two_factor_secret) {
            // El secreto queda pendiente en la sesión hasta confirmar un código.
            $secret = $request->session()->get('2fa_setup') ?? Totp::secret();
            $request->session()->put('2fa_setup', $secret);
            $uri = 'otpauth://totp/' . rawurlencode("Aisy:{$user->email}") . "?secret={$secret}&issuer=Aisy";
        }

        return view('master.security', compact('user', 'secret', 'uri'));
    }

    public function enable(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => 'required|current_password',
            'code' => 'required|digits:6',
        ]);

        $secret = $request->session()->get('2fa_setup');
        $step = $secret ? Totp::verify($secret, $data['code']) : null;
        if ($step === null) {
            return back()->withErrors(['code' => 'El código no coincide. Revisa que tu teléfono tenga la hora correcta.']);
        }

        $codes = array_map(fn (): string => strtolower(Str::random(10)), range(1, 8));
        $user = $request->user();
        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => array_map(fn (string $c): string => hash('sha256', $c), $codes),
            'two_factor_last_step' => $step,
        ])->save();
        // Las sesiones y cookies anteriores no pasaron por el segundo paso.
        $user->closeSessions($request->session()->getId());
        $request->session()->forget('2fa_setup');

        return back()->with('status', 'Verificación en dos pasos activada.')->with('recovery_codes', $codes);
    }

    public function disable(Request $request): RedirectResponse
    {
        $request->validate(['current_password' => 'required|current_password']);

        $request->user()->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_last_step' => null,
        ])->save();

        return back()->with('status', 'Verificación en dos pasos desactivada.');
    }
}
