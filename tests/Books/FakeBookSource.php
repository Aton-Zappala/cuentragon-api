<?php

declare(strict_types=1);

namespace App\Tests\Books;

use App\Books\BookSource;
use RuntimeException;

/** Fuente de libros en memoria; con null simula que el servicio está caído. */
final class FakeBookSource implements BookSource
{
    /** @var list<array{?string, string, string, int}> Argumentos de cada búsqueda recibida. */
    public array $searches = [];

    public function __construct(private readonly ?array $books)
    {
    }

    public function search(?string $isbn13, string $title, string $author, int $limit): array
    {
        $this->searches[] = [$isbn13, $title, $author, $limit];

        return $this->books ?? throw new RuntimeException('Servicio caído');
    }

    /** Completa con valores vacíos los campos que no se indiquen. */
    public static function book(array $fields): array
    {
        return $fields + [
            'title' => null, 'authors' => [], 'isbn10' => null, 'isbn13' => null, 'publisher' => null,
            'publishedDate' => null, 'pages' => null, 'language' => null, 'description' => null,
            'categories' => [], 'coverUrl' => null, 'fallbackCoverUrl' => null, 'sources' => [],
        ];
    }
}
