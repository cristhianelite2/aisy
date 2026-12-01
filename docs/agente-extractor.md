# Agente extractor de clientes (Antigravity)

Aisy no navega Google Maps: lo hace el agente de Antigravity y le manda a Aisy lo que encontró.
Aisy guarda solo los negocios con página propia, ignora repetidos y a quien pidió no ser contactado,
y analiza cada sitio en segundo plano.

## Prompt para el agente

Copia esto en Antigravity y cambia el giro y el municipio:

```text
Abre Google Maps y busca "estéticas en Ecatepec de Morelos, Estado de México".
Recorre la lista de resultados (desplázate hasta que no carguen más, máximo 120 negocios).
Para cada negocio abre su ficha y anota:
- nombre
- sitio_web (el botón "Sitio web"; si no tiene, déjalo vacío)
- telefono
- direccion
- calificacion (número de estrellas, ej. 4.6)
- resenas (número de reseñas)
- maps_url (la URL de la ficha en la barra de direcciones)

Reglas:
- No inicies sesión ni llenes formularios.
- Si Google muestra un CAPTCHA o un aviso de tráfico inusual, detente y avísame.
- Espera 2 o 3 segundos entre fichas.
- No inventes datos: si un campo no aparece, déjalo vacío.

Al terminar, arma este JSON (giro en minúsculas, sin acentos):

{
  "municipio": "Ecatepec",
  "giro": "estetica",
  "negocios": [
    {"nombre": "...", "sitio_web": "...", "telefono": "...", "direccion": "...",
     "calificacion": 4.6, "resenas": 120, "maps_url": "https://www.google.com/maps/place/..."}
  ]
}

Y envíalo con:

curl -X POST https://aisy.ceballosleon.com/api/prospectos \
  -H "Authorization: Bearer <PROSPECTS_IMPORT_TOKEN>" \
  -H "Content-Type: application/json" \
  --data @negocios.json

Muéstrame la respuesta ({"created":…, "duplicates":…, "without_site":…}).
```

`<PROSPECTS_IMPORT_TOKEN>` está en el `.env` de Aisy. Si prefieres no darle el token al agente,
pega el JSON en **/admin/prospectos → Importar del agente extractor**.

## Giros

`estetica`, `comandas` y `tienda` ya tienen mensaje y demo propios. Cualquier otro giro
(ej. `dentista`) también se acepta y usa el mensaje genérico; para darle su propio argumento
de venta, agrégalo en `config/aisy.php` → `prospecting.giros`.
