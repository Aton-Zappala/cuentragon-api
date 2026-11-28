# Cuentragon API

API en PHP con [Slim 4](https://www.slimframework.com/).

## Estructura

- `public/index.php`: front controller (el document root del servidor apunta a `public/`).
- `src/routes.php`: definición de rutas.
- `src/Action/`: handlers de cada endpoint.

## Levantar en local

```bash
docker compose up --build
```

- Endpoint de test: http://localhost:8001/test

`public/` y `src/` se montan como volumen, así que los cambios se ven al recargar sin reconstruir la imagen.
Si se añaden dependencias en `composer.json`, hay que reconstruir: `docker compose up --build`.

## Añadir dependencias

`composer.lock` se versiona. Tras cambiar `composer.json`:

```bash
docker compose run --rm -v ./:/app -w /app api composer update
docker compose up --build
```

> Los ficheros PHP deben guardarse en UTF-8 **sin BOM** (si no, `declare(strict_types=1)` falla).

## Despliegue en Strato

- La raíz del dominio/subdominio debe apuntar a la carpeta `public/`.
- `vendor/` no se versiona: hay que ejecutar `composer install --no-dev` antes de subir.
