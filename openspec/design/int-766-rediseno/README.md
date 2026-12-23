# Diseño de INT-766: módulo Moova para PrestaShop

- Epic: https://moova1.atlassian.net/browse/INT-766
- Copia del lienzo https://claude.ai/artifact/8rC757HVpRqdBuJbe2dh5F (versión `1798014119-514d`, 2026-12-23).
- Si el lienzo cambia, regenerar esta carpeta.
- Cómo trabajar el epic: [PEDIDO.md](PEDIDO.md).

## Pantallas

| Ticket | Pantalla | Captura | Fuente |
|---|---|---|---|
| INT-769 | Barra de 5 pasos y pie con Volver, Guardar y Continuar | `capturas/02-origen.png` | `fuente/Origen.dc.html` |
| INT-769 | Diálogo al salir con cambios sin guardar | `capturas/10-cambios-sin-guardar.png` | `fuente/SinGuardar.dc.html` |
| INT-770 | Paso 1 Conectar, sin probar | `capturas/01-conectar.png` | `fuente/Main.dc.html` |
| INT-770 | Paso 1 Conectar, conexión correcta | `capturas/01-conectar-conexion-correcta.png` | `fuente/Main.dc.html` |
| INT-770 | Paso 1 Conectar, error | `capturas/01-conectar-error.png` | `fuente/Main.dc.html` |
| INT-771 | Paso 2 Origen, con el link "Ver en Google Maps" | `capturas/02-origen.png` | `fuente/Origen.dc.html` |
| INT-772 | Paso 3 Checkout y precios: un bloque por tipo de envío | `capturas/03-checkout-y-precios.png` | `fuente/Checkout.dc.html` |
| INT-772 | Paso 3, Día siguiente abierto con precio fijo | `capturas/03-checkout-dia-siguiente-abierto.png` | `fuente/Checkout.dc.html` |
| INT-772 | Paso 3, tarifa con tope, un tipo apagado y zona sin envíos | `capturas/03-checkout-tarifa-con-tope-y-un-tipo-apagado.png` | `fuente/Checkout.dc.html` |
| INT-772 | Paso 3, opciones avanzadas abiertas (Google Maps y mapeo de dirección) | `capturas/03-checkout-opciones-avanzadas.png` | `fuente/Checkout.dc.html` |
| INT-773 | Paso 4 Estados | `capturas/04-estados.png` | `fuente/Estados.dc.html` |
| INT-774 | Paso 5 Probar, antes de cotizar | `capturas/05-probar-cotizacion.png` | `fuente/Listo.dc.html` |
| INT-774 | Paso 5 Probar, con resultado | `capturas/05-probar-cotizacion-resultado.png` | `fuente/Listo.dc.html` |
| INT-775 | Inicio, pasos en curso | `capturas/06-inicio.png` | `fuente/Inicio.dc.html` |
| INT-775 | Inicio, 5 pasos completos | `capturas/06-inicio-completo.png` | `fuente/Inicio.dc.html` |
| INT-778 | Lista de pedidos, con pedidos seleccionados | `capturas/07-pedidos-lista.png` | `fuente/Pedidos.dc.html` |
| INT-778 | Lista de pedidos, resultado de crear envíos en lote | `capturas/07-pedidos-lista-resultado-en-lote.png` | `fuente/Pedidos.dc.html` |
| INT-777 | Pedido sin envío | `capturas/08-pedido-sin-envio.png` | `fuente/Pedido.dc.html` |
| INT-777 | Pedido, no se pudo crear el envío | `capturas/08-pedido-no-se-pudo-crear.png` | `fuente/Pedido.dc.html` |
| INT-777 | Pedido con envío creado | `capturas/08-pedido-envio-creado.png` | `fuente/Pedido.dc.html` |
| INT-777 | Pedido listo para retirar | `capturas/08-pedido-listo-para-retirar.png` | `fuente/Pedido.dc.html` |
| INT-777 | Los 4 estados de la caja de Moova | `capturas/09-caja-de-moova-estados.png` | `fuente/Caja.dc.html` |

Sin pantalla en el diseño: INT-767 (compatibilidad), INT-768 (tipos de envío), INT-776 (Registros) e INT-779 (seguridad).

## Pasos y botones

Una captura muestra un solo estado; esto vale para todos.

- La barra de 5 pasos va arriba en las cinco pantallas de Configuración.
- Se ve en una tienda nueva, a mitad de la configuración y con los 5 pasos completos.
- No hay pestañas ni un asistente que desaparezca al terminar.
- Pasos 1 a 4: "← Volver", "Guardar" y "Continuar →" en el pie, siempre.
- Paso 5: "← Volver" y "Terminar".
- "Guardar" se queda en el paso; "Continuar →" guarda y avanza; "← Volver" no guarda.
- Paso 1: "Guardar" y "Continuar →" deshabilitados hasta probar la conexión.
- El resto de las reglas está en INT-769.

## Sobre los archivos

- Capturas: 1280 px de ancho, render estático de la fuente.
- Fuente: HTML y CSS exactos de cada pantalla (textos, colores, medidas).
- Los `{{…}}` y `<sc-if>` de la fuente son los estados interactivos del lienzo.
- El logo de la fuente (`/_blob/…`) solo carga dentro del lienzo.
- La barra lateral oscura representa el back office de PrestaShop: de ahí solo se implementa la entrada "Moova" con Inicio, Configuración y Registros.
- Los datos (Lumen Hogar, precios, pedidos) son de ejemplo.
- Esta carpeta no va en el zip del módulo que se publica.
