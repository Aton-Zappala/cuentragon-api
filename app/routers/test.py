from fastapi import APIRouter

router = APIRouter(tags=["test"])


@router.get("/test")
def test() -> dict[str, str]:
    return {"status": "ok", "message": "Cuentragon API funcionando"}
