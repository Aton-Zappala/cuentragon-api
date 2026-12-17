<?php

declare(strict_types=1);

namespace App\Tests\Action;

use App\Tests\ApiTestCase;
use PDO;
use PDOException;
use PDOStatement;
use PHPUnit\Framework\Attributes\DataProvider;

/** El alta correcta (201) no se cubre: Mailer::send es estático y necesitaría un servidor SMTP. */
final class AddUserActionTest extends ApiTestCase
{
    private const USER = ['name' => 'Ana', 'surname' => 'Pérez', 'email' => 'ana@example.com'];

    #[DataProvider('invalidUsers')]
    public function testLosParametrosNoValidosDevuelven400(array $changes): void
    {
        self::assertError(400, $this->post('/add_user', $changes + self::USER));
    }

    public static function invalidUsers(): array
    {
        return [
            'sin nombre' => [['name' => '']],
            'nombre en blanco' => [['name' => '  ']],
            'nombre demasiado largo' => [['name' => str_repeat('ñ', 101)]],
            'sin apellido' => [['surname' => '']],
            'apellido demasiado largo' => [['surname' => str_repeat('ñ', 101)]],
            'sin email' => [['email' => '']],
            'email no válido' => [['email' => 'ana@']],
        ];
    }

    public function testUnEmailRepetidoDevuelve409YDeshaceLaTransaccion(): void
    {
        $duplicate = new PDOException('Duplicate entry');
        $duplicate->errorInfo = ['23000', 1062, 'Duplicate entry'];
        $statement = $this->createStub(PDOStatement::class);
        $statement->method('execute')->willThrowException($duplicate);

        $this->useDatabase($this->pdoThatMustRollBack($statement));

        self::assertError(409, $this->post('/add_user', self::USER));
    }

    public function testSiFallaElEmailDevuelve500YNoCreaElUsuario(): void
    {
        $this->expectErrorLog();

        $statement = $this->createMock(PDOStatement::class);
        $statement->expects(self::once())->method('execute')->with(self::callback(
            fn (array $params) => $params['email'] === 'ana@example.com'
                && password_get_info($params['hash'])['algo'] !== null
        ))->willReturn(true);

        // Sin configuración SMTP en el entorno, el envío falla antes de conectarse a nada.
        $this->useDatabase($this->pdoThatMustRollBack($statement));

        self::assertError(500, $this->post('/add_user', ['email' => ' ANA@Example.com '] + self::USER));
    }

    public function testSinBaseDeDatosDevuelve500(): void
    {
        $this->expectErrorLog();

        self::assertError(500, $this->post('/add_user', self::USER));
    }

    private function pdoThatMustRollBack(PDOStatement $statement): PDO
    {
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::once())->method('beginTransaction')->willReturn(true);
        $pdo->method('prepare')->willReturn($statement);
        $pdo->method('lastInsertId')->willReturn('1');
        $pdo->method('inTransaction')->willReturn(true);
        $pdo->expects(self::never())->method('commit');
        $pdo->expects(self::once())->method('rollBack')->willReturn(true);

        return $pdo;
    }
}
