<?php

declare(strict_types=1);

namespace App\Action;

use App\Books\BookSearch;
use App\Books\Isbn;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use RuntimeException;

final class SearchBooksAction
{
    use JsonActionTrait;

    private const DEFAULT_LIMIT = 10;
    private const MAX_LIMIT = 20;
    private const MAX_TEXT_LENGTH = 200;

    /** Slim pasa aquí su contenedor, que es null porque no usamos ninguno; los tests pasan un BookSearch. */
    public function __construct(private readonly ?BookSearch $bookSearch = null)
    {
    }

    public function __invoke(Request $request, Response $response): Response
    {
        $params = $request->getQueryParams();

        foreach (['isbn', 'title', 'author'] as $name) {
            $value = $params[$name] ?? '';
            if (!is_string($value) || !mb_check_encoding($value, 'UTF-8') || mb_strlen($value) > self::MAX_TEXT_LENGTH) {
                return $this->invalid($response, "\"{$name}\" debe ser un texto de hasta " . self::MAX_TEXT_LENGTH . ' caracteres.');
            }
        }

        $isbn = trim($params['isbn'] ?? '');
        $title = trim($params['title'] ?? '');
        $author = trim($params['author'] ?? '');

        if ($isbn === '' && $title === '' && $author === '') {
            return $this->invalid($response, 'se requiere "isbn", "title" o "author".');
        }

        $isbn13 = $isbn !== '' ? Isbn::toIsbn13($isbn) : null;
        if ($isbn !== '' && $isbn13 === null) {
            return $this->invalid($response, '"isbn" no es un ISBN-10 o ISBN-13 válido.');
        }

        $limit = filter_var($params['limit'] ?? self::DEFAULT_LIMIT, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => self::MAX_LIMIT],
        ]);
        if ($limit === false) {
            return $this->invalid($response, '"limit" debe ser un entero del 1 al ' . self::MAX_LIMIT . '.');
        }

        try {
            $books = ($this->bookSearch ?? BookSearch::fromEnv())->search($isbn13, $title, $author, $limit);
        } catch (RuntimeException $e) {
            error_log('SearchBooksAction: ' . $e->getMessage());

            return $this->json($response, [
                'status' => 'error',
                'message' => 'No se ha podido consultar la información de libros.',
            ], 502);
        }

        return $this->json($response, [
            'status' => 'ok',
            'total' => count($books),
            'books' => $books,
        ]);
    }

    private function invalid(Response $response, string $detail): Response
    {
        return $this->json($response, [
            'status' => 'error',
            'message' => 'Parámetros inválidos: ' . $detail,
        ], 400);
    }
}
