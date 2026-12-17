<?php

declare(strict_types=1);

namespace App\Tests\Books;

use App\Books\GoogleBooksClient;
use PHPUnit\Framework\TestCase;

final class GoogleBooksClientTest extends TestCase
{
    /** @var array{url: string, query: array, headers: array} */
    private array $request;

    public function testConvierteElVolumenAlFormatoComun(): void
    {
        $books = $this->client(['items' => [['volumeInfo' => [
            'title' => 'Donde viven los monstruos',
            'authors' => ['Maurice Sendak'],
            'publisher' => 'Alfaguara',
            'publishedDate' => '2003',
            'description' => 'Sinopsis',
            'industryIdentifiers' => [
                ['type' => 'OTHER', 'identifier' => 'UOM:39015'],
                ['type' => 'ISBN_10', 'identifier' => '8420465569'],
            ],
            'pageCount' => 37,
            'categories' => ['Fantasy'],
            'imageLinks' => ['thumbnail' => 'http://books.google.com/portada?id=1'],
            'language' => 'es',
        ]]]])->search('9788420465562', '', '', 10);

        self::assertSame([[
            'title' => 'Donde viven los monstruos',
            'authors' => ['Maurice Sendak'],
            'isbn10' => '8420465569',
            'isbn13' => '9788420465562',
            'publisher' => 'Alfaguara',
            'publishedDate' => '2003',
            'pages' => 37,
            'language' => 'es',
            'description' => 'Sinopsis',
            'categories' => ['Fantasy'],
            'coverUrl' => 'https://books.google.com/portada?id=1',
            'fallbackCoverUrl' => null,
            'sources' => ['google'],
        ]], $books);
    }

    public function testLosDatosQueFaltanVanVacios(): void
    {
        $book = $this->client(['items' => [['volumeInfo' => ['title' => 'Solo título', 'pageCount' => 0]]]])
            ->search(null, 'x', '', 10)[0];

        self::assertSame([], $book['authors']);
        self::assertSame([], $book['categories']);
        foreach (['isbn10', 'isbn13', 'publisher', 'publishedDate', 'pages', 'language', 'description', 'coverUrl'] as $field) {
            self::assertNull($book[$field], $field);
        }
    }

    /** Google omite "items" cuando no encuentra nada. */
    public function testSinResultadosDevuelveListaVacia(): void
    {
        self::assertSame([], $this->client(['totalItems' => 0])->search(null, 'x', '', 10));
    }

    public function testBuscaPorIsbnSinFiltrarPorIdioma(): void
    {
        $this->client([])->search('9788420465562', 'título', '', 5);

        self::assertSame('isbn:9788420465562', $this->request['query']['q']);
        self::assertSame(5, $this->request['query']['maxResults']);
        self::assertArrayNotHasKey('langRestrict', $this->request['query']);
    }

    public function testBuscaPorTituloYAutorEnEspanol(): void
    {
        $this->client([])->search(null, 'el "gran" libro', 'Gloria Fuertes', 5);

        self::assertSame('intitle:"el gran libro" inauthor:"Gloria Fuertes"', $this->request['query']['q']);
        self::assertSame('es', $this->request['query']['langRestrict']);
    }

    public function testBuscaSoloPorAutor(): void
    {
        $this->client([])->search(null, '', 'Gloria Fuertes', 5);

        self::assertSame('inauthor:"Gloria Fuertes"', $this->request['query']['q']);
    }

    public function testLaKeyViajaEnLaCabeceraYNoEnLaUrl(): void
    {
        $this->client([])->search(null, 'x', '', 5);

        self::assertSame(['X-Goog-Api-Key: clave-de-test'], $this->request['headers']);
        self::assertStringNotContainsString(
            'clave-de-test',
            $this->request['url'] . http_build_query($this->request['query'])
        );
    }

    private function client(array $response): GoogleBooksClient
    {
        return new GoogleBooksClient('clave-de-test', function (string $url, array $query, array $headers) use ($response): array {
            $this->request = ['url' => $url, 'query' => $query, 'headers' => $headers];

            return $response;
        });
    }
}
