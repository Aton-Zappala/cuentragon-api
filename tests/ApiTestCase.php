<?php

declare(strict_types=1);

namespace App\Tests;

use App\Database;
use PDO;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use ReflectionProperty;
use Slim\App;
use Slim\Factory\AppFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

/**
 * Lanza peticiones contra las rutas reales de la aplicación.
 * Nunca carga .env: sin useDatabase(), cualquier acceso a la base de datos falla.
 */
abstract class ApiTestCase extends TestCase
{
    private array $envBackup;

    protected function setUp(): void
    {
        $this->envBackup = $_ENV;
        $_ENV = [];
        $this->setPdo(null);
    }

    protected function tearDown(): void
    {
        $_ENV = $this->envBackup;
        $this->setPdo(null);
    }

    /** Sustituye la conexión de Database por la indicada. */
    protected function useDatabase(PDO $pdo): void
    {
        $this->setPdo($pdo);
    }

    /** SQLite en memoria con la tabla "levels". */
    protected function useLevelsDatabase(): PDO
    {
        $pdo = new PDO('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('CREATE TABLE levels (levelID INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, course INTEGER NOT NULL)');
        $this->useDatabase($pdo);

        return $pdo;
    }

    protected function get(string $path, array $query = []): ResponseInterface
    {
        $request = (new ServerRequestFactory())->createServerRequest('GET', $path)->withQueryParams($query);

        return $this->app()->handle($request);
    }

    protected function post(string $path, array $body): ResponseInterface
    {
        $request = (new ServerRequestFactory())->createServerRequest('POST', $path)
            ->withHeader('Content-Type', 'application/json');
        $request->getBody()->write(json_encode($body, JSON_THROW_ON_ERROR));

        return $this->app()->handle($request);
    }

    protected static function assertJsonResponse(int $status, ResponseInterface $response): array
    {
        self::assertSame($status, $response->getStatusCode(), (string) $response->getBody());
        self::assertSame('application/json', $response->getHeaderLine('Content-Type'));

        return json_decode((string) $response->getBody(), true, flags: JSON_THROW_ON_ERROR);
    }

    protected static function assertError(int $status, ResponseInterface $response): void
    {
        $data = self::assertJsonResponse($status, $response);
        self::assertSame('error', $data['status']);
        self::assertNotSame('', $data['message']);
    }

    private function app(): App
    {
        $app = AppFactory::create();
        $app->addRoutingMiddleware();
        (require __DIR__ . '/../src/routes.php')($app);

        return $app;
    }

    private function setPdo(?PDO $pdo): void
    {
        (new ReflectionProperty(Database::class, 'pdo'))->setValue(null, $pdo);
    }
}
