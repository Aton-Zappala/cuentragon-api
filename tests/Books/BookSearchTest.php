<?php

declare(strict_types=1);

namespace App\Tests\Books;

use App\Books\BookSearch;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class BookSearchTest extends TestCase
{
    private const ISBN = '9788420465562';
    private const OTHER_ISBN = '9780307474728';

    public function testUneElMismoIsbnYSoloRellenaLosCamposVacios(): void
    {
        $books = $this->search([
            [['title' => 'Título A', 'isbn13' => self::ISBN, 'publisher' => 'Alfaguara', 'sources' => ['openlibrary']]],
            [['title' => 'Título B', 'isbn13' => self::ISBN, 'authors' => ['Autora'], 'pages' => 37, 'sources' => ['google']]],
        ], self::ISBN);

        self::assertCount(1, $books);
        self::assertSame('Título A', $books[0]['title']);
        self::assertSame('Alfaguara', $books[0]['publisher']);
        self::assertSame(['Autora'], $books[0]['authors']);
        self::assertSame(37, $books[0]['pages']);
        self::assertSame(['openlibrary', 'google'], $books[0]['sources']);
    }

    public function testNoRepiteLaFuenteAlUnirDuplicadosDeLaMisma(): void
    {
        $books = $this->search([[
            ['isbn13' => self::ISBN, 'sources' => ['openlibrary']],
            ['isbn13' => self::ISBN, 'sources' => ['openlibrary']],
        ]]);

        self::assertCount(1, $books);
        self::assertSame(['openlibrary'], $books[0]['sources']);
    }

    public function testAlBuscarPorIsbnDescartaOtrosLibros(): void
    {
        $books = $this->search([[['isbn13' => self::OTHER_ISBN], ['isbn13' => null], ['isbn13' => self::ISBN]]], self::ISBN);

        self::assertSame([self::ISBN], array_column($books, 'isbn13'));
    }

    public function testLaPortadaDelLibroTienePrioridadSobreLaDeOtraEdicion(): void
    {
        $books = $this->search([
            [['isbn13' => self::ISBN, 'fallbackCoverUrl' => 'otra-edicion.jpg']],
            [['isbn13' => self::ISBN, 'coverUrl' => 'propia.jpg']],
        ], self::ISBN);

        self::assertSame('propia.jpg', $books[0]['coverUrl']);
    }

    public function testUsaLaPortadaDeOtraEdicionSiNoHayOtra(): void
    {
        $books = $this->search([[['title' => 'A', 'fallbackCoverUrl' => 'otra-edicion.jpg'], ['title' => 'B']], []]);

        self::assertSame(['otra-edicion.jpg', null], array_column($books, 'coverUrl'));
        self::assertArrayNotHasKey('fallbackCoverUrl', $books[0]);
    }

    public function testNoUneLibrosSinIsbn(): void
    {
        self::assertCount(2, $this->search([[['title' => 'Igual']], [['title' => 'Igual']]]));
    }

    public function testAlternaLasFuentesYRespetaElLimite(): void
    {
        $books = $this->search([
            [['title' => 'A1'], ['title' => 'A2'], ['title' => 'A3']],
            [['title' => 'B1'], ['title' => 'B2'], ['title' => 'B3']],
        ], limit: 3);

        self::assertSame(['A1', 'B1', 'A2'], array_column($books, 'title'));
    }

    public function testSiUnaFuenteTieneMenosResultadosSigueConLaOtra(): void
    {
        $books = $this->search([[['title' => 'A1']], [['title' => 'B1'], ['title' => 'B2']]]);

        self::assertSame(['A1', 'B1', 'B2'], array_column($books, 'title'));
    }

    public function testSiFallaUnaFuenteDevuelveLosDatosDeLaOtra(): void
    {
        $this->expectErrorLog();

        self::assertSame(['B1'], array_column($this->search([null, [['title' => 'B1']]]), 'title'));
        self::assertSame(['A1'], array_column($this->search([[['title' => 'A1']], null]), 'title'));
    }

    public function testUnaFuenteCaidaYOtraSinResultadosNoEsUnError(): void
    {
        $this->expectErrorLog();

        self::assertSame([], $this->search([null, []]));
    }

    public function testSiFallanTodasLasFuentesLanzaUnaExcepcion(): void
    {
        $this->expectErrorLog();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Han fallado todas las fuentes');

        $this->search([null, null]);
    }

    /** @param list<?array> $sources Libros de cada fuente, o null si está caída. */
    private function search(array $sources, ?string $isbn13 = null, int $limit = 10): array
    {
        $fakes = array_map(
            fn (?array $books) => new FakeBookSource($books === null ? null : array_map(FakeBookSource::book(...), $books)),
            $sources
        );

        return (new BookSearch($fakes))->search($isbn13, $isbn13 === null ? 'título' : '', '', $limit);
    }
}
