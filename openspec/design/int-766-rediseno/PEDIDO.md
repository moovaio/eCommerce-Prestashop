# Pedido: implementar INT-766

## Qué hay que hacer

- Implementar el epic INT-766 completo en este repo (`moovaio/eCommerce-Prestashop`).
- Son 13 tickets, INT-767 a INT-779.
- Terminado = se cumplen los criterios de aceptación de cada ticket y los del epic.

## Dónde está cada cosa

- Epic: https://moova1.atlassian.net/browse/INT-766
- Alcance y criterios de cada parte: su ticket en Jira.
- Pantallas: [README.md](README.md), con el ticket, la captura y la fuente HTML de cada una.
- Ante una diferencia entre una captura y un ticket, vale el ticket.

## Orden de trabajo

1. INT-767: compatibilidad con la última versión de PrestaShop, instancia local y versión mínima soportada.
2. INT-768: tipos `regular` y `next_day`, un transportista por tipo y baja de `prestashop_24_horas_max`.
3. INT-769: menú "Moova", barra de 5 pasos, pie con Volver, Guardar y Continuar, y aviso de cambios sin guardar.
4. INT-770: paso 1, Conectar.
5. INT-771: paso 2, Origen.
6. INT-772: paso 3, Checkout y precios.
7. INT-773: paso 4, Estados.
8. INT-774: paso 5, Probar.
9. INT-775: Inicio.
10. INT-776: Registros.
11. INT-777: caja de Moova dentro del pedido.
12. INT-778: columna de Moova y acciones en lote en la lista de pedidos.
13. INT-779: análisis de seguridad, con el informe en `openspec/seguridad/int-766.md`.

## Reglas

- Rama de trabajo: `INT-766-rediseno-prestashop`.
- Los 4 archivos que ya estaban modificados sin commitear son de Axel: no commitearlos ni descartarlos sin preguntar.
- Un commit por ticket, con su clave en el mensaje.
- Cada pantalla se verifica en la instancia local contra su captura antes de dar el ticket por terminado.
- La barra de pasos y los botones del pie se verifican en tres estados: tienda nueva, a mitad de la configuración y configuración completa.
- Las decisiones abiertas están en "Dependencias / riesgos" de cada ticket: si una frena un ticket, preguntar y seguir con el resto.
- No se hace push ni se abre un PR sin que lo pidan.
