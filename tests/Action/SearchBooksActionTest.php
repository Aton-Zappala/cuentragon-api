<?php

declare(strict_types=1);

namespace App\Tests\Action;

use App\Action\SearchBooksAction;
use App\Books\BookSearch;
use App\Tests\ApiTestCase;
use App\Tests\Books\FakeBookSource;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Http\Message\ResponseInterface;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

final class SearchBooksActionTest extends ApiTestCase
{
    #[DataProvider('invalidParams')]
    public function testLosParametrosNoValidosDevuelven400SinConsultarLasFuentes(array $query): void
    {
        $source = new FakeBookSource([]);

        self::assertError(400, $this->search($source, $query));
        self::assertSame([], $source->searches);
    }

    public static function invalidParams(): array
    {
        return [
            'sin parámetros' => [[]],
            'solo espacios' => [['title' => '  ']],
            'isbn no válido' => [['isbn' => '9788420465563']],
            'isbn no válido con título' => [['isbn' => '123', 'title' => 'x']],
            'título como lista' => [['title' => ['x']]],
            'título demasiado largo' => [['title' => str_repeat('ñ', 201)]],
            'autor que no es UTF-8' => [['author' => "\xff"]],
            'limit 0' => [['title' => 'x', 'limit' => '0']],
            'limit 21' => [['title' => 'x', 'limit' => '21']],
            'limit no numérico' => [['title' => 'x', 'limit' => 'abc']],
        ];
    }

    public function testLaRutaEstaRegistrada(): void
    {
        self::assertError(400, $this->get('/search_books'));
    }

    public function testDevuelveLosLibrosEncontrados(): void
    {
        $book = FakeBookSource::book(['title' => 'Cien años de soledad', 'isbn13' => '9780307474728']);

        $data = self::assertJsonResponse(200, $this->search(new FakeBookSource([$book]), ['title' => 'cien años']));

        unset($book['fallbackCoverUrl']);
        self::assertSame(['status' => 'ok', 'total' => 1, 'books' => [$book]], $data);
    }

    public function testSinResultadosDevuelve200ConListaVacia(): void
    {
        $data = self::assertJsonResponse(200, $this->search(new FakeBookSource([]), ['title' => 'x']));

        self::assertSame(['status' => 'ok', 'total' => 0, 'books' => []], $data);
    }

    public function testSiFallanLasFuentesDevuelve502(): void
    {
        $this->expectErrorLog();

        self::assertError(502, $this->search(new FakeBookSource(null), ['title' => 'x']));
    }

    #[DataProvider('searches')]
    public function testPasaLosParametrosNormalizadosALaBusqueda(array $query, array $expected): void
    {
        $source = new FakeBookSource([]);
        $this->search($source, $query);

        self::assertSame([$expected], $source->searches);
    }

    public static function searches(): array
    {
        return [
            'isbn10 con guiones' => [['isbn' => '84-204-6556-9'], ['9788420465562', '', '', 10]],
            'título y autor con espacios' => [['title' => ' Platero ', 'author' => ' Juan Ramón '], [null, 'Platero', 'Juan Ramón', 10]],
            'longitud máxima' => [['title' => str_repeat('ñ', 200)], [null, str_repeat('ñ', 200), '', 10]],
            'limit mínimo' => [['title' => 'x', 'limit' => '1'], [null, 'x', '', 1]],
            'limit máximo' => [['title' => 'x', 'limit' => '20'], [null, 'x', '', 20]],
        ];
    }

    private function search(FakeBookSource $source, array $query): ResponseInterface
    {
        $request = (new ServerRequestFactory())->createServerRequest('GET', '/search_books')->withQueryParams($query);

        return (new SearchBooksAction(new BookSearch([$source])))($request, (new ResponseFactory())->createResponse());
    }
}
