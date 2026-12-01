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

        foreach (['/maestro', '/maestro/usuarios', '/maestro/crm', '/maestro/prospectos'] as $url) {
            $this->actingAs($user)->get($url)->assertForbidden();
        }

        $this->actingAs($user)->post('/maestro/usuarios', [])->assertForbidden();
    }

    public function test_superadmin_manages_accounts(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->post('/maestro/usuarios', [
            'name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'secreto-123', 'is_admin' => true,
        ])->assertSessionHasNoErrors();

        $ana = User::where('email', 'ana@example.com')->firstOrFail();
        $this->assertFalse((bool) $ana->is_admin);

        $business = Business::factory()->create(['user_id' => null]);
        $this->actingAs($ana)->get("/{$business->slug}/admin")->assertForbidden();
        $this->actingAs($admin)->patch("/maestro/negocios/{$business->id}/propietario", ['user_id' => $ana->id]);
        $this->assertSame($ana->id, $business->fresh()->user_id);

        $this->actingAs($admin)->get('/maestro/usuarios')->assertOk()->assertSee('ana@example.com');
        $this->actingAs($admin)->get('/maestro')->assertOk()->assertSee('ana@example.com');
        $this->actingAs($admin)->post("/maestro/usuarios/{$admin->id}/estado")->assertForbidden();
        $this->actingAs($admin)->post("/maestro/usuarios/{$ana->id}/estado");
        $this->post('/logout');

        $this->post('/login', ['email' => 'ana@example.com', 'password' => 'secreto-123'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect('/maestro');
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

    public function test_prospect_search_falls_back_to_the_second_map_server(): void
    {
        config(['aisy.overpass_urls' => ['http://uno.test', 'http://dos.test']]);
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([['lat' => '19.4', 'lon' => '-99.1']]),
            'uno.test*' => Http::response('', 502),
            'dos.test*' => Http::response(['elements' => [['type' => 'node', 'id' => 1, 'tags' => ['name' => 'Respaldo']]]]),
        ]);

        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get('/maestro/prospectos?giro=tienda&zona=Centro')
            ->assertOk()->assertSee('Respaldo');
    }

    public function test_prospects_are_searched_and_saved_to_the_odoo_crm(): void
    {
        $created = [];

        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([['lat' => '19.4', 'lon' => '-99.1']]),
            'overpass-api.de/*' => Http::response(['elements' => [[
                'type' => 'node', 'id' => 7,
                'tags' => ['name' => 'Salón Prueba', 'phone' => '5550000000', 'website' => 'javascript:alert(1)'],
            ]]]),
            'odoo.test/*' => function ($request) use (&$created) {
                $params = $request['params'];
                if ($params['service'] === 'common') {
                    return Http::response(['result' => 1]);
                }
                [, , , $model, $method, $args] = $params['args'];
                if ($method === 'create') {
                    $created[] = $args[0];

                    return Http::response(['result' => 10]);
                }

                return Http::response(['result' => match (true) {
                    $model === 'crm.stage' => [['id' => 1, 'name' => 'Nuevo']],
                    ($args[0][0][0] ?? '') === 'referred' => [],
                    default => [['id' => 10, 'name' => 'Salón Prueba', 'stage_id' => [1, 'Nuevo'], 'expected_revenue' => 0]],
                }]);
            },
        ]);

        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $this->get('/maestro/prospectos?giro=estetica&zona=Roma+Norte')
            ->assertOk()->assertSee('Salón Prueba')->assertDontSee('javascript:alert', false);

        $this->post('/maestro/prospectos', ['ref' => 'osm:node/7', 'name' => 'Salón Prueba', 'phone' => '5550000000'])
            ->assertSessionHas('status');

        $this->assertSame('osm:node/7', $created[0]['referred']);
        $this->assertSame('opportunity', $created[0]['type']);

        $this->get('/maestro/crm')->assertOk()->assertSee('Nuevo (1)')->assertSee('Salón Prueba');
    }
}
