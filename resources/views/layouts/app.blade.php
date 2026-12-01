<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Aisy — Tu negocio en piloto automático')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    @stack('head')
</head>
<body class="bg-slate-50 text-slate-900 antialiased min-h-screen">
    @if(session()->has('impersonator_id'))
        <div role="status" class="sticky top-0 z-[2000] bg-amber-400 text-slate-900 text-sm font-bold px-4 py-2 flex flex-wrap items-center justify-center gap-3">
            <span>Modo soporte: estás como {{ auth()->user()?->email }}</span>
            <form action="{{ route('support.leave') }}" method="POST">
                @csrf
                <button type="submit" class="px-3 py-1 rounded-lg bg-slate-900 text-white text-xs cursor-pointer">Volver a mi cuenta</button>
            </form>
        </div>
    @endif
    @yield('content')
    @stack('scripts')
</body>
</html>
