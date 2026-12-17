<?php

declare(strict_types=1);

namespace App\Tests\Books;

use App\Books\OpenLibraryClient;
use PHPUnit\Framework\TestCase;

final class OpenLibraryClientTest extends TestCase
{
    /** @var array{url: string, query: array, headers: array} */
    private array $request;

    public function testConvierteLaEdicionAlFormatoComun(): void
    {
        $books = $this->client(['docs' => [[
            'key' => '/works/OL2568879W',
            'title' => 'Where the Wild Things Are',
            'author_name' => ['Maurice Sendak'],
            'subject' => ['Monstruos'],
            'cover_i' => 1,
            'editions' => ['docs' => [[
                'key' => '/books/OL13190421M',
                'title' => 'Donde viven los monstruos',
                'isbn' => ['8420465569'],
                'language' => ['spa'],
                'publisher' => ['Alfaguara'],
                'publish_date' => ['2002'],
                'cover_i' => 2,
            ]]],
        ]]])->search('9788420465562', '', '', 10);

        self::assertSame([[
            'title' => 'Donde viven los monstruos',
            'authors' => ['Maurice Sendak'],
            'isbn10' => '8420465569',
            'isbn13' => '9788420465562',
            'publisher' => 'Alfaguara',
            'publishedDate' => '2002',
            'pages' => null,
            'language' => 'es',
            'description' => null,
            'categories' => ['Monstruos'],
            'coverUrl' => 'https://covers.openlibrary.org/b/id/2-L.jpg',
            'fallbackCoverUrl' => 'https://covers.openlibrary.org/b/id/1-L.jpg',
            'sources' => ['openlibrary'],
        ]], $books);
    }

    public function testSinEdicionUsaLosDatosDeLaObraYDejaVacioElResto(): void
    {
        $book = $this->searchOne(['title' => 'Obra', 'cover_i' => 1, 'editions' => ['docs' => []]]);

        self::assertSame('Obra', $book['title']);
        self::assertNull($book['coverUrl']);
        self::assertSame('https://covers.openlibrary.org/b/id/1-L.jpg', $book['fallbackCoverUrl']);
        self::assertSame([], $book['authors']);
        self::assertSame([], $book['categories']);
        self::assertNull($book['isbn13']);
        self::assertNull($book['isbn10']);
    }

    public function testPrefiereElIsbnBuscadoCuandoLaEdicionTieneVarios(): void
    {
        $work = ['editions' => ['docs' => [['isbn' => ['9780307474728', '9788420465562']]]]];

        self::assertSame('9788420465562', $this->searchOne($work, '9788420465562')['isbn13']);
        self::assertSame('9780307474728', $this->searchOne($work)['isbn13']);
    }

    public function testDescartaLosIsbnNoValidosDeLaEdicion(): void
    {
        $work = ['editions' => ['docs' => [['isbn' => ['0000', '9788420465562']]]]];

        self::assertSame('9788420465562', $this->searchOne($work)['isbn13']);
    }

    public function testMantieneElCodigoDeUnIdiomaDesconocido(): void
    {
        self::assertSame('nor', $this->searchOne(['editions' => ['docs' => [['language' => ['nor']]]]])['language']);
    }

    public function testDevuelveComoMucho10Categorias(): void
    {
        self::assertCount(10, $this->searchOne(['subject' => array_fill(0, 30, 'Tema')])['categories']);
    }

    public function testSinResultadosDevuelveListaVacia(): void
    {
        self::assertSame([], $this->client(['docs' => []])->search(null, 'x', '', 10));
    }

    public function testBuscaPorIsbnIgnorandoTituloYAutor(): void
    {
        $this->client(['docs' => []])->search('9788420465562', 'título', 'autor', 5);

        self::assertSame('https://openlibrary.org/search.json', $this->request['url']);
        self::assertSame('9788420465562', $this->request['query']['isbn']);
        self::assertSame(5, $this->request['query']['limit']);
        self::assertArrayNotHasKey('title', $this->request['query']);
        self::assertArrayNotHasKey('author', $this->request['query']);
    }

    public function testSoloEnviaLosCriteriosRellenos(): void
    {
        $this->client(['docs' => []])->search(null, '', 'Gloria Fuertes', 5);

        self::assertSame('Gloria Fuertes', $this->request['query']['author']);
        self::assertArrayNotHasKey('title', $this->request['query']);
        self::assertArrayNotHasKey('isbn', $this->request['query']);
    }

    /** Sin los campos "key", Open Library devuelve "editions" vacío y se pierden ISBN, editorial y fecha. */
    public function testPideLosCamposKeyNecesariosParaRecibirEdiciones(): void
    {
        $this->client(['docs' => []])->search(null, 'x', '', 5);
        $fields = explode(',', $this->request['query']['fields']);

        self::assertContains('key', $fields);
        self::assertContains('editions.key', $fields);
    }

    public function testSoloSeIdentificaSiHayEmailDeContacto(): void
    {
        $this->client(['docs' => []], 'contacto@example.com')->search(null, 'x', '', 5);
        self::assertSame(['User-Agent: Cuentragon (contacto@example.com)'], $this->request['headers']);

        $this->client(['docs' => []])->search(null, 'x', '', 5);
        self::assertSame(['User-Agent: php-curl'], $this->request['headers']);
    }

    private function searchOne(array $work, ?string $isbn13 = null): array
    {
        return $this->client(['docs' => [$work]])->search($isbn13, 'x', '', 10)[0];
    }

    private function client(array $response, string $email = ''): OpenLibraryClient
    {
        return new OpenLibraryClient($email, function (string $url, array $query, array $headers) use ($response): array {
            $this->request = ['url' => $url, 'query' => $query, 'headers' => $headers];

            return $response;
        });
    }
}
