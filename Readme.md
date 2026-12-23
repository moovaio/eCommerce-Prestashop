# Moova para PrestaShop

Cotiza los envíos de Moova en el checkout, crea el envío con cada pedido y mantiene sincronizados los estados.

## Requisitos

- PrestaShop 8.0 a 9.2.
- Las tiendas con PrestaShop 1.7 siguen en la versión 1.2.6 del módulo.
- PHP con la extensión `curl`.

## Instalación

1. Generá el zip:

   ```bash
   git archive --prefix=moova/ -o moova.zip HEAD
   ```

2. Subilo en Módulos › Gestor de módulos › Subir un módulo.
3. Abrí Moova › Configuración y completá los cinco pasos.

Para actualizar desde 1.2.x se sube el mismo zip: conserva credenciales, origen, precios, zonas y estados.

El precio «Multiply» de la 1.2.5 ya no existe: esas tiendas pasan a cobrar la tarifa de Moova y tienen que revisar el paso Checkout.

## Instancia local

Requiere Docker.

```bash
docker compose -f .docker/docker-compose.yml up -d
```

- Tienda: http://localhost:8092
- Panel: http://localhost:8092/admin-dev (`demo@prestashop.com` / `prestashop_demo`)
- Webhook: Moova tiene que poder llegar a la tienda; en local hace falta un túnel.

Instalar o actualizar el módulo:

```bash
docker compose -f .docker/docker-compose.yml exec -u www-data prestashop php bin/console prestashop:module install moova
```

Probar la versión mínima:

```bash
PS_VERSION=8.0.5-8.1-apache PS_PORT=8080 docker compose -p moova-ps8 -f .docker/docker-compose.yml up -d
```
