<?php

namespace Tests\Feature;

use App\Http\Controllers\MasterProspectController;
use App\Models\Prospect;
use App\Models\User;
use App\Services\Prospecting\WebsiteAuditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ProspectPipelineTest extends TestCase
{
    use RefreshDatabase;

    private array $odooCreated = [];

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'aisy.odoo.url' => 'http://odoo.test',
            'aisy.prospecting.import_token' => 'secreto-de-prueba',
            'aisy.prospecting.daily_limit' => 2,
        ]);
        Process::fake();
        Http::preventStrayRequests();

        // DNS falso: interno.mx apunta a la red local y debe bloquearse.
        $this->app->instance(WebsiteAuditService::class, new class extends WebsiteAuditService {
            protected function resolve(string $host): array
            {
                return $host === 'interno.mx' ? ['127.0.0.1'] : ['93.184.216.34'];
            }
        });

        Http::fake(function (Request $request) {
            $host = parse_url($request->url(), PHP_URL_HOST);

            if ($host === 'odoo.test') {
                $params = $request['params'];
                if ($params['service'] === 'object' && ($params['args'][4] ?? null) === 'create') {
                    $this->odooCreated[] = $params['args'][5][0];
                }

                return Http::response(['result' => $params['service'] === 'common' ? 1 : []]);
            }

            return match ($host) {
                'aurora.mx' => Http::response('', 301, ['Location' => 'https://www.aurora.mx/']),
                'www.aurora.mx' => Http::response(<<<'HTML'
                    <html><head><title>Estética Aurora</title><meta name="viewport" content="width=device-width"></head>
                    <body><a href="mailto:hola@aurora.mx">Correo</a><a href="tel:+52 55 1234 5678">Llamar</a>
                    <a href="https://instagram.com/aurora">IG</a><a href="/contacto">Contacto</a></body></html>
                    HTML),
                'lumen.mx' => Http::response('<html><head><title>Lumen</title></head><body><a href="https://wa.me/525598765432">WhatsApp</a><a href="/reservar">Reservar cita</a></body></html>'),
                default => Http::response('', 500),
            };
        });
    }

    private function import(array $negocios): TestResponse
    {
        return $this->withToken('secreto-de-prueba')->postJson('/api/prospectos', [
            'municipio' => 'Ecatepec', 'giro' => 'estetica', 'negocios' => $negocios,
        ]);
    }

    public function test_import_needs_the_token_skips_duplicates_and_analyzes_each_site(): void
    {
        $this->postJson('/api/prospectos', ['municipio' => 'Ecatepec'])->assertUnauthorized();
        $this->withToken('otro')->postJson('/api/prospectos', ['municipio' => 'Ecatepec'])->assertUnauthorized();

        $this->import([
            ['nombre' => 'Estética Aurora', 'sitio_web' => 'aurora.mx', 'telefono' => '55 1111 2222', 'calificacion' => 4.8, 'resenas' => 50,
                'maps_url' => 'https://www.google.com/maps/place/Aurora/@19.6,-99.0,17z/data=!4m6!3m5!1s0x85d1f1:0xabc123!8m2'],
            ['nombre' => 'Salón Lumen', 'sitio_web' => 'https://lumen.mx'],
            ['nombre' => 'Solo Facebook', 'sitio_web' => 'https://www.facebook.com/solo'],
            ['nombre' => 'Sin web'],
            ['nombre' => 'Red interna', 'sitio_web' => 'http://interno.mx'],
        ])->assertOk()->assertExactJson(['created' => 3, 'duplicates' => 0, 'without_site' => 2]);

        // Mismo dominio con www, o mismo lugar de Maps con otro dominio: repetidos.
        $this->import([
            ['nombre' => 'Aurora 2', 'sitio_web' => 'www.aurora.mx'],
            ['nombre' => 'Aurora 3', 'sitio_web' => 'otra.mx', 'maps_url' => '...!1s0x85d1f1:0xABC123!...'],
        ])->assertExactJson(['created' => 0, 'duplicates' => 2, 'without_site' => 0]);

        $aurora = Prospect::where('domain', 'aurora.mx')->firstOrFail();
        $this->assertSame('done', $aurora->analysis_status);
        $this->assertSame('https://www.aurora.mx/', $aurora->analysis['final_url']);
        $this->assertSame(['hola@aurora.mx'], $aurora->contacts['emails']);
        $this->assertSame('https://www.aurora.mx/contacto', $aurora->contacts['form_url']);
        $this->assertSame('whatsapp', $aurora->opportunity);
        $this->assertSame('web', $aurora->maturity);

        $lumen = Prospect::where('domain', 'lumen.mx')->firstOrFail();
        $this->assertSame('sistema', $lumen->maturity);
        $this->assertSame('mobile', $lumen->opportunity);
        $this->assertSame('525598765432', $lumen->whatsappNumber());

        $this->assertSame('failed', Prospect::where('domain', 'interno.mx')->value('analysis_status'));
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'interno.mx'));
    }

    public function test_drafts_daily_limit_follow_ups_and_funnel(): void
    {
        $this->import([
            ['nombre' => 'Estética Aurora', 'sitio_web' => 'aurora.mx', 'telefono' => '55 1111 2222'],
            ['nombre' => 'Salón Lumen', 'sitio_web' => 'lumen.mx'],
        ]);
        $aurora = Prospect::where('domain', 'aurora.mx')->firstOrFail();
        $lumen = Prospect::where('domain', 'lumen.mx')->firstOrFail();
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $this->get('/admin/prospectos')->assertOk()->assertSee('Estética Aurora')->assertSee('Hoy: 0 de 2');
        $this->get("/admin/prospectos/{$aurora->id}")->assertOk()
            ->assertSee('Primer mensaje')
            ->assertSee('no hay un botón para escribirle por WhatsApp')
            ->assertSee(route('prospect.report', $aurora->report_token))
            ->assertSee('responda BAJA')
            ->assertSee('https://wa.me/525511112222', false);
        // Ya agenda en línea: se le ofrece llamada.
        $this->get("/admin/prospectos/{$lumen->id}")->assertSee('llamada de 15 minutos');

        $this->post("/admin/prospectos/{$aurora->id}/enviado")->assertSessionHas('status');
        $this->post("/admin/prospectos/{$aurora->id}/enviado")->assertSessionHasErrors('prospect');
        $this->assertSame('contactado', $aurora->fresh()->stage);

        // Recordatorio 1 al día 3, recordatorio 2 al día 7, y nada más.
        $this->travel(3)->days();
        $this->get('/admin/prospectos?tab=seguimiento')->assertSee('Estética Aurora');
        $this->get("/admin/prospectos/{$aurora->id}")->assertSee('Recordatorio 1');
        $this->post("/admin/prospectos/{$aurora->id}/enviado")->assertSessionHas('status');
        $this->assertSame(1, $aurora->fresh()->follow_ups);
        $this->get('/admin/prospectos?tab=seguimiento')->assertDontSee('Estética Aurora');

        $this->travel(4)->days();
        $this->post("/admin/prospectos/{$aurora->id}/enviado")->assertSessionHas('status');
        $this->post("/admin/prospectos/{$lumen->id}/enviado")->assertSessionHas('status');
        $this->post("/admin/prospectos/{$lumen->id}/etapa", ['stage' => 'respondio']);
        $this->travel(1)->days();
        $this->post("/admin/prospectos/{$aurora->id}/enviado")->assertSessionHasErrors('prospect');

        // Límite diario: 2 contactos el mismo día.
        foreach (['c.mx', 'd.mx', 'e.mx'] as $domain) {
            Prospect::create(['domain' => $domain, 'name' => $domain, 'giro' => 'tienda', 'municipality' => 'Ecatepec', 'website' => "https://{$domain}", 'analysis_status' => 'done']);
        }
        foreach (['c.mx', 'd.mx'] as $domain) {
            $this->post('/admin/prospectos/' . Prospect::where('domain', $domain)->value('id') . '/enviado')->assertSessionHas('status');
        }
        $this->post('/admin/prospectos/' . Prospect::where('domain', 'e.mx')->value('id') . '/enviado')
            ->assertSessionHasErrors(['prospect' => 'Ya llegaste al límite de contactos de hoy.']);

        // Al responder pasa al CRM de Odoo, una sola vez.
        $this->assertSame('aisy:prospecto/' . $lumen->id, $this->odooCreated[0]['referred']);
        $this->post("/admin/prospectos/{$lumen->id}/etapa", ['stage' => 'cliente']);
        $this->assertCount(1, $this->odooCreated);

        $this->assertSame(
            ['Contactados' => 4, 'Abrieron el diagnóstico' => 0, 'Respondieron' => 1, 'Llamada agendada' => 1, 'Clientes' => 1],
            MasterProspectController::funnel(),
        );
        $this->get('/admin/crm')->assertOk()->assertSee('Embudo de prospección');
    }

    public function test_report_tracks_real_opens_and_opt_out_is_permanent(): void
    {
        $this->import([['nombre' => 'Estética Aurora', 'sitio_web' => 'aurora.mx', 'telefono' => '5511112222']]);
        $aurora = Prospect::firstOrFail();
        $url = route('prospect.report', $aurora->report_token);

        $this->get('/diagnostico/token-inventado')->assertNotFound();
        $this->get($url, ['User-Agent' => 'WhatsApp/2.23.20.0'])->assertOk();
        $this->assertNull($aurora->fresh()->report_opened_at);

        $this->get($url, ['User-Agent' => 'Mozilla/5.0 (iPhone)'])->assertOk()
            ->assertSee('Estética Aurora')
            ->assertSee('Sus clientes no pueden escribirle por WhatsApp desde su página')
            ->assertSee('Adaptada a celular')
            ->assertDontSee('Cabeceras de seguridad')
            ->assertSee(url('estetica-aura-nueva'));
        $this->assertSame(1, $aurora->fresh()->report_views);
        $this->assertNotNull($aurora->fresh()->report_opened_at);

        $this->from($url)->post("{$url}/baja")->assertRedirect($url);
        $aurora->refresh();
        $this->assertSame('descartado', $aurora->stage);
        $this->assertFalse($aurora->canBeContacted());

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->post("/admin/prospectos/{$aurora->id}/enviado")->assertSessionHasErrors('prospect');
        $this->get("/admin/prospectos/{$aurora->id}")->assertSee('Pidió no ser contactado');
        $this->import([['nombre' => 'Aurora otra vez', 'sitio_web' => 'https://aurora.mx']])->assertJson(['duplicates' => 1]);
    }
}
