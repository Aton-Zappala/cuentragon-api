<?php

declare(strict_types=1);

namespace App\Books;

final class GoogleBooksClient implements BookSource
{
    private readonly \Closure $httpGet;

    /** @param \Closure|null $httpGet Sustituye a JsonHttp::get en los tests. */
    public function __construct(private readonly string $apiKey, ?\Closure $httpGet = null)
    {
        $this->httpGet = $httpGet ?? JsonHttp::get(...);
    }

    public function search(?string $isbn13, string $title, string $author, int $limit): array
    {
        if ($isbn13 !== null) {
            $query = ['q' => "isbn:{$isbn13}"];
        } else {
            $terms = [];
            if ($title !== '') {
                $terms[] = 'intitle:"' . str_replace('"', '', $title) . '"';
            }
            if ($author !== '') {
                $terms[] = 'inauthor:"' . str_replace('"', '', $author) . '"';
            }
            $query = ['q' => implode(' ', $terms), 'langRestrict' => 'es'];
        }

        $data = ($this->httpGet)(
            'https://www.googleapis.com/books/v1/volumes',
            $query + ['maxResults' => $limit, 'printType' => 'books'],
            // En cabecera y no en la URL, para que la key no acabe en logs.
            ["X-Goog-Api-Key: {$this->apiKey}"]
        );

        return array_map(fn (array $item) => $this->toBook($item['volumeInfo'] ?? []), $data['items'] ?? []);
    }

    private function toBook(array $info): array
    {
        $isbn13 = null;
        foreach ($info['industryIdentifiers'] ?? [] as $identifier) {
            $isbn13 ??= Isbn::toIsbn13((string) ($identifier['identifier'] ?? ''));
        }

        $cover = $info['imageLinks']['thumbnail'] ?? null;

        return [
            'title' => $info['title'] ?? null,
            'authors' => $info['authors'] ?? [],
            'isbn10' => $isbn13 !== null ? Isbn::toIsbn10($isbn13) : null,
            'isbn13' => $isbn13,
            'publisher' => $info['publisher'] ?? null,
            'publishedDate' => $info['publishedDate'] ?? null,
            // Google devuelve 0 cuando no conoce el número de páginas.
            'pages' => ($info['pageCount'] ?? 0) ?: null,
            'language' => $info['language'] ?? null,
            'description' => $info['description'] ?? null,
            'categories' => $info['categories'] ?? [],
            // Es una miniatura, pero los tamaños mayores ("zoom") a veces devuelven una imagen de
            // "no disponible" o una página en blanco en lugar de la portada.
            'coverUrl' => $cover !== null ? preg_replace('#^http://#', 'https://', $cover) : null,
            'fallbackCoverUrl' => null,
            'sources' => ['google'],
        ];
    }
}
