<?php

namespace App\Services\Integrations;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/** Negocios locales de OpenStreetMap (Nominatim ubica la zona, Overpass lista los negocios). */
class ProspectSearchService
{
    public const GIROS = [
        'estetica' => ['label' => 'Estéticas y salones', 'filter' => '["shop"~"^(beauty|hairdresser|cosmetics)$"]'],
        'comandas' => ['label' => 'Restaurantes y cafés', 'filter' => '["amenity"~"^(restaurant|fast_food|cafe)$"]'],
        'tienda' => ['label' => 'Tiendas', 'filter' => '["shop"~"^(clothes|boutique|shoes|gift|convenience|florist)$"]'],
    ];

    // shortcut: tope de 60 resultados por búsqueda, paginar si se queda corto.
    private const LIMIT = 60;

    public function search(string $giro, string $zone, int $radius): array
    {
        $key = 'prospects:' . md5("{$giro}|{$zone}|{$radius}");

        // La caché respeta las políticas de uso de los servicios públicos de OSM.
        return Cache::remember($key, 3600, function () use ($giro, $zone, $radius): array {
            $place = Http::withUserAgent('Aisy/1.0')->timeout(10)
                ->get('https://nominatim.openstreetmap.org/search', ['format' => 'json', 'limit' => 1, 'q' => $zone])
                ->throw()
                ->json('0');

            if (!$place) {
                return [];
            }

            $query = sprintf(
                '[out:json][timeout:20];nwr%s["name"](around:%d,%F,%F);out tags %d;',
                self::GIROS[$giro]['filter'],
                $radius,
                $place['lat'],
                $place['lon'],
                self::LIMIT,
            );

            return collect($this->overpass($query))->map(function (array $element): array {
                $tags = $element['tags'] ?? [];
                $website = $tags['website'] ?? $tags['contact:website'] ?? '';

                return [
                    'ref' => "osm:{$element['type']}/{$element['id']}",
                    'name' => $tags['name'],
                    'phone' => $tags['phone'] ?? $tags['contact:phone'] ?? $tags['contact:whatsapp'] ?? '',
                    'email' => $tags['email'] ?? $tags['contact:email'] ?? '',
                    // Dato público editable por cualquiera: solo enlaces web.
                    'website' => preg_match('#^https?://#i', $website) ? $website : '',
                    'address' => trim(($tags['addr:street'] ?? '') . ' ' . ($tags['addr:housenumber'] ?? '')),
                ];
            })->sortByDesc(fn (array $p): bool => $p['phone'] !== '')->values()->all();
        });
    }

    /** Prueba los servidores en orden; los tiempos suman menos de los 30 s que dura una petición PHP. */
    private function overpass(string $query): array
    {
        $urls = config('aisy.overpass_urls');

        foreach ($urls as $i => $url) {
            try {
                return Http::withUserAgent('Aisy/1.0')->timeout($i === 0 ? 8 : 16)->asForm()
                    ->post($url, ['data' => $query])
                    ->throw()
                    ->json('elements', []);
            } catch (ConnectionException|RequestException $e) {
                if ($i === array_key_last($urls)) {
                    throw $e;
                }
            }
        }

        return [];
    }
}
