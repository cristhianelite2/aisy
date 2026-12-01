<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class SuperAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Nunca tocar el Odoo real ni servicios externos.
        config(['aisy.odoo.url' => 'http://odoo.test']);
        Http::preventStrayRequests();
        Process::fake();
    }

    public function test_only_the_superadmin_reaches_master_sections(): void
    {
        $user = User::factory()->create();

        foreach (['/admin', '/admin/usuarios', '/admin/crm', '/admin/prospectos'] as $url) {
            $this->actingAs($user)->get($url)->assertForbidden();
        }

        $this->actingAs($user)->post('/admin/usuarios', [])->assertForbidden();
    }

    public function test_superadmin_manages_accounts(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->post('/admin/usuarios', [
            'name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'secreto-123', 'is_admin' => true,
        ])->assertSessionHasNoErrors();

        $ana = User::where('email', 'ana@example.com')->firstOrFail();
        $this->assertFalse((bool) $ana->is_admin);

        $business = Business::factory()->create(['user_id' => null]);
        $this->actingAs($ana)->get("/{$business->slug}/admin")->assertForbidden();
        $this->actingAs($admin)->patch("/admin/negocios/{$business->id}/propietario", ['user_id' => $ana->id]);
        $this->assertSame($ana->id, $business->fresh()->user_id);

        $this->actingAs($admin)->get('/admin/usuarios')->assertOk()->assertSee('ana@example.com');
        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('ana@example.com');
        $this->actingAs($admin)->post("/admin/usuarios/{$admin->id}/estado")->assertForbidden();
        $this->actingAs($admin)->post("/admin/usuarios/{$ana->id}/estado");
        $this->post('/logout');

        $this->post('/login', ['email' => 'ana@example.com', 'password' => 'secreto-123'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect('/admin');
    }

    public function test_public_onboarding_cannot_take_over_an_existing_account(): void
    {
        User::factory()->create(['email' => '5215500000000@aisy.local']);

        $this->post('/nuevo', [
            'owner_name' => 'Intruso', 'owner_phone' => '52 1 55 0000 0000', 'name' => 'Otro', 'branch' => 'tienda',
        ])->assertSessionHasErrors('owner_phone');

        $this->assertGuest();
        $this->assertDatabaseCount('businesses', 0);
    }
}
