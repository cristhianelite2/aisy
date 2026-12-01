<?php

namespace App\Services\Prospecting;

use DOMDocument;
use DOMXPath;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Revisión pasiva de la página principal: solo lo que cualquier visitante ve (HTML y cabeceras).
 * Nunca prueba ataques ni rutas ocultas.
 */
class WebsiteAuditService
{
    // Orden de impacto en ventas: la primera que falle es la que se le menciona al negocio.
    public const OPPORTUNITY_ORDER = ['whatsapp', 'online', 'mobile', 'speed', 'https', 'seo', 'form'];

    private const MAX_REDIRECTS = 4;
    private const MAX_BYTES = 1_500_000;
    private const ONLINE_PATTERN = '/reserv|agend|carrito|add.to.cart|checkout|pedido en l[ií]nea|ordena en l[ií]nea|comprar ahora|mi cuenta|iniciar sesi[oó]n|calendly|booksy|fresha|agendapro|shopify|woocommerce|rappi|ubereats|didi.?food/u';

    public function audit(string $url): array
    {
        $certError = false;
        $start = microtime(true);

        try {
            [$response, $finalUrl] = $this->fetch($url);
        } catch (ConnectionException $e) {
            // Muchos sitios pequeños tienen el certificado vencido: se revisa por http y se anota.
            if (!str_starts_with($url, 'https://')) {
                throw $e;
            }
            $certError = true;
            $start = microtime(true);
            [$response, $finalUrl] = $this->fetch('http://' . substr($url, 8));
        }

        $seconds = round(microtime(true) - $start, 1);
        $html = substr($response->body(), 0, self::MAX_BYTES);
        $lower = mb_strtolower($html);

        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8"?>' . $html);
        libxml_clear_errors();
        $xp = new DOMXPath($dom);

        $hrefs = [];
        foreach ($xp->query('//a/@href') as $node) {
            $hrefs[] = trim($node->nodeValue);
        }
        $hrefText = mb_strtolower(implode(' ', $hrefs));

        $contacts = $this->contacts($xp, $hrefs, $html, $finalUrl);
        $online = (bool) preg_match(self::ONLINE_PATTERN, $lower);
        $server = $response->header('Server') . ' ' . $response->header('X-Powered-By');
        $generator = trim((string) $xp->evaluate('string(//meta[@name="generator"]/@content)'));
        $https = str_starts_with($finalUrl, 'https://') && !$certError;

        $checks = [
            'whatsapp' => [18, $contacts['whatsapp'] !== null || str_contains($lower, 'wa.me/') || str_contains($hrefText, 'whatsapp'), 'Botón de WhatsApp'],
            'online' => [14, $online, 'Agenda, pedidos o compras en línea'],
            'mobile' => [14, $xp->query('//meta[@name="viewport"]')->length > 0, 'Adaptada a celular'],
            'speed' => [14, $seconds < 3, "Carga rápida ({$seconds} s)"],
            'https' => [14, $https, $certError ? 'La conexión segura (HTTPS) no abre' :'Conexión segura (HTTPS)'],
            'seo' => [8, trim($xp->evaluate('string(//title)')) !== '' && trim($xp->evaluate('string(//meta[@name="description"]/@content)')) !== '', 'Título y descripción para Google'],
            'form' => [5, $contacts['form_url'] !== null, 'Formulario de contacto'],
            'social' => [4, (bool) preg_match('/facebook\.com|instagram\.com|tiktok\.com/', $hrefText), 'Enlaces a redes sociales'],
            // Seguridad: va en el diagnóstico interno, nunca en el mensaje al negocio.
            'headers' => [5, $response->header('Strict-Transport-Security') !== '' || $response->header('Content-Security-Policy') !== '', 'Cabeceras de seguridad (HSTS/CSP)', true],
            'version' => [4, !preg_match('/\d/', $server . $generator), 'No expone versión del servidor o CMS', true],
        ];

        $result = [];
        foreach ($checks as $key => $check) {
            $result[$key] = ['ok' => $check[1], 'label' => $check[2], 'weight' => $check[0], 'internal' => $check[3] ?? false];
        }

        $opportunity = collect(self::OPPORTUNITY_ORDER)->first(fn (string $k): bool => !$result[$k]['ok']) ?? 'atencion';

        return [
            'score' => collect($result)->where('ok', true)->sum('weight'),
            'maturity' => $online ? 'sistema' : 'web',
            'opportunity' => $opportunity,
            'checks' => $result,
            'contacts' => $contacts,
            'final_url' => $finalUrl,
            'seconds' => $seconds,
            'generator' => mb_substr($generator, 0, 80),
        ];
    }

