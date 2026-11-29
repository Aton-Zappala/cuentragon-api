<?php

declare(strict_types=1);

namespace App\Action;

use App\Database;
use PDOException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use RuntimeException;

final class AddLevelAction
{
    public function __invoke(Request $request, Response $response): Response
    {
        $data = json_decode((string) $request->getBody(), true);
        if (!is_array($data)) {
            $data = (array) ($request->getParsedBody() ?? []);
        }

        $name = trim((string) ($data['name'] ?? ''));
        $course = filter_var($data['course'] ?? null, FILTER_VALIDATE_INT);

        if ($name === '' || $course === false) {
            return $this->json($response, [
                'status' => 'error',
                'message' => 'Parámetros inválidos: se requiere "name" (texto) y "course" (entero).',
            ], 400);
        }

        try {
            $pdo = Database::connection();
            $stmt = $pdo->prepare('INSERT INTO levels (name, course) VALUES (:name, :course)');
            $stmt->execute(['name' => $name, 'course' => $course]);
            $levelId = (int) $pdo->lastInsertId();
        } catch (PDOException | RuntimeException $e) {
            error_log('AddLevelAction: ' . $e->getMessage());

            return $this->json($response, [
                'status' => 'error',
                'message' => 'Error al guardar el nivel.',
            ], 500);
        }

        return $this->json($response, [
            'status' => 'ok',
            'levelID' => $levelId,
        ], 201);
    }

    private function json(Response $response, array $payload, int $status): Response
    {
        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE));

        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus($status);
    }
}
