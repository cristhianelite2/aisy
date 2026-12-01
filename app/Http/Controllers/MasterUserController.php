<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MasterUserController extends Controller
{
    public function index(): View
    {
        $users = User::withCount('businesses')->orderByDesc('is_admin')->orderBy('name')->get();

        return view('master.users', compact('users'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'nullable|string|min:8|max:255',
            'superadmin' => 'nullable|boolean',
            // Dar poder total exige volver a identificarse.
            'current_password' => $request->boolean('superadmin') ? 'required|current_password' : 'nullable',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'] ?? Str::random(40),
        ]);

        if ($request->boolean('superadmin')) {
            $user->forceFill(['is_admin' => true])->save();
        }

        $request->attributes->set('audit', $user->email . ($user->is_admin ? ' (superadmin)' : ''));
        $response = back()->with('status', 'Usuario creado.');

        return empty($data['password']) ? $response->with('link', $this->link($user)) : $response;
    }

    public function setRole(Request $request, User $user): RedirectResponse
    {
        // Nadie se quita el rol a sí mismo: así siempre queda al menos un superadmin.
        abort_if($user->is($request->user()), 403, 'No puedes cambiar tu propio rol.');
        $request->validate(['current_password' => 'required|current_password']);

        $user->forceFill(['is_admin' => !$user->is_admin, 'is_active' => true])->save();

        if (!$user->is_admin) {
            $user->closeSessions();
        }

        $message = $user->is_admin ? 'ahora es superadmin' : 'ya no es superadmin';
        $request->attributes->set('audit', "{$user->email} {$message}");

        return back()->with('status', "{$user->email} {$message}.");
    }

    public function accessLink(User $user): RedirectResponse
    {
        return back()->with('status', 'Enlace generado.')->with('link', $this->link($user));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => 'nullable|string|min:8|max:255',
        ]);

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        if (isset($data['password'])) {
            $user->closeSessions($request->session()->getId());
        }

        return back()->with('status', 'Cuenta actualizada.');
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is_admin, 403, 'El superadmin no se puede suspender.');

        $user->forceFill(['is_active' => !$user->is_active])->save();

        if (!$user->is_active) {
            $user->closeSessions();
        }

        $request->attributes->set('audit', $user->email . ($user->is_active ? ' reactivada' : ' suspendida'));

        return back()->with('status', $user->is_active ? 'Cuenta reactivada.' : 'Cuenta suspendida.');
    }

    public function assignOwner(Request $request, Business $business): RedirectResponse
    {
        $business->update($request->validate(['user_id' => 'required|integer|exists:users,id']));

        return back()->with('status', "Propietario de {$business->name} actualizado.");
    }

    private function link(User $user): string
    {
        return route('password.reset', ['token' => Password::createToken($user), 'email' => $user->email]);
    }
}
