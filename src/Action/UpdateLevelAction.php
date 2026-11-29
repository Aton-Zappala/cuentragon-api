<?php

declare(strict_types=1);

namespace App\Action;

use App\Database;
use PDOException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use RuntimeException;

final class UpdateLevelAction
{
    use JsonActionTrait;

    public function __invoke(Request $request, Response $response): Response
    {
        $data = $this->body($request);

        $levelId = filter_var($data['levelID'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        if ($levelId === false) {
            return $this->error($response, 'Parámetros inválidos: se requiere "levelID" (entero).', 400);
        }

        $fields = [];

        if (array_key_exists('name', $data)) {
            $name = trim((string) $data['name']);
            if ($name === '') {
                return $this->error($response, 'Parámetros inválidos: "name" no puede estar vacío.', 400);
            }
            $fields['name'] = $name;
        }

        if (array_key_exists('course', $data)) {
            $course = filter_var($data['course'], FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1, 'max_range' => 6],
            ]);
            if ($course === false) {
                return $this->error($response, 'Parámetros inválidos: "course" debe ser un entero del 1 al 6.', 400);
            }
            $fields['course'] = $course;
        }

        if ($fields === []) {
            return $this->error($response, 'Parámetros inválidos: se requiere al menos "name" o "course".', 400);
        }

        // Los nombres de columna vienen de la lista fija de arriba, nunca del usuario.
        $set = implode(', ', array_map(fn (string $col) => "{$col} = :{$col}", array_keys($fields)));

        try {
            $stmt = Database::connection()->prepare("UPDATE levels SET {$set} WHERE levelID = :levelID");
            $stmt->execute($fields + ['levelID' => $levelId]);
            $found = $stmt->rowCount() > 0;
        } catch (PDOException | RuntimeException $e) {
            error_log('UpdateLevelAction: ' . $e->getMessage());

            return $this->error($response, 'Error al actualizar el nivel.', 500);
        }

        if (!$found) {
            return $this->error($response, "No existe ningún nivel con levelID {$levelId}.", 404);
        }

        return $this->json($response, [
            'status' => 'ok',
            'levelID' => $levelId,
        ]);
    }

    private function error(Response $response, string $message, int $status): Response
    {
        return $this->json($response, ['status' => 'error', 'message' => $message], $status);
    }
}
