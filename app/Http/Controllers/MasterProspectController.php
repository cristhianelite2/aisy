<?php

namespace App\Http\Controllers;

use App\Jobs\AnalyzeProspectSite;
use App\Models\Prospect;
use App\Services\Odoo\OdooClient;
use App\Services\Prospecting\ProspectImporter;
use App\Services\Prospecting\ProspectMessageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class MasterProspectController extends Controller
{
    public const TABS = [
        'hoy' => 'Por contactar',
        'seguimiento' => 'Recordatorios',
        'contactado' => 'Contactados',
        'respondio' => 'Respondieron',
        'llamada' => 'Llamadas',
        'cliente' => 'Clientes',
        'descartado' => 'No contactar',
        'analisis' => 'En análisis / error',
    ];

    public function index(Request $request): View
    {
        $tab = $request->validate(['tab' => ['nullable', Rule::in(array_keys(self::TABS))]])['tab'] ?? 'hoy';

        $query = match ($tab) {
            // Menor calificación primero: es donde más hay que mejorar.
            'hoy' => Prospect::ready()->orderBy('score'),
            'seguimiento' => Prospect::followUpDue()->orderBy('contacted_at'),
            'analisis' => Prospect::whereIn('analysis_status', ['pending', 'failed'])->latest(),
            default => Prospect::where('stage', $tab)->latest('updated_at'),
        };

        return view('master.prospects', [
            'tab' => $tab,
            'prospects' => $query->paginate(30)->withQueryString(),
            'funnel' => self::funnel(),
            'today' => Prospect::contactedToday(),
            'limit' => config('aisy.prospecting.daily_limit'),
            'dueCount' => Prospect::followUpDue()->count(),
        ]);
    }

    public function show(Prospect $prospect, ProspectMessageService $messages): View
    {
        $next = $messages->next($prospect);

        return view('master.prospect', [
            'prospect' => $prospect,
            'next' => $next,
            'channels' => $next ? $messages->channels($prospect, $next['text']) : [],
            'opportunity' => $messages->opportunityTitle($prospect),
            'today' => Prospect::contactedToday(),
            'limit' => config('aisy.prospecting.daily_limit'),
        ]);
    }

    public function import(Request $request, ProspectImporter $importer): RedirectResponse
    {
        $payload = json_decode((string) $request->validate(['json' => 'required|string|max:2000000'])['json'], true);
        if (!is_array($payload)) {
            return back()->withErrors(['json' => 'El texto no es un JSON válido.'])->withInput();
        }

        $counts = $importer->import($payload);

        return back()->with('status', "{$counts['created']} negocio(s) nuevos en análisis, {$counts['duplicates']} repetido(s), {$counts['without_site']} sin página propia.");
    }

    public function sent(Prospect $prospect): RedirectResponse
    {
        if (!$prospect->canBeContacted()) {
            return back()->withErrors(['prospect' => 'A este negocio no le toca mensaje ahora.']);
        }
        if (Prospect::contactedToday() >= config('aisy.prospecting.daily_limit')) {
            return back()->withErrors(['prospect' => 'Ya llegaste al límite de contactos de hoy.']);
        }

        $prospect->stage === 'nuevo'
            ? $prospect->fill(['stage' => 'contactado', 'contacted_at' => now()])
            : $prospect->follow_ups++;
        $prospect->last_contact_at = now();
        $prospect->save();

        return back()->with('status', 'Registrado como enviado.');
    }

    public function stage(Request $request, Prospect $prospect, OdooClient $odoo): RedirectResponse
    {
        $stage = $request->validate(['stage' => ['required', Rule::in(['respondio', 'llamada', 'cliente', 'descartado'])]])['stage'];
        $firstReply = !$prospect->replied_at && $stage !== 'descartado';

        // Cada etapa implica las anteriores, para que el embudo siempre cuadre.
        $prospect->fill(match ($stage) {
            'descartado' => ['opted_out_at' => $prospect->opted_out_at ?? now()],
            'cliente' => ['client_at' => $prospect->client_at ?? now(), 'call_at' => $prospect->call_at ?? now(), 'replied_at' => $prospect->replied_at ?? now()],
            'llamada' => ['call_at' => $prospect->call_at ?? now(), 'replied_at' => $prospect->replied_at ?? now()],
            'respondio' => ['replied_at' => $prospect->replied_at ?? now()],
        });
        $prospect->stage = $stage;
        $prospect->save();

        if (!$firstReply) {
            return back()->with('status', 'Etapa actualizada.');
        }

        try {
            $odoo->create('crm.lead', array_filter([
                'type' => 'opportunity',
                'name' => $prospect->name,
                'partner_name' => $prospect->name,
                'phone' => $prospect->phone,
                'email_from' => $prospect->contacts['emails'][0] ?? null,
                'website' => $prospect->website,
                'street' => $prospect->address,
                'referred' => "aisy:prospecto/{$prospect->id}",
            ]));
        } catch (Throwable $e) {
            report($e);

            return back()->with('status', 'Etapa actualizada, pero Odoo no respondió: agrégalo al CRM a mano.');
        }

        return back()->with('status', 'Etapa actualizada y oportunidad creada en el CRM.');
    }

    public function reanalyze(Prospect $prospect): RedirectResponse
    {
        $prospect->update(['analysis_status' => 'pending']);
        AnalyzeProspectSite::dispatch($prospect);

        return back()->with('status', 'Análisis en cola.');
    }

    /** Embudo acumulado: quien llegó a una etapa cuenta en todas las anteriores. */
    public static function funnel(): array
    {
        return [
            'Contactados' => Prospect::whereNotNull('contacted_at')->count(),
            'Abrieron el diagnóstico' => Prospect::whereNotNull('contacted_at')->whereNotNull('report_opened_at')->count(),
            'Respondieron' => Prospect::whereNotNull('replied_at')->count(),
            'Llamada agendada' => Prospect::whereNotNull('call_at')->count(),
            'Clientes' => Prospect::whereNotNull('client_at')->count(),
        ];
    }
}
