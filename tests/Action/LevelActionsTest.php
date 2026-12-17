<?php

declare(strict_types=1);

namespace App\Tests\Action;

use App\Tests\ApiTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class LevelActionsTest extends ApiTestCase
{
    public function testAddLevelGuardaElNivel(): void
    {
        $pdo = $this->useLevelsDatabase();

        $data = self::assertJsonResponse(201, $this->post('/add_level', ['name' => ' Nivel 1 ', 'course' => 4]));

        self::assertSame(['status' => 'ok', 'levelID' => 1], $data);
        self::assertSame(
            [['levelID' => 1, 'name' => 'Nivel 1', 'course' => 4]],
            $pdo->query('SELECT * FROM levels')->fetchAll()
        );
    }

    #[DataProvider('invalidNewLevels')]
    public function testAddLevelRechazaParametrosNoValidos(array $body): void
    {
        $pdo = $this->useLevelsDatabase();

        self::assertError(400, $this->post('/add_level', $body));
        self::assertSame([], $pdo->query('SELECT * FROM levels')->fetchAll());
    }

    public static function invalidNewLevels(): array
    {
        return [
            'vacío' => [[]],
            'sin nombre' => [['course' => 4]],
            'nombre en blanco' => [['name' => '  ', 'course' => 4]],
            'sin curso' => [['name' => 'Nivel 1']],
            'curso 0' => [['name' => 'Nivel 1', 'course' => 0]],
            'curso 7' => [['name' => 'Nivel 1', 'course' => 7]],
            'curso no numérico' => [['name' => 'Nivel 1', 'course' => 'cuarto']],
        ];
    }

    public function testGetLevelsDevuelveLosNivelesOrdenados(): void
    {
        $this->useLevelsDatabase()->exec("INSERT INTO levels VALUES (2, 'Nivel 2', 5), (1, 'Nivel 1', 4)");

        $data = self::assertJsonResponse(200, $this->get('/get_levels'));

        self::assertSame([
            'status' => 'ok',
            'levels' => [
                ['levelID' => 1, 'name' => 'Nivel 1', 'course' => 4],
                ['levelID' => 2, 'name' => 'Nivel 2', 'course' => 5],
            ],
        ], $data);
    }

    public function testGetLevelsSinNivelesDevuelveListaVacia(): void
    {
        $this->useLevelsDatabase();

        self::assertSame(['status' => 'ok', 'levels' => []], self::assertJsonResponse(200, $this->get('/get_levels')));
    }

    #[DataProvider('validUpdates')]
    public function testUpdateLevelSoloCambiaLosCamposEnviados(array $changes, string $name, int $course): void
    {
        $pdo = $this->useLevelsDatabase();
        $pdo->exec("INSERT INTO levels VALUES (1, 'Nivel 1', 4), (2, 'Nivel 2', 5)");

        $data = self::assertJsonResponse(200, $this->post('/update_level', ['levelID' => 1] + $changes));

        self::assertSame(['status' => 'ok', 'levelID' => 1], $data);
        self::assertSame([
            ['levelID' => 1, 'name' => $name, 'course' => $course],
            ['levelID' => 2, 'name' => 'Nivel 2', 'course' => 5],
        ], $pdo->query('SELECT * FROM levels ORDER BY levelID')->fetchAll());
    }

    public static function validUpdates(): array
    {
        return [
            'nombre' => [['name' => 'Nuevo'], 'Nuevo', 4],
            'curso' => [['course' => 6], 'Nivel 1', 6],
            'ambos' => [['name' => 'Nuevo', 'course' => 6], 'Nuevo', 6],
        ];
    }

    #[DataProvider('invalidUpdates')]
    public function testUpdateLevelRechazaParametrosNoValidos(array $body): void
    {
        self::assertError(400, $this->post('/update_level', $body));
    }

    public static function invalidUpdates(): array
    {
        return [
            'sin levelID' => [['name' => 'x']],
            'levelID 0' => [['levelID' => 0, 'name' => 'x']],
            'sin campos' => [['levelID' => 1]],
            'nombre en blanco' => [['levelID' => 1, 'name' => ' ']],
            'curso fuera de rango' => [['levelID' => 1, 'course' => 7]],
            'nombre válido y curso no' => [['levelID' => 1, 'name' => 'x', 'course' => 0]],
        ];
    }

    public function testUpdateLevelInexistenteDevuelve404(): void
    {
        $this->useLevelsDatabase();

        self::assertError(404, $this->post('/update_level', ['levelID' => 99, 'name' => 'x']));
    }

    public function testSinBaseDeDatosDevuelven500(): void
    {
        $this->expectErrorLog();

        self::assertError(500, $this->get('/get_levels'));
        self::assertError(500, $this->post('/add_level', ['name' => 'Nivel 1', 'course' => 4]));
        self::assertError(500, $this->post('/update_level', ['levelID' => 1, 'name' => 'x']));
    }
}
