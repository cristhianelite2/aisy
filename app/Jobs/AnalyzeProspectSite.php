<?php

namespace App\Jobs;

use App\Models\Prospect;
use App\Services\Prospecting\WebsiteAuditService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Throwable;

class AnalyzeProspectSite implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;
    public int $timeout = 90;

    public function __construct(public Prospect $prospect) {}

    public function handle(WebsiteAuditService $audit): void
    {
        try {
            $result = $audit->audit($this->prospect->website);
        } catch (Throwable $e) {
            // Sitio caído o bloqueado: queda visible en "Con error" para reintentar a mano.
            $this->prospect->update([
                'analysis_status' => 'failed',
                'analysis' => ['error' => Str::limit($e->getMessage(), 200)],
                'analyzed_at' => now(),
            ]);

            return;
        }

        $this->prospect->update([
            'analysis_status' => 'done',
            'score' => $result['score'],
            'maturity' => $result['maturity'],
            'opportunity' => $result['opportunity'],
            'contacts' => $result['contacts'],
            'analysis' => Arr::except($result, ['contacts', 'score', 'maturity', 'opportunity']),
            'analyzed_at' => now(),
        ]);
    }
}
