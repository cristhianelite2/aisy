<?php

namespace App\Http\Controllers;

use App\Services\Integrations\ProspectSearchService;
use App\Services\Odoo\OdooClient;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class MasterCrmController extends Controller
{
    public function __construct(private readonly OdooClient $odoo) {}

    public function index(): View
    {
        $stages = $leads = [];
        $odooError = false;

        try {
            $stages = $this->odoo->searchRead('crm.stage', [], ['name'], 50, 'sequence asc, id asc');
            // shortcut: últimas 200 oportunidades, paginar cuando se superen.
            $leads = $this->odoo->searchRead('crm.lead', [['type', '=', 'opportunity']], [
                'name', 'partner_name', 'contact_name', 'phone', 'email_from', 'expected_revenue', 'stage_id',
            ], 200);
        } catch (Throwable $e) {
            report($e);
            $odooError = true;
        }

        return view('master.crm', compact('stages', 'leads', 'odooError'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:160',
            'contact_name' => 'nullable|string|max:120',
            'phone' => 'nullable|string|max:40',
            'email_from' => 'nullable|email|max:255',
            'expected_revenue' => 'nullable|numeric|min:0',
            'description' => 'nullable|string|max:2000',
        ]);

        return $this->withOdoo(function () use ($data): string {
            $this->odoo->create('crm.lead', array_filter($data, fn ($v) => $v !== null) + ['type' => 'opportunity']);

            return 'Oportunidad creada en Odoo.';
        });
    }

    public function move(Request $request, int $lead): RedirectResponse
    {
        $stage = (int) $request->validate(['stage_id' => 'required|integer|min:1'])['stage_id'];

        return $this->withOdoo(function () use ($lead, $stage): string {
            $this->odoo->write('crm.lead', [$lead], ['stage_id' => $stage]);

            return 'Etapa actualizada.';
        });
    }

    public function lose(int $lead): RedirectResponse
    {
        return $this->withOdoo(function () use ($lead): string {
            $this->odoo->executeKw('crm.lead', 'action_set_lost', [[$lead]]);

            return 'Oportunidad marcada como perdida.';
        });
    }

    public function prospects(Request $request, ProspectSearchService $search): View
    {
        $filters = $request->validate([
            'giro' => ['nullable', Rule::in(array_keys(ProspectSearchService::GIROS))],
            'zona' => 'nullable|string|max:120',
            'radio' => 'nullable|integer|between:200,5000',
        ]);
        $results = null;
        $searchError = false;

        if (!empty($filters['giro']) && !empty($filters['zona'])) {
            try {
                $results = $search->search($filters['giro'], $filters['zona'], (int) ($filters['radio'] ?? 1500));
            } catch (Throwable $e) {
                report($e);
                $searchError = true;
            }
        }

        return view('master.prospects', compact('filters', 'results', 'searchError'));
    }

    public function addProspect(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ref' => ['required', 'regex:#^osm:(node|way|relation)/\d+$#'],
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:255',
            'email' => 'nullable|string|max:255',
            'website' => 'nullable|url:http,https|max:500',
            'address' => 'nullable|string|max:255',
        ]);

        return $this->withOdoo(function () use ($data): string {
            // Incluye las archivadas (perdidas) para no volver a crearlas.
            $exists = $this->odoo->searchRead('crm.lead', [
                ['referred', '=', $data['ref']], ['active', 'in', [true, false]],
            ], ['id'], 1);

            if ($exists) {
                return "{$data['name']} ya estaba en el CRM.";
            }

            $this->odoo->create('crm.lead', array_filter([
                'type' => 'opportunity',
                'name' => $data['name'],
                'partner_name' => $data['name'],
                'phone' => $data['phone'] ?? null,
                'email_from' => $data['email'] ?? null,
                'website' => $data['website'] ?? null,
                'street' => $data['address'] ?? null,
                'referred' => $data['ref'],
            ]));

            return "{$data['name']} agregado al CRM.";
        });
    }

    private function withOdoo(Closure $action): RedirectResponse
    {
        try {
            return back()->with('status', $action());
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['odoo' => 'Odoo no respondió y el cambio no se guardó.'])->withInput();
        }
    }
}
