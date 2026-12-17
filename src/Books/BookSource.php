<?php

declare(strict_types=1);

namespace App\Books;

use RuntimeException;

interface BookSource
{
    /**
     * Busca por ISBN-13 o, si es null, por título y/o autor.
     *
     * @return list<array<string, mixed>> Libros en el formato común de la API, más "fallbackCoverUrl":
     *     portada de otra edición, que BookSearch usa solo si ninguna fuente tiene la del libro.
     * @throws RuntimeException Si la fuente no responde correctamente.
     */
    public function search(?string $isbn13, string $title, string $author, int $limit): array;
}
