<?php

namespace App\Services\Prospecting;

use App\Jobs\AnalyzeProspectSite;
use App\Models\Prospect;
use Illuminate\Support\Facades\Validator;

/** Recibe lo que el agente extractor encontró en Google Maps y encola el análisis de cada sitio. */
class ProspectImporter
{
    // Perfiles de redes o directorios no cuentan como "página propia".
    private const NOT_A_WEBSITE = '/(^|\.)(facebook|instagram|tiktok|wa|whatsapp|google|goo|linktr|youtube|twitter|x)\.(com|me|gl|ee)(\.mx)?$|^business\.site$|^g\.page$/';

    /** @return array{created: int, duplicates: int, without_site: int} */
    public function import(array $payload): array
    {
        $data = Validator::make($payload, [
            'municipio' => 'required|string|max:120',
            'giro' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9_-]+$/'],
            'negocios' => 'required|array|max:300',
            'negocios.*.nombre' => 'required|string|max:255',
            'negocios.*.sitio_web' => 'nullable|string|max:500',
            'negocios.*.telefono' => 'nullable|string|max:40',
            'negocios.*.direccion' => 'nullable|string|max:255',
            'negocios.*.maps_url' => 'nullable|string|max:2000',
            'negocios.*.calificacion' => 'nullable|numeric|between:0,5',
            'negocios.*.resenas' => 'nullable|integer|min:0',
        ])->validate();

        $counts = ['created' => 0, 'duplicates' => 0, 'without_site' => 0];

        foreach ($data['negocios'] as $item) {
            $website = $this->normalizeWebsite($item['sitio_web'] ?? '');
            if ($website === null) {
                $counts['without_site']++;
                continue;
            }

            $domain = preg_replace('/^www\./', '', strtolower(parse_url($website, PHP_URL_HOST)));
            $placeRef = $this->placeRef($item['maps_url'] ?? '');

            // Incluye a quien pidió no ser contactado: nunca se vuelve a crear.
            $exists = Prospect::where('domain', $domain)
                ->when($placeRef, fn ($q) => $q->orWhere('place_ref', $placeRef))
                ->exists();
            if ($exists) {
                $counts['duplicates']++;
                continue;
            }

            $prospect = Prospect::create([
                'place_ref' => $placeRef,
                'domain' => $domain,
                'name' => $item['nombre'],
                'giro' => $data['giro'],
                'municipality' => $data['municipio'],
                'address' => $item['direccion'] ?? null,
                'phone' => $item['telefono'] ?? null,
                'website' => $website,
                'rating' => $item['calificacion'] ?? null,
                'reviews_count' => $item['resenas'] ?? null,
            ]);
            AnalyzeProspectSite::dispatch($prospect);
            $counts['created']++;
        }

        return $counts;
    }

    private function normalizeWebsite(string $raw): ?string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }
        $url = preg_match('#^https?://#i', $raw) ? $raw : "https://{$raw}";
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        if (!filter_var($url, FILTER_VALIDATE_URL) || !str_contains($host, '.') || preg_match(self::NOT_A_WEBSITE, $host)) {
            return null;
        }

        return $url;
    }

    /** El id de lugar ("0x…:0x…") es estable aunque la URL de Maps cambie de zoom o coordenadas. */
    private function placeRef(string $mapsUrl): ?string
    {
        return preg_match('/0x[0-9a-f]+:0x[0-9a-f]+/i', $mapsUrl, $m) ? strtolower($m[0]) : null;
    }
}
