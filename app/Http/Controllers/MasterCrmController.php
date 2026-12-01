<?php

namespace App\Http\Controllers;

use App\Services\Odoo\OdooClient;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        $funnel = MasterProspectController::funnel();

        return view('master.crm', compact('stages', 'leads', 'odooError', 'funnel'));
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
