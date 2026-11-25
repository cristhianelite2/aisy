<?php

namespace App\Services\Ai;

use App\Models\Business;
use App\Services\Integrations\WhatsAppGatewayClient;
use App\Services\Odoo\OdooBusinessService;

class ProactiveGrowthAdvisorService
{
    public function __construct(
        private readonly OdooBusinessService $odoo,
        private readonly WhatsAppGatewayClient $whatsapp,
    ) {}

    /**
     * Build prioritized, actionable growth conversation starters based on live business state.
     *
     * @return array<int, array{id: string, priority: int, badge: string, title: string, message: string, actions: array<int, array{label: string, type: string, value: string}>}>
     */
    public function buildInitiatives(Business $business, ?array $metrics = null, ?array $waStatus = null): array
    {
        $metrics = $metrics ?? $this->odoo->getBusinessMetrics($business);
        $waStatus = $waStatus ?? $this->whatsapp->getStatus($business);

        $owner = $business->owner_name ?: 'Hola';
        $activeCatalog = $business->catalogItems()->where('active', true)->get();
        $activeCatalogCount = $activeCatalog->count();
        $starItem = $activeCatalog->sortByDesc('price')->first()?->name
            ?? ($business->branch === 'comandas' ? 'tu platillo estrella' : ($business->branch === 'tienda' ? 'tu producto estrella' : 'tu servicio estrella'));

        $pageViews7d = $business->pageEvents()->where('created_at', '>=', now()->subDays(7))->count();
        $recentPromosCount = $business->operations()
            ->where('operation_type', 'promotion')
            ->where('created_at', '>=', now()->subDays(14))
            ->count();

        $waConnected = ($waStatus['state'] ?? '') === 'open' || (bool) $business->wa_connected;
        $initiatives = [];

        // 1. Immediate demand / dead-time opportunity
        if ($metrics['orders_today'] === 0 || ($business->branch === 'estetica' && $metrics['upcoming_appointments'] < 2)) {
            $initiatives[] = $this->buildDemandInitiative($business, $owner, $starItem, $metrics, $pageViews7d);
        }

        // 2. Active promotion gap
        if ($business->isFeatureEnabled('promociones') && $recentPromosCount === 0) {
            $initiatives[] = [
                'id' => 'launch_promo',
                'priority' => 90,
                'badge' => 'Más conversiones',
                'title' => 'Activar una promoción gancho',
                'message' => "Noté que {$business->name} no tiene ninguna promoción activa en su sitio público. Una oferta visible en horario tranquilo (como 20% en «{$starItem}») convierte muchas más visitas en clientes. ¿Quieres que la publique ahora mismo?",
                'actions' => [
                    [
                        'label' => '🏷️ Sí, publicar promo 20%',
                        'type' => 'prompt',
                        'value' => "Crea una promoción de 20% de descuento en {$starItem} válida esta semana",
                    ],
                    [
                        'label' => '⚙️ Personalizar promo',
                        'type' => 'tab',
                        'value' => 'ventas',
                    ],
                ],
            ];
        }

        // 3. WhatsApp channel not connected yet
        if (!$waConnected) {
            $initiatives[] = [
                'id' => 'connect_whatsapp',
                'priority' => 85,
                'badge' => 'Automatización',
                'title' => 'Conectar WhatsApp del negocio',
                'message' => "{$owner}, tu WhatsApp aún no está vinculado. Si lo conectamos en 30 segundos podrás cobrar con notas de voz y recibir alertas proactivas cuando bajen las ventas. ¿Lo conectamos ahora?",
                'actions' => [
                    [
                        'label' => '📱 Conectar WhatsApp',
                        'type' => 'tab',
                        'value' => 'canales',
                    ],
                    [
                        'label' => '📊 Ver resumen de hoy',
                        'type' => 'prompt',
                        'value' => '¿Cuánto vendí hoy?',
                    ],
                ],
            ];
        }

        // 4. Small catalog expansion
        if ($activeCatalogCount < 4) {
            $itemNoun = match ($business->branch) {
                'comandas' => 'platillos o combos',
                'tienda' => 'productos',
                default => 'servicios o paquetes',
            };
            $initiatives[] = [
                'id' => 'expand_catalog',
                'priority' => 75,
                'badge' => 'Ticket promedio',
                'title' => 'Ampliar tu catálogo visible',
                'message' => "Hoy solo tienes {$activeCatalogCount} opción(es) activa(s) en tu catálogo. Los negocios que muestran al menos 5 {$itemNoun} (incluyendo un paquete premium) logran un ticket promedio más alto. ¿Agregamos uno ahora?",
                'actions' => [
                    [
                        'label' => '📦 Ir a Servicios y Productos',
                        'type' => 'tab',
                        'value' => 'catalogo',
                    ],
                ],
            ];
        }

        // 5. Local SEO & Google Maps reviews
        if ($business->isFeatureEnabled('google_maps')) {
            $initiatives[] = [
                'id' => 'boost_gmaps',
                'priority' => 65,
                'badge' => 'Clientes orgánicos',
                'title' => 'Atraer clientes gratis con Google Maps',
                'message' => "Para atraer clientes nuevos todos los días sin pagar pauta, Google Maps y las reseñas 5★ son el canal más rentable. Puedo actualizar tu ficha SEO y dejarte listo el QR de reseñas para mostrador. ¿Lo hacemos?",
                'actions' => [
                    [
                        'label' => '📍 Actualizar Kit Google Maps',
                        'type' => 'prompt',
                        'value' => 'Actualiza mi kit de Google Maps y reseñas',
                    ],
                    [
                        'label' => '📱 Ver QR de reseñas',
                        'type' => 'tab',
                        'value' => 'canales',
                    ],
                ],
            ];
        }

        // 6. Always-available growth & retention lever
        $salesWeekFormatted = number_format((float) $metrics['sales_week'], 2);
        $initiatives[] = [
            'id' => 'scale_social',
            'priority' => 50,
            'badge' => 'Escalar ventas',
            'title' => 'Impulsar alcance en redes sociales',
            'message' => "En los últimos 7 días {$business->name} suma \${$salesWeekFormatted} y {$pageViews7d} visita(s) en su sitio web. ¿Creamos un anuncio visual de «{$starItem}» para publicar en Facebook, Instagram y TikTok y mantener el flujo de clientes?",
            'actions' => [
                [
                    'label' => "🎨 Crear anuncio de {$starItem}",
                    'type' => 'prompt',
                    'value' => "Créame un anuncio llamativo de {$starItem} para publicar hoy en mis redes sociales",
                ],
                [
                    'label' => '📊 Consultar métricas',
                    'type' => 'prompt',
                    'value' => '¿Cuánto vendí hoy?',
                ],
            ],
        ];

        usort($initiatives, fn (array $a, array $b) => $b['priority'] <=> $a['priority']);

        return $initiatives;
    }

