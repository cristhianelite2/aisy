<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Entrar como otro usuario para darle soporte, y volver. */
class SupportController extends Controller
{
    public function enter(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is_admin || !$user->is_active, 403, 'Solo puedes entrar como un usuario activo que no sea superadmin.');

        $request->attributes->set('audit', $user->email);
        $request->session()->put('impersonator_id', $request->user()->id);
        Auth::login($user);

        $business = $user->businesses()->first();

        return $business
            ? redirect()->route('business.admin', ['slug' => $business->slug])
            : redirect()->route('home');
    }

    public function leave(Request $request): RedirectResponse
    {
        $id = $request->session()->pull('impersonator_id');
        abort_unless($id, 403);

        $admin = User::where('is_admin', true)->where('is_active', true)->find($id);
        if (!$admin) {
            Auth::logout();
            $request->session()->invalidate();

            return redirect()->route('login');
        }

        $request->attributes->set('audit', $request->user()->email);
        Auth::login($admin);

        return redirect()->route('master.users');
    }
}
