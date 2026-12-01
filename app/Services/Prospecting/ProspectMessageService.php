<?php

namespace App\Services\Prospecting;

use App\Models\Prospect;

/** Borradores de mensaje: una sola oportunidad, ligada al giro, y siempre con forma de darse de baja. */
class ProspectMessageService
{
    // Título para el mini-reporte y frase para el mensaje (`:accion` y `:seconds` se reemplazan).
    public const OPPORTUNITIES = [
        'whatsapp' => ['Sus clientes no pueden escribirle por WhatsApp desde su página',
            'noté que en su página no hay un botón para escribirle por WhatsApp, y ahí es donde la mayoría de la gente prefiere preguntar antes de :accion'],
        'online' => ['Todavía no se puede :accion desde su página',
            'noté que desde su página todavía no se puede :accion; hoy muchos clientes quieren resolverlo con un mensaje, a cualquier hora'],
        'mobile' => ['Su página no se adapta al celular',
            'noté que su página no se ve bien en el celular, que es desde donde le buscan casi todos sus clientes'],
        'speed' => ['Su página tarda en abrir',
            'noté que su página tarda :seconds segundos en abrir; en el celular mucha gente se va antes de los 3 segundos'],
        'https' => ['Su página aparece como "No segura"',
            'noté que su página aparece como "No segura" en el navegador, y eso hace que algunos clientes se vayan antes de :accion'],
        'seo' => ['Google muestra su página sin descripción',
            'noté que su página no tiene una descripción para Google, así que aparece con un texto genérico cuando le buscan'],
        'form' => ['No hay una forma rápida de dejarle un mensaje',
            'noté que en su página no hay una forma rápida de dejarle un mensaje'],
        'atencion' => ['Los mensajes que llegan cuando está ocupado',
            'su página está muy bien hecha; lo que muchos negocios como el suyo pierden son los mensajes que llegan mientras están atendiendo'],
    ];

    public function opportunityTitle(Prospect $p): string
    {
        return $this->fill(self::OPPORTUNITIES[$p->opportunity ?? 'atencion'][0], $p);
    }

    /** El siguiente mensaje que toca enviar, o null si ya no se le debe escribir. */
    public function next(Prospect $p): ?array
    {
        if (!$p->canBeContacted()) {
            return null;
        }

        return $p->stage === 'nuevo'
            ? ['kind' => 'Primer mensaje', 'text' => $this->initial($p)]
            : ['kind' => 'Recordatorio ' . ($p->follow_ups + 1), 'text' => $this->followUp($p)];
    }

    /** Canales disponibles, en orden de preferencia: WhatsApp, formulario de su web, correo. */
    public function channels(Prospect $p, string $text): array
    {
        $channels = [];
        if ($number = $p->whatsappNumber()) {
            $channels['whatsapp'] = ['label' => 'Abrir en WhatsApp', 'url' => "https://wa.me/{$number}?text=" . rawurlencode($text)];
        }
        if ($form = $p->contacts['form_url'] ?? null) {
            $channels['form'] = ['label' => 'Abrir su formulario', 'url' => $form];
        }
        if ($email = $p->contacts['emails'][0] ?? null) {
            $channels['email'] = ['label' => "Escribir a {$email}", 'url' => "mailto:{$email}?subject=" . rawurlencode("Diagnóstico gratuito de la página de {$p->name}") . '&body=' . rawurlencode($text)];
        }

        return $channels;
    }

    private function initial(Prospect $p): string
    {
        $giro = $p->giroConfig();
        $praise = $p->rating >= 4.5 && $p->reviews_count >= 10
            ? " (¡{$p->rating} estrellas con {$p->reviews_count} reseñas, felicidades!)"
            : '';
        $cta = $p->maturity === 'sistema'
            ? 'Como ya atiende en línea, creo que le serviría algo a su medida. ¿Le parece una llamada de 15 minutos esta semana?'
            : '¿Le mando por aquí un ejemplo de cómo funcionaría en su negocio?';

        return implode("\n\n", [
            'Hola, buen día. Soy ' . config('aisy.prospecting.sender_name') . '.',
            "Encontré {$p->name} en Google Maps{$praise} y revisé su página: "
                . $this->fill(self::OPPORTUNITIES[$p->opportunity ?? 'atencion'][1], $p) . '.',
            'Le preparé un diagnóstico gratuito de su sitio: ' . route('prospect.report', $p->report_token),
            "Trabajo con Aisy, una asistente con inteligencia artificial que vive en su WhatsApp: usted le escribe o le manda un audio y ella {$giro['beneficio']}.",
            $cta,
            $this->optOutLine($p),
        ]);
    }

    private function followUp(Prospect $p): string
    {
        $report = route('prospect.report', $p->report_token);
        $giro = $p->giroConfig();

        $body = $p->follow_ups === 0
            ? "Hola, buen día. Le escribo de nuevo por si no alcanzó a ver el diagnóstico gratuito de la página de {$p->name}: {$report}\n\nSi le interesa, en 10 minutos le muestro cómo Aisy le ayudaría a que sus clientes puedan {$giro['accion']} por WhatsApp, a cualquier hora."
            : "Hola, este es mi último mensaje para no molestarle. Si en algún momento quiere que una asistente con IA atienda su WhatsApp por usted, aquí sigue su diagnóstico: {$report}\n\n¡Mucho éxito con {$p->name}!";

        return $body . "\n\n" . $this->optOutLine($p);
    }

    private function optOutLine(Prospect $p): string
    {
        return 'Si prefiere no recibir más mensajes, responda BAJA o entre a ' . route('prospect.report', $p->report_token) . '#baja';
    }

    private function fill(string $text, Prospect $p): string
    {
        return strtr($text, [':accion' => $p->giroConfig()['accion'], ':seconds' => (string) ($p->analysis['seconds'] ?? '')]);
    }
}