    private function contacts(DOMXPath $xp, array $hrefs, string $html, string $pageUrl): array
    {
        $emails = $phones = [];
        $whatsapp = $contactPage = null;

        foreach ($hrefs as $href) {
            if (preg_match('#^mailto:([^?]+)#i', $href, $m)) {
                $emails[] = urldecode($m[1]);
            } elseif (preg_match('#^tel:(.+)#i', $href, $m)) {
                $phones[] = preg_replace('/[^\d+]/', '', urldecode($m[1]));
            } elseif (preg_match('#(?:wa\.me/|whatsapp\.com/send/?\?phone=|whatsapp://send\?phone=)\+?(\d{10,13})#i', $href, $m)) {
                $whatsapp ??= $m[1];
            } elseif ($contactPage === null && preg_match('#contact#i', $href) && !preg_match('#^(javascript|mailto|tel):#i', $href)) {
                $contactPage = (string) UriResolver::resolve(new Uri($pageUrl), new Uri($href));
            }
        }

        preg_match_all('/[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}/i', strip_tags($html), $found);
        $emails = collect([...$emails, ...$found[0]])
            ->map(fn (string $e): string => mb_strtolower(trim($e)))
            ->filter(fn (string $e): bool => filter_var($e, FILTER_VALIDATE_EMAIL) && !preg_match('/\.(png|jpe?g|webp|gif|svg)$/', $e))
            ->unique()->take(3)->values()->all();

        $form = $xp->query('//form[.//textarea or .//input[@type="email" or @type="tel"]]')->item(0);
        $formUrl = $form ? $pageUrl . ($form->getAttribute('id') ? '#' . $form->getAttribute('id') : '') : $contactPage;

        return [
            'emails' => $emails,
            'phones' => array_values(array_unique(array_filter($phones))),
            'whatsapp' => $whatsapp,
            'form_url' => $formUrl && preg_match('#^https?://#', $formUrl) ? $formUrl : null,
        ];
    }

    /** @return array{0: Response, 1: string} */
    private function fetch(string $url): array
    {
        for ($i = 0; $i <= self::MAX_REDIRECTS; $i++) {
            $this->assertPublicUrl($url);
            $response = Http::withUserAgent('Mozilla/5.0 (compatible; AisyAudit/1.0)')
                ->timeout(12)->withoutRedirecting()->get($url);

            if (!$response->redirect()) {
                return [$response->throw(), $url];
            }

            $url = (string) UriResolver::resolve(new Uri($url), new Uri($response->header('Location')));
        }

        throw new RuntimeException('Demasiadas redirecciones.');
    }

    /**
     * Las URLs vienen de un agente externo: evita que el servidor consulte su propia red (SSRF).
     * shortcut: no cubre DNS rebinding entre la validación y la petición; usar un proxy de salida si se abre a terceros.
     */
    private function assertPublicUrl(string $url): void
    {
        $parts = parse_url($url) ?: [];
        $host = $parts['host'] ?? '';

        if (!in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) || $host === ''
            || !in_array($parts['port'] ?? null, [null, 80, 443], true)) {
            throw new RuntimeException('URL no permitida.');
        }

        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : $this->resolve($host);
        $public = fn (string $ip): bool => (bool) filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);

        if ($ips === [] || !collect($ips)->every($public)) {
            throw new RuntimeException("El dominio {$host} no apunta a una dirección pública.");
        }
    }

    protected function resolve(string $host): array
    {
        return gethostbynamel($host) ?: [];
    }
}
