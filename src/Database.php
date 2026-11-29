<?php

declare(strict_types=1);

namespace App;

use PDO;
use RuntimeException;

final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                self::env('DB_HOST'),
                self::env('DB_PORT'),
                self::env('DB_NAME')
            );

            self::$pdo = new PDO($dsn, self::env('DB_USER'), self::env('DB_PASS'), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                // rowCount() en UPDATE devuelve filas encontradas, no solo las modificadas
                // (si los valores no cambian, MySQL devolvería 0 aunque el registro exista).
                PDO::MYSQL_ATTR_FOUND_ROWS => true,
            ]);
        }

        return self::$pdo;
    }

    private static function env(string $key): string
    {
        if (!isset($_ENV[$key]) || $_ENV[$key] === '') {
            throw new RuntimeException("Falta la variable de entorno {$key} en .env");
        }

        return $_ENV[$key];
    }
}
