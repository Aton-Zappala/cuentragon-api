<?php

declare(strict_types=1);

namespace App\Action;

use App\Database;
use PDOException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use RuntimeException;

final class GetLevelsAction
{
    use JsonActionTrait;

    public function __invoke(Request $request, Response $response): Response
    {
        try {
            $levels = Database::connection()
                ->query('SELECT levelID, name, course FROM levels ORDER BY levelID')
                ->fetchAll();
        } catch (PDOException | RuntimeException $e) {
            error_log('GetLevelsAction: ' . $e->getMessage());

            return $this->json($response, [
                'status' => 'error',
                'message' => 'Error al obtener los niveles.',
            ], 500);
        }

        return $this->json($response, [
            'status' => 'ok',
            'levels' => array_map(fn (array $row) => [
                'levelID' => (int) $row['levelID'],
                'name' => $row['name'],
                'course' => (int) $row['course'],
            ], $levels),
        ]);
    }
}
