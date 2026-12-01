@extends('layouts.master')

@section('title', 'Usuarios — Superadmin Aisy')
@section('heading', 'Usuarios y cuentas')
@section('subtitle', $users->count() . ' cuentas · ' . $users->where('is_admin', true)->count() . ' superadmin')

@section('page')
<details class="card" @if($errors->any()) open @endif>
    <summary class="flex cursor-pointer items-center justify-between p-5">
        <span class="font-extrabold">Nuevo usuario</span>
        <span class="btn btn-primary">+ Agregar</span>
    </summary>
    <form action="{{ route('master.users.store') }}" method="POST" class="grid gap-4 border-t border-slate-200 p-5 sm:grid-cols-3">
        @csrf
        <label class="field">Nombre <input name="name" value="{{ old('name') }}" required maxlength="120" class="input"></label>
        <label class="field">Correo <input name="email" type="email" value="{{ old('email') }}" required class="input"></label>
        <label class="field">Contraseña (vacía = invitar) <input name="password" type="password" minlength="8" autocomplete="new-password" class="input"></label>
        <label class="flex items-center gap-2 text-sm font-semibold sm:col-span-3">
            <input type="checkbox" name="superadmin" value="1" @checked(old('superadmin')) class="h-4 w-4 accent-indigo-600"> Hacerlo superadmin
        </label>
        <label class="field sm:col-span-2">Tu contraseña (solo para crear un superadmin) <input name="current_password" type="password" autocomplete="current-password" class="input"></label>
        <button type="submit" class="btn btn-primary self-end">Crear usuario</button>
    </form>
</details>

<ul class="card divide-y divide-slate-100">
    @foreach($users as $user)
        <li class="p-4 sm:p-5">
            <div class="flex flex-wrap items-center gap-3">
                <span class="avatar {{ $user->is_admin ? 'bg-indigo-600' : ($user->is_active ? 'bg-slate-400' : 'bg-rose-400') }}" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-bold text-slate-900">{{ $user->name }}</span>
                        @if($user->is_admin)<span class="badge badge-info">Superadmin</span>@endif
                        @if(!$user->is_active)<span class="badge badge-bad">Suspendida</span>@endif
                        @if($user->two_factor_secret)<span class="badge badge-ok">Dos pasos</span>@endif
                    </div>
                    <div class="truncate text-xs text-slate-500">{{ $user->email }} · {{ $user->businesses_count }} negocio(s)</div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <form action="{{ route('master.users.link', $user) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-soft">Enlace de contraseña</button>
                    </form>
                    @unless($user->is_admin)
                        @if($user->is_active)
                            <form action="{{ route('master.users.impersonate', $user) }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn-warn">Entrar como</button>
                            </form>
                        @endif
                        <form action="{{ route('master.users.toggle', $user) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn {{ $user->is_active ? 'btn-danger' : 'btn-success' }}">{{ $user->is_active ? 'Suspender' : 'Reactivar' }}</button>
                        </form>
                    @endunless
                </div>
            </div>
            <details class="mt-3">
                <summary class="inline-block cursor-pointer text-xs font-bold text-indigo-700 hover:underline">Gestionar cuenta</summary>
                <div class="mt-3 space-y-4 rounded-xl bg-slate-50 p-4">
                    <form action="{{ route('master.users.update', $user) }}" method="POST" class="grid gap-3 sm:grid-cols-4">
                        @csrf @method('PATCH')
                        <label class="field">Nombre <input name="name" value="{{ $user->name }}" required maxlength="120" class="input"></label>
                        <label class="field">Correo <input name="email" type="email" value="{{ $user->email }}" required class="input"></label>
                        <label class="field">Nueva contraseña (opcional) <input name="password" type="password" minlength="8" autocomplete="new-password" class="input"></label>
                        <button type="submit" class="btn btn-primary self-end">Guardar</button>
                    </form>
                    @unless($user->is(auth()->user()))
                        <form action="{{ route('master.users.role', $user) }}" method="POST" class="grid gap-3 border-t border-slate-200 pt-4 sm:grid-cols-4">
                            @csrf
                            <label class="field sm:col-span-3">Confirma con tu contraseña <input name="current_password" type="password" required autocomplete="current-password" class="input"></label>
                            <button type="submit" class="btn self-end {{ $user->is_admin ? 'btn-danger' : 'btn-soft' }}">{{ $user->is_admin ? 'Quitar superadmin' : 'Hacer superadmin' }}</button>
                        </form>
                    @endunless
                </div>
            </details>
        </li>
    @endforeach
</ul>
@endsection
