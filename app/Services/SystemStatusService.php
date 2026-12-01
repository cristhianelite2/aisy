<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Throwable;

class SystemStatusService
{
    /** @return array<string, bool> nombre del servicio => responde */
    public function check(bool $fresh = false): array
    {
        if ($fresh) {
            Cache::forget('system-status');
        }

        return Cache::remember('system-status', 60, fn (): array => [
            'Odoo' => $this->httpOk(config('aisy.odoo.url') . '/web/login'),
            'PostgreSQL' => $this->portOpen(config('aisy.postgres.host'), config('aisy.postgres.port')),
            'WhatsApp' => $this->httpOk(config('aisy.wa_gateway.url') . '/health'),
            'Túnel público' => $this->tunnelRunning(),
        ]);
    }

    public function down(): array
    {
        return array_keys(array_filter($this->check(), fn (bool $up): bool => !$up));
    }

    private function httpOk(string $url): bool
    {
        try {
            return Http::timeout(3)->get($url)->successful();
        } catch (Throwable) {
            return false;
        }
    }

    private function portOpen(string $host, int $port): bool
    {
        $socket = @fsockopen($host, $port, $errno, $error, 1);
        if (!$socket) {
            return false;
        }
        fclose($socket);

        return true;
    }

    /**
     * Mira el proceso de cloudflared: pedir la URL pública desde el propio servidor lo bloquearía
     * (artisan serve atiende una petición a la vez).
     * shortcut: solo Windows y solo comprueba que el proceso exista; usar las métricas de cloudflared si hace falta más.
     */
    private function tunnelRunning(): bool
    {
        try {
            $result = Process::timeout(8)->run([
                'powershell', '-NoProfile', '-NonInteractive', '-Command',
                "Get-CimInstance Win32_Process | Where-Object Name -eq 'cloudflared.exe' | ForEach-Object CommandLine",
            ]);

            return str_contains($result->output(), config('aisy.tunnel_config'));
        } catch (Throwable) {
            return false;
        }
    }
}
