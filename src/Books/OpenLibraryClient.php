<?php

declare(strict_types=1);

namespace App\Books;

final class OpenLibraryClient implements BookSource
{
    /** Los campos "key" no se usan, pero sin ellos Open Library devuelve "editions" vacío. */
    private const FIELDS = 'key,title,author_name,subject,cover_i,editions,editions.key,editions.title,editions.isbn,'
        . 'editions.language,editions.publisher,editions.publish_date,editions.cover_i';

    private const MAX_CATEGORIES = 10;

    /** Open Library usa códigos de idioma de 3 letras; la API devuelve los de 2 (como Google Books). */
    private const LANGUAGES = [
        'spa' => 'es', 'cat' => 'ca', 'glg' => 'gl', 'baq' => 'eu', 'eng' => 'en',
        'fre' => 'fr', 'ger' => 'de', 'ita' => 'it', 'por' => 'pt',
    ];

    private readonly \Closure $httpGet;

    /**
     * Con email de contacto, Open Library permite 3 peticiones por segundo en lugar de 1.
     *
     * @param \Closure|null $httpGet Sustituye a JsonHttp::get en los tests.
     */
    public function __construct(private readonly string $contactEmail = '', ?\Closure $httpGet = null)
    {
        $this->httpGet = $httpGet ?? JsonHttp::get(...);
    }

    public function search(?string $isbn13, string $title, string $author, int $limit): array
    {
        $criteria = $isbn13 !== null
            ? ['isbn' => $isbn13]
            : array_filter(['title' => $title, 'author' => $author], fn (string $value) => $value !== '');

        $userAgent = $this->contactEmail !== '' ? "Cuentragon ({$this->contactEmail})" : 'php-curl';

        $data = ($this->httpGet)(
            'https://openlibrary.org/search.json',
            // "lang" no filtra: solo da preferencia a la edición en español de cada obra.
            $criteria + ['lang' => 'es', 'limit' => $limit, 'fields' => self::FIELDS],
            ["User-Agent: {$userAgent}"]
        );

        return array_map(fn (array $work) => $this->toBook($work, $isbn13), $data['docs'] ?? []);
    }

    private function toBook(array $work, ?string $requestedIsbn): array
    {
        $edition = $work['editions']['docs'][0] ?? [];

        $isbns = array_values(array_filter(array_map(Isbn::toIsbn13(...), $edition['isbn'] ?? [])));
        $isbn13 = in_array($requestedIsbn, $isbns, true) ? $requestedIsbn : ($isbns[0] ?? null);

        $language = $edition['language'][0] ?? null;

        return [
            'title' => $edition['title'] ?? $work['title'] ?? null,
            'authors' => $work['author_name'] ?? [],
            'isbn10' => $isbn13 !== null ? Isbn::toIsbn10($isbn13) : null,
            'isbn13' => $isbn13,
            'publisher' => $edition['publisher'][0] ?? null,
            'publishedDate' => $edition['publish_date'][0] ?? null,
            // La búsqueda de Open Library no incluye ni las páginas de la edición ni la sinopsis.
            'pages' => null,
            'language' => self::LANGUAGES[$language] ?? $language,
            'description' => null,
            'categories' => array_slice($work['subject'] ?? [], 0, self::MAX_CATEGORIES),
            'coverUrl' => self::coverUrl($edition['cover_i'] ?? null),
            'fallbackCoverUrl' => self::coverUrl($work['cover_i'] ?? null),
            'sources' => ['openlibrary'],
        ];
    }

    private static function coverUrl(?int $coverId): ?string
    {
        return $coverId !== null ? "https://covers.openlibrary.org/b/id/{$coverId}-L.jpg" : null;
    }
}
