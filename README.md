# Cuentragon API

API en FastAPI.

## Levantar en local

```bash
docker compose up --build
```

- Endpoint de test: http://localhost:8000/test
- Documentación (Swagger): http://localhost:8000/docs

El código de `app/` se monta como volumen y uvicorn corre con `--reload`, así que los cambios se aplican sin reconstruir la imagen.
