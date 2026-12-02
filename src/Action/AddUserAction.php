<?php

declare(strict_types=1);

namespace App\Action;

use App\Database;
use App\Mailer;
use PDOException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use RuntimeException;

final class AddUserAction
{
    use JsonActionTrait;

    private const PASSWORD_TTL_MINUTES = 5;

    public function __invoke(Request $request, Response $response): Response
    {
        $data = $this->body($request);

        $name = trim((string) ($data['name'] ?? ''));
        $surname = trim((string) ($data['surname'] ?? ''));
        $email = mb_strtolower(trim((string) ($data['email'] ?? '')));

        if (
            $name === '' || mb_strlen($name) > 100
            || $surname === '' || mb_strlen($surname) > 100
            || mb_strlen($email) > 255
            || filter_var($email, FILTER_VALIDATE_EMAIL) === false
        ) {
            return $this->json($response, [
                'status' => 'error',
                'message' => 'Parámetros inválidos: se requiere "name" y "surname" (texto, máx. 100 caracteres) y "email" válido.',
            ], 400);
        }

        // Contraseña temporal numérica de 8 dígitos (conserva ceros a la izquierda).
        $password = str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT);

        $pdo = null;

        try {
            $pdo = Database::connection();
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'INSERT INTO users (name, surname, email, temp_password_hash, temp_password_expires_at)
                 VALUES (:name, :surname, :email, :hash, NOW() + INTERVAL ' . self::PASSWORD_TTL_MINUTES . ' MINUTE)'
            );
            $stmt->execute([
                'name' => $name,
                'surname' => $surname,
                'email' => $email,
                'hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);
            $userId = (int) $pdo->lastInsertId();

            $this->sendPasswordEmail($email, $name, $password);

            $pdo->commit();
        } catch (PDOException | RuntimeException $e) {
            if ($pdo !== null && $pdo->inTransaction()) {
                $pdo->rollBack();
            }

            // 1062 = ER_DUP_ENTRY (email UNIQUE)
            if ($e instanceof PDOException && ($e->errorInfo[1] ?? null) === 1062) {
                return $this->json($response, [
                    'status' => 'error',
                    'message' => 'El email ya está registrado.',
                ], 409);
            }

            error_log('AddUserAction: ' . $e->getMessage());

            return $this->json($response, [
                'status' => 'error',
                'message' => 'Error al dar de alta el usuario.',
            ], 500);
        }

        return $this->json($response, [
            'status' => 'ok',
            'userID' => $userId,
        ], 201);
    }

    private function sendPasswordEmail(string $email, string $name, string $password): void
    {
        $minutes = self::PASSWORD_TTL_MINUTES;
        $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');

        Mailer::send(
            $email,
            'Tu contraseña de acceso a Cuentragon',
            "<p>Hola {$safeName},</p>"
                . '<p>Tu contraseña de acceso es:</p>'
                . "<p style=\"font-size:24px;font-weight:bold;letter-spacing:4px\">{$password}</p>"
                . "<p>Caduca en {$minutes} minutos.</p>",
            "Hola {$name},\n\nTu contraseña de acceso es: {$password}\n\nCaduca en {$minutes} minutos.\n"
        );
    }
}
