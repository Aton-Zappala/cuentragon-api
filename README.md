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

Antes de levantar, crea `.env` a partir de `.env.example` con los datos de MySQL y SMTP (el fichero está en `.gitignore`).

## Base de datos

No hay migraciones: los scripts de `database/` se ejecutan a mano en MySQL.

- `database/users.sql`: tabla `users`.

## Endpoints

- `GET /test`
- `POST /add_level`: body JSON `{"name": "Nivel 1", "course": 4}` (`course`: entero del 1 al 6) → `201 {"status":"ok","levelID":123}`. Devuelve `400` si faltan parámetros o no son válidos.

- `POST /update_level`: body JSON `{"levelID": 123, "name": "Nivel 1b", "course": 5}`. `levelID` es obligatorio; `name` y `course` son opcionales pero debe venir al menos uno. → `200 {"status":"ok","levelID":123}`, `400` si los parámetros no son válidos, `404` si el `levelID` no existe.

- `GET /get_levels`: lista todos los niveles ordenados por `levelID` → `200 {"status":"ok","levels":[{"levelID":1,"name":"Nivel 1","course":4}, ...]}` (lista vacía si no hay registros).

- `POST /add_user`: body JSON `{"name": "Ana", "surname": "Pérez", "email": "ana@example.com"}` → `201 {"status":"ok","userID":1}`. El usuario no elige contraseña: se genera una temporal numérica de 8 dígitos, válida 5 minutos, y se envía al email registrado (no se devuelve en la respuesta). `400` si los parámetros no son válidos, `409` si el email ya está registrado, `500` si falla la base de datos o el envío del email (en ese caso el usuario no se crea).

```bash
curl -X POST http://localhost:8001/add_level -H "Content-Type: application/json" -d '{"name":"Nivel 1","course":4}'
```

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
- `.env` no se despliega desde CI: súbelo a mano a la raíz del proyecto en el servidor (junto a `composer.json`, **fuera** de `public/`, para que no sea accesible por web).
