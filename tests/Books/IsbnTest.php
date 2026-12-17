<?php

declare(strict_types=1);

namespace App\Tests\Books;

use App\Books\Isbn;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class IsbnTest extends TestCase
{
    #[DataProvider('validIsbns')]
    public function testConvierteIsbnValidosAIsbn13(string $input, string $expected): void
    {
        self::assertSame($expected, Isbn::toIsbn13($input));
    }

    public static function validIsbns(): array
    {
        return [
            'isbn13' => ['9788420465562', '9788420465562'],
            'isbn13 con guiones' => ['978-84-204-6556-2', '9788420465562'],
            'isbn13 con espacios' => ['978 84 204 6556 2', '9788420465562'],
            'isbn13 con prefijo 979' => ['9791090636071', '9791090636071'],
            'isbn10' => ['8420465569', '9788420465562'],
            'isbn10 con guiones' => ['84-204-6556-9', '9788420465562'],
            'isbn10 acabado en X' => ['080442957X', '9780804429573'],
            'isbn10 acabado en x minúscula' => ['080442957x', '9780804429573'],
        ];
    }

    #[DataProvider('invalidIsbns')]
    public function testRechazaIsbnNoValidos(string $input): void
    {
        self::assertNull(Isbn::toIsbn13($input));
    }

    public static function invalidIsbns(): array
    {
        return [
            'vacío' => [''],
            'texto' => ['no es un isbn'],
            'dígito de control de isbn13' => ['9788420465563'],
            'dígito de control de isbn10' => ['8420465568'],
            'prefijo desconocido' => ['1234567890128'],
            'corto' => ['978842046556'],
            'largo' => ['97884204655620'],
            'X en medio' => ['08044X9573'],
            'salto de línea final' => ["9788420465562\n"],
        ];
    }

    public function testConvierteIsbn13AIsbn10(): void
    {
        self::assertSame('8420465569', Isbn::toIsbn10('9788420465562'));
        self::assertSame('080442957X', Isbn::toIsbn10('9780804429573'));
    }

    public function testElPrefijo979NoTieneIsbn10(): void
    {
        self::assertNull(Isbn::toIsbn10('9791090636071'));
    }
}
