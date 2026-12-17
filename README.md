# Cuentragon API

API en PHP con [Slim 4](https://www.slimframework.com/).

## Estructura

- `public/index.php`: front controller (el document root del servidor apunta a `public/`).
- `src/routes.php`: definición de rutas.
- `src/Action/`: handlers de cada endpoint.
- `src/Books/`: búsqueda de libros en APIs externas.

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

- `GET /search_books`: busca libros en Open Library y Google Books. Query: `isbn` (ISBN-10 o 13, con o sin guiones), `title` y/o `author`; si viene `isbn`, se ignoran los otros dos. `limit` es opcional (1 a 20, por defecto 10). → `200` con los libros encontrados (lista vacía si no hay), `400` si los parámetros no son válidos, `502` si no responde ninguna fuente. Los datos desconocidos van como `null` o `[]`; `publishedDate` es texto libre (`"2009"`, `"2009-09-22"`, `"June 1983"`). `coverUrl` es la portada de esa edición o, si ninguna fuente la tiene, la de otra edición del mismo libro.

```json
{"status": "ok", "total": 1, "books": [{"title": "Donde Viven Los Monstruos", "authors": ["Maurice Sendak"], "isbn10": "8420465569", "isbn13": "9788420465562", "publisher": "Ediciones Alfaguara", "publishedDate": "2002", "pages": 37, "language": "es", "description": "...", "categories": ["Fantasy"], "coverUrl": "https://covers.openlibrary.org/b/id/8217418-L.jpg", "sources": ["openlibrary", "google"]}]}
```

Variables opcionales en `.env`: `GOOGLE_BOOKS_API_KEY` (sin ella solo se usa Open Library, que no da sinopsis ni páginas) y `BOOKS_CONTACT_EMAIL` (se envía a Open Library y sube su límite de 1 a 3 peticiones por segundo).

```bash
curl -X POST http://localhost:8001/add_level -H "Content-Type: application/json" -d '{"name":"Nivel 1","course":4}'
curl "http://localhost:8001/search_books?isbn=9788420465562"
```

`public/` y `src/` se montan como volumen, así que los cambios se ven al recargar sin reconstruir la imagen.
Si se añaden dependencias en `composer.json`, hay que reconstruir: `docker compose up --build`.

## Tests

Con la API levantada (la primera vez, con `--build`, para que la imagen incluya PHPUnit):

```bash
docker compose exec api composer test
```

Están en `tests/`. No usan `.env`, MySQL, SMTP ni internet: las APIs de libros se simulan y los niveles se prueban con SQLite en memoria.

También se ejecutan en cada push a `develop`: si alguno falla, no se despliega.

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
