<?php

declare(strict_types=1);

namespace App\Books;

use RuntimeException;

final class BookSearch
{
    /** @param non-empty-list<BookSource> $sources Por orden de prioridad. */
    public function __construct(private readonly array $sources)
    {
    }

    /** Open Library siempre; Google Books solo si hay GOOGLE_BOOKS_API_KEY. */
    public static function fromEnv(): self
    {
        $sources = [new OpenLibraryClient($_ENV['BOOKS_CONTACT_EMAIL'] ?? '')];

        $googleKey = $_ENV['GOOGLE_BOOKS_API_KEY'] ?? '';
        if ($googleKey !== '') {
            $sources[] = new GoogleBooksClient($googleKey);
        }

        return new self($sources);
    }

    /**
     * @return list<array<string, mixed>>
     * @throws RuntimeException Si fallan todas las fuentes.
     */
    public function search(?string $isbn13, string $title, string $author, int $limit): array
    {
        $results = [];
        foreach ($this->sources as $source) {
            try {
                $results[] = $source->search($isbn13, $title, $author, $limit);
            } catch (RuntimeException $e) {
                error_log('BookSearch: ' . $source::class . ': ' . $e->getMessage());
            }
        }

        if ($results === []) {
            throw new RuntimeException('Han fallado todas las fuentes de libros');
        }

        $books = [];
        // Se alternan las fuentes para que la primera no agote el límite ella sola.
        for ($i = 0; $i < $limit; $i++) {
            foreach ($results as $sourceBooks) {
                if (!isset($sourceBooks[$i])) {
                    continue;
                }
                $book = $sourceBooks[$i];
                if ($isbn13 !== null && $book['isbn13'] !== $isbn13) {
                    continue;
                }
                if ($book['isbn13'] === null) {
                    $books[] = $book;
                    continue;
                }
                $key = 'isbn' . $book['isbn13'];
                $books[$key] = isset($books[$key]) ? $this->merge($books[$key], $book) : $book;
            }
        }

        return array_map($this->resolveCover(...), array_slice(array_values($books), 0, $limit));
    }

    /** Completa los campos vacíos del primer libro con los del segundo. */
    private function merge(array $book, array $other): array
    {
        foreach ($other as $field => $value) {
            if ($book[$field] === null || $book[$field] === []) {
                $book[$field] = $value;
            }
        }
        $book['sources'] = array_values(array_unique([...$book['sources'], ...$other['sources']]));

        return $book;
    }

    /** Sin portada propia en ninguna fuente, usa la de otra edición. */
    private function resolveCover(array $book): array
    {
        $book['coverUrl'] ??= $book['fallbackCoverUrl'];
        unset($book['fallbackCoverUrl']);

        return $book;
    }
}
