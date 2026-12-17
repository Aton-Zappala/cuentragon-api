<?php

declare(strict_types=1);

namespace App\Tests\Books;

use App\Books\JsonHttp;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** Usa un servidor PHP local: no sale a internet. */
final class JsonHttpTest extends TestCase
{
    /** @var resource */
    private static $server;
    private static string $address;

    public static function setUpBeforeClass(): void
    {
        self::$address = self::freeAddress();
        self::$server = proc_open(
            [PHP_BINARY, '-S', self::$address, __DIR__ . '/../fixtures/http-server.php'],
            [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
            $pipes
        );

        for ($i = 0; $i < 50; $i++) {
            $socket = @stream_socket_client('tcp://' . self::$address);
            if ($socket !== false) {
                fclose($socket);

                return;
            }
            usleep(100_000);
        }

        throw new RuntimeException('El servidor local de pruebas no ha arrancado');
    }

    public static function tearDownAfterClass(): void
    {
        proc_terminate(self::$server);
        proc_close(self::$server);
    }

    public function testEnviaParametrosYCabecerasYDecodificaElJson(): void
    {
        $data = JsonHttp::get($this->url('/echo'), ['title' => 'cien años & más'], ['X-Test: hola']);

        self::assertSame(['query' => ['title' => 'cien años & más'], 'header' => 'hola'], $data);
    }

    public function testUnEstadoDistintoDe200EsUnError(): void
    {
        $this->expectExceptionObject(new RuntimeException('Respuesta HTTP 429'));

        JsonHttp::get($this->url('/error'), []);
    }

    public function testUnaRespuestaQueNoEsJsonEsUnError(): void
    {
        $this->expectExceptionObject(new RuntimeException('La respuesta no es JSON válido'));

        JsonHttp::get($this->url('/html'), []);
    }

    public function testUnFalloDeConexionEsUnError(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Error de red');

        JsonHttp::get('http://' . self::freeAddress() . '/', []);
    }

    private function url(string $path): string
    {
        return 'http://' . self::$address . $path;
    }

    /** Dirección local con un puerto en el que no escucha nadie. */
    private static function freeAddress(): string
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $address = stream_socket_get_name($socket, false);
        fclose($socket);

        return $address;
    }
}
