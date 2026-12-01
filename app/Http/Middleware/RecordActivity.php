<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/** Bitácora: toda acción que cambia algo, de cualquier usuario con sesión. Nunca guarda el contenido enviado. */
class RecordActivity
{
    private const LABELS = [
        'login.submit' => 'Inició sesión',
        'login.verify.submit' => 'Inició sesión con verificación en dos pasos',
        'logout' => 'Cerró sesión',
        'password.update' => 'Definió su contraseña con un enlace',
        'onboarding.store' => 'Registró un negocio',
        'support.leave' => 'Salió del modo soporte',
        'master.users.store' => 'Creó un usuario',
        'master.users.update' => 'Editó una cuenta',
        'master.users.toggle' => 'Cambió el estado de una cuenta',
        'master.users.role' => 'Cambió un rol de superadmin',
        'master.users.link' => 'Generó un enlace de acceso',
        'master.users.impersonate' => 'Entró como usuario para dar soporte',
        'master.businesses.owner' => 'Cambió el propietario de un negocio',
        'master.businesses.toggle' => 'Cambió el estado de un negocio',
        'master.businesses.features' => 'Cambió los módulos de un negocio',
        'master.billing.plan' => 'Actualizó un plan',
        'master.billing.payments.store' => 'Registró un cobro',
        'master.billing.payments.paid' => 'Marcó un cobro como pagado',
        'master.billing.payments.destroy' => 'Anuló un cobro',
        'master.crm.store' => 'Creó una oportunidad en el CRM',
        'master.crm.move' => 'Movió una oportunidad',
        'master.crm.lose' => 'Marcó una oportunidad como perdida',
        'master.prospects.import' => 'Importó prospectos',
        'master.prospects.sent' => 'Registró un mensaje a un prospecto',
        'master.prospects.stage' => 'Cambió la etapa de un prospecto',
        'master.prospects.reanalyze' => 'Reanalizó el sitio de un prospecto',
        'master.security.enable' => 'Activó la verificación en dos pasos',
        'master.security.disable' => 'Desactivó la verificación en dos pasos',
        'business.admin.toggle' => 'Cambió un módulo desde el panel del negocio',
        'business.admin.assistant' => 'Usó el asistente',
        'business.admin.dead_times' => 'Analizó tiempos muertos',
        'business.admin.catalog' => 'Agregó al catálogo',
        'business.admin.catalog.update' => 'Editó el catálogo',
        'business.admin.catalog.delete' => 'Eliminó del catálogo',
        'business.admin.op_status' => 'Cambió el estado de una operación',
        'business.admin.appointments' => 'Creó una cita',
        'business.admin.pos_sale' => 'Registró una venta',
        'business.admin.promotions' => 'Creó una promoción',
        'business.admin.landing_config' => 'Editó la página del negocio',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        // Antes de la acción: al salir o cambiar de cuenta, la sesión ya no dice quién la pidió.
        $before = $request->user();
        $impersonator = $request->session()->get('impersonator_id');

        $response = $next($request);

        if (!$request->isMethodSafe()) {
            try {
                $this->record($request, $response, $before?->getKey(), $impersonator);
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $response;
    }

    private function record(Request $request, Response $response, ?int $actor, ?int $impersonator): void
    {
        $route = $request->route()?->getName();
        if (!$route || $route === 'business.landing.event' || $response->getStatusCode() >= 400) {
            return;
        }

        $failed = $response->isRedirection() && $request->session()->has('errors');
        $actor ??= $request->user()?->getKey() ?? $request->attributes->get('audit_user');
        $isLogin = in_array($route, ['login.submit', 'login.verify.submit'], true);

        if ($failed) {
            if (!$isLogin) {
                return;
            }
            $label = 'Intento de acceso fallido';
        } elseif (!$actor) {
            return;
        } else {
            $label = self::LABELS[$route] ?? $route;
        }

        $detail = $request->attributes->get('audit') ?? $this->subject($request);
        if ($failed && $detail === '') {
            $detail = (string) $request->input('email', '');
        }

        AuditLog::create([
            'user_id' => $actor,
            'impersonator_id' => $impersonator,
            'action' => $failed ? 'login.failed' : $route,
            'description' => Str::limit(trim("{$label}. {$detail}"), 490),
            'ip' => $request->ip(),
        ]);
    }

    private function subject(Request $request): string
    {
        return collect($request->route()->parameters())
            ->except('token')
            ->map(fn (mixed $value): string => match (true) {
                $value instanceof Model => (string) ($value->email ?? $value->name ?? $value->concept ?? $value->getKey()),
                default => (string) $value,
            })
            ->implode(' · ');
    }
}
