<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\Payment;
use App\Models\User;
use App\Services\Auth\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class SuperAdminToolsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config(['aisy.odoo.url' => 'http://odoo.test', 'aisy.postgres.port' => 1]);
        Http::preventStrayRequests();
        Http::fake(['*' => Http::response('', 503)]);
        Process::fake();
        $this->admin = User::factory()->create(['is_admin' => true]);
    }

    public function test_more_superadmins_can_be_created_but_not_without_the_password(): void
    {
        $ana = User::factory()->create();

        $this->actingAs($ana)->post("/maestro/usuarios/{$ana->id}/rol", ['current_password' => 'password'])->assertForbidden();
        $this->actingAs($this->admin)->post("/maestro/usuarios/{$ana->id}/rol", ['current_password' => 'mala'])
            ->assertSessionHasErrors('current_password');
        $this->assertFalse($ana->fresh()->is_admin);

        $this->post("/maestro/usuarios/{$ana->id}/rol", ['current_password' => 'password']);
        $this->assertTrue($ana->fresh()->is_admin);
        $this->post("/maestro/usuarios/{$this->admin->id}/rol", ['current_password' => 'password'])->assertForbidden();
        $this->post("/maestro/usuarios/{$ana->id}/rol", ['current_password' => 'password']);
        $this->assertFalse($ana->fresh()->is_admin);

        $new = ['name' => 'Beto', 'email' => 'beto@example.com', 'superadmin' => '1'];
        $this->post('/maestro/usuarios', $new)->assertSessionHasErrors('current_password');
        $this->post('/maestro/usuarios', $new + ['current_password' => 'password'])->assertSessionHas('link');
        $this->assertTrue(User::where('email', 'beto@example.com')->firstOrFail()->is_admin);

        $this->get('/maestro/usuarios')->assertOk()->assertSee('Quitar superadmin');
    }

    public function test_support_mode_enters_logs_and_returns(): void
    {
        $owner = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $owner->id]);
        $other = User::factory()->create(['is_admin' => true]);

        $this->actingAs($this->admin)->post("/maestro/usuarios/{$other->id}/entrar")->assertForbidden();
        $this->post("/maestro/usuarios/{$owner->id}/entrar")->assertRedirect("/{$business->slug}/admin");
        $this->assertAuthenticatedAs($owner);
        $this->get('/maestro')->assertForbidden();
        $this->get("/{$business->slug}/admin")->assertOk()->assertSee('Modo soporte');
        $this->postJson("/{$business->slug}/admin/features/toggle", ['feature' => 'promociones'])->assertOk();

        $this->post('/soporte/salir')->assertRedirect('/maestro/usuarios');
        $this->assertAuthenticatedAs($this->admin);
        $this->post('/soporte/salir')->assertForbidden();

        $this->assertDatabaseHas('audit_logs', ['action' => 'master.users.impersonate', 'user_id' => $this->admin->id]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'business.admin.toggle', 'user_id' => $owner->id, 'impersonator_id' => $this->admin->id,
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'support.leave', 'impersonator_id' => $this->admin->id]);
        $this->get('/maestro/bitacora')->assertOk()->assertSee('Entró como usuario');
    }

    public function test_invitation_link_sets_the_password_once(): void
    {
        $this->actingAs($this->admin)->post('/maestro/usuarios', ['name' => 'Ana', 'email' => 'ana@example.com']);
        $link = session('link');
        $this->post('/logout');

        $token = basename(parse_url($link, PHP_URL_PATH));
        $this->get($link)->assertOk()->assertSee('ana@example.com');
        $form = ['token' => $token, 'email' => 'ana@example.com', 'password' => 'secreto-123', 'password_confirmation' => 'secreto-123'];
        $this->post('/restablecer', $form)->assertRedirect('/login');
        $this->post('/restablecer', $form)->assertSessionHasErrors('email');

        $this->post('/login', ['email' => 'ana@example.com', 'password' => 'secreto-123'])->assertSessionHasNoErrors();
        $this->assertAuthenticated();
        $this->assertSame(0, AuditLog::where('description', 'like', "%{$token}%")->count());
    }

    public function test_a_suspended_business_goes_offline_everywhere(): void
    {
        $owner = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $owner->id, 'name' => 'Negocio Apagado']);

        $this->actingAs($this->admin)->post("/maestro/negocios/{$business->id}/estado");
        $this->assertFalse($business->fresh()->is_active);
        $this->get("/{$business->slug}/admin")->assertOk();
        $this->post('/logout');

        $this->get("/{$business->slug}")->assertStatus(503)->assertSee('no está disponible');
        $this->postJson("/{$business->slug}/event")->assertStatus(503);
        $this->post("/{$business->slug}/action")->assertStatus(503);
        $this->postJson("/api/webhooks/whatsapp/{$business->slug}", ['text' => 'hola'])->assertStatus(503);
        $this->get("/nuevo/{$business->slug}/progreso")->assertStatus(503);
        $this->get('/')->assertOk()->assertDontSee('Negocio Apagado');
        $this->actingAs($owner)->get("/{$business->slug}/admin")->assertStatus(503);

        $this->actingAs($this->admin)->post("/maestro/negocios/{$business->id}/estado");
        $this->actingAs($owner)->get("/{$business->slug}/admin")->assertOk();
    }

    public function test_plans_payments_and_modules(): void
    {
        $business = Business::factory()->create(['branch' => 'estetica']);
        $this->actingAs($this->admin);

        $this->patch("/maestro/cobros/negocios/{$business->id}", [
            'plan_name' => 'Pro', 'plan_price' => '499', 'plan_expires_at' => now()->subDay()->toDateString(),
        ])->assertSessionHasNoErrors();
        $this->post('/maestro/cobros/pagos', [
            'business_id' => $business->id, 'concept' => 'Mensualidad', 'amount' => '499', 'due_date' => now()->toDateString(),
        ])->assertSessionHasNoErrors();
        $this->get('/maestro/cobros')->assertOk()->assertSee('Plan vencido')->assertSee('Mensualidad')->assertSee('$499.00');

        $payment = Payment::firstOrFail();
        $this->post("/maestro/cobros/pagos/{$payment->id}/pagado");
        $this->assertNotNull($payment->fresh()->paid_at);
        $this->delete("/maestro/cobros/pagos/{$payment->id}")->assertForbidden();

        $this->patch("/maestro/negocios/{$business->id}/modulos", ['features' => ['agenda']]);
        $this->assertTrue($business->fresh()->isFeatureEnabled('agenda'));
        $this->assertFalse($business->fresh()->isFeatureEnabled('promociones'));
        $this->patch("/maestro/negocios/{$business->id}/modulos", ['features' => ['inventado']])->assertSessionHasErrors();
        $this->get('/maestro')->assertOk()->assertSee('Guardar módulos');
    }

    public function test_status_page_raises_alerts_and_failed_logins_are_logged(): void
    {
        $this->actingAs($this->admin)->get('/maestro/servicios?revisar=1')
            ->assertOk()->assertSee('Servicios caídos: Odoo, PostgreSQL, WhatsApp, Túnel público');
        $this->post('/logout');

        $this->post('/login', ['email' => $this->admin->email, 'password' => 'clave-mala']);
        $log = AuditLog::where('action', 'login.failed')->firstOrFail();
        $this->assertStringContainsString($this->admin->email, $log->description);
        $this->assertStringNotContainsString('clave-mala', $log->description);
    }

    public function test_totp_matches_the_rfc_reference_value(): void
    {
        $this->assertSame('287082', Totp::code('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', 1));
    }

    public function test_two_factor_protects_the_login(): void
    {
        $this->freezeTime();
        $this->actingAs($this->admin)->get('/maestro/seguridad')->assertOk();
        $secret = session('2fa_setup');
        $code = Totp::code($secret, intdiv(now()->timestamp, 30));

        $this->post('/maestro/seguridad', ['code' => $code, 'current_password' => 'password'])->assertSessionHas('recovery_codes');
        $recovery = session('recovery_codes')[0];
        $this->assertNotSame($secret, $this->admin->fresh()->getRawOriginal('two_factor_secret'));
        $this->post('/logout');

        $login = ['email' => $this->admin->email, 'password' => 'password'];
        $this->post('/login', $login)->assertRedirect('/login/verificar');
        $this->assertGuest();
        $this->get('/maestro')->assertRedirect('/login');
        // El código usado al activar ya no sirve.
        $this->post('/login/verificar', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();

        $this->travel(60)->seconds();
        $this->post('/login', $login);
        $this->post('/login/verificar', ['code' => Totp::code($secret, intdiv(now()->timestamp, 30))])
            ->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($this->admin);
        $this->post('/logout');

        $this->post('/login', $login);
        $this->post('/login/verificar', ['code' => $recovery])->assertSessionHasNoErrors();
        $this->assertAuthenticated();
        $this->post('/logout');

        $this->post('/login', $login);
        $this->post('/login/verificar', ['code' => $recovery])->assertSessionHasErrors('code');
        $this->assertGuest();

        // Tras 5 fallos, ni un código válido entra. Se quita el límite por IP para probar el límite por cuenta.
        $this->withoutMiddleware(ThrottleRequests::class);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login/verificar', ['code' => 'zzzzzzzzzz']);
        }
        $this->travel(30)->seconds();
        $this->post('/login/verificar', ['code' => Totp::code($secret, intdiv(now()->timestamp, 30))])
            ->assertSessionHasErrors(['code' => 'Demasiados intentos. Espera un minuto.']);
        $this->assertGuest();

        $this->artisan('aisy:2fa-off', ['email' => $this->admin->email])->assertSuccessful();
        $this->assertNull($this->admin->fresh()->two_factor_secret);
    }
}
