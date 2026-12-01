<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

/** Invitación y recuperación: el superadmin genera el enlace y la persona define su contraseña. */
class PasswordLinkController extends Controller
{
    public function show(Request $request, string $token): View
    {
        return view('auth.reset', ['token' => $token, 'email' => (string) $request->query('email', '')]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => 'required|string',
            'email' => 'required|email',
            'password' => 'required|string|min:8|max:255|confirmed',
        ]);

        $status = Password::reset($data, function (User $user, string $password) use ($request): void {
            $user->update(['password' => $password]);
            $user->closeSessions();
            $request->attributes->set('audit_user', $user->id);
        });

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => 'El enlace no es válido o ya venció. Pide uno nuevo a tu administrador.'])
                ->withInput($request->only('email'));
        }

        return redirect()->route('login')->with('status', 'Contraseña guardada. Ya puedes iniciar sesión.');
    }
}
