<?php

namespace App\Http\Controllers;

use App\Models\Prospect;
use App\Services\Prospecting\ProspectMessageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Mini-reporte público ("tu diagnóstico gratis") que se comparte en el mensaje. */
class ProspectReportController extends Controller
{
    // WhatsApp y otras apps piden el enlace para armar la vista previa: eso no es "abrirlo".
    private const PREVIEW_BOTS = '/bot|crawl|spider|whatsapp|facebookexternalhit|telegram|slack|discord|preview|skype/i';

    public function show(Request $request, string $token, ProspectMessageService $messages): View
    {
        $prospect = Prospect::where('report_token', $token)->where('analysis_status', 'done')->firstOrFail();

        if (!$request->user()?->is_admin && !preg_match(self::PREVIEW_BOTS, (string) $request->userAgent())) {
            $prospect->increment('report_views', 1, ['report_opened_at' => $prospect->report_opened_at ?? now()]);
        }

        $giro = $prospect->giroConfig();
        $sales = preg_replace('/\D/', '', (string) config('aisy.prospecting.sales_whatsapp'));

        return view('prospect-report', [
            'prospect' => $prospect,
            'giro' => $giro,
            'opportunity' => $messages->opportunityTitle($prospect),
            'strengths' => collect($prospect->analysis['checks'] ?? [])->where('ok', true)->where('internal', false)->pluck('label'),
            'demoUrl' => $giro['demo'] ? url($giro['demo']) : null,
            'salesUrl' => $sales ? "https://wa.me/{$sales}?text=" . rawurlencode("Hola, vi el diagnóstico de {$prospect->name} y quiero saber más de Aisy.") : null,
        ]);
    }

    public function optOut(string $token): RedirectResponse
    {
        $prospect = Prospect::where('report_token', $token)->firstOrFail();
        $prospect->update(['opted_out_at' => $prospect->opted_out_at ?? now(), 'stage' => 'descartado']);

        return back()->with('status', 'Listo: no le volveremos a escribir.');
    }
}