    private function buildDemandInitiative(
        Business $business,
        string $owner,
        string $starItem,
        array $metrics,
        int $pageViews7d
    ): array {
        if ($business->branch === 'estetica') {
            $citas = (int) ($metrics['upcoming_appointments'] ?? 0);

            return [
                'id' => 'fill_agenda',
                'priority' => 100,
                'badge' => 'Oportunidad hoy',
                'title' => 'Llenar espacios libres en tu agenda',
                'message' => "¡Hola {$owner}! Revisé {$business->name} y hoy tienes {$citas} cita(s) próxima(s) con espacios disponibles. Podemos llenar la agenda lanzando un anuncio IA o una promo rápida de «{$starItem}». ¿Cuál prefieres que lance ahora?",
                'actions' => [
                    [
                        'label' => "🎨 Crear anuncio de {$starItem}",
                        'type' => 'prompt',
                        'value' => "Créame un anuncio atractivo para redes promocionando {$starItem} con 20% de descuento hoy",
                    ],
                    [
                        'label' => '🏷️ Publicar promo 20%',
                        'type' => 'prompt',
                        'value' => "Crea una promoción de 20% de descuento en {$starItem} para llenar agenda hoy",
                    ],
                    [
                        'label' => '📅 Agendar cita',
                        'type' => 'tab',
                        'value' => 'operacion',
                    ],
                ],
            ];
        }

        if ($business->branch === 'comandas') {
            $orders = (int) ($metrics['orders_today'] ?? 0);

            return [
                'id' => 'activate_kitchen',
                'priority' => 100,
                'badge' => 'Oportunidad hoy',
                'title' => 'Activar pedidos en cocina',
                'message' => "¡Hola {$owner}! Hoy llevamos {$orders} comanda(s) en {$business->name}. Para activar el flujo en esta hora, ¿te creo un anuncio de combo con «{$starItem}» o publicamos una oferta en tu menú QR?",
                'actions' => [
                    [
                        'label' => '🎨 Crear anuncio combo',
                        'type' => 'prompt',
                        'value' => "Créame un anuncio de combo especial con {$starItem} para publicar hoy en redes",
                    ],
                    [
                        'label' => '🏷️ Publicar promo 2x1',
                        'type' => 'prompt',
                        'value' => "Crea una promoción 2x1 en {$starItem} para hoy",
                    ],
                    [
                        'label' => '📱 Ver Menú QR',
                        'type' => 'tab',
                        'value' => 'operacion',
                    ],
                ],
            ];
        }

        $orders = (int) ($metrics['orders_today'] ?? 0);

        return [
            'id' => 'convert_store_visits',
            'priority' => 100,
            'badge' => 'Oportunidad hoy',
            'title' => 'Convertir visitas en ventas hoy',
            'message' => "¡Hola {$owner}! Hoy registras {$orders} venta(s) en {$business->name} y {$pageViews7d} visita(s) en tu tienda esta semana. ¿Lanzamos una oferta relámpago de «{$starItem}» o un anuncio en redes para cerrar ventas hoy?",
            'actions' => [
                [
                    'label' => "🎨 Anuncio de {$starItem}",
                    'type' => 'prompt',
                    'value' => "Créame un anuncio para redes destacando {$starItem} con envío gratis o 15% hoy",
                ],
                [
                    'label' => '🏷️ Promo 15% hoy',
                    'type' => 'prompt',
                    'value' => "Crea una promoción de 15% de descuento en {$starItem} solo por hoy",
                ],
                [
                    'label' => '💳 Registrar cobro',
                    'type' => 'tab',
                    'value' => 'ventas',
                ],
            ],
        ];
    }
}
