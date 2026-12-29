<?php

namespace Tests;

use PHPUnit\Framework\TestCase;

/**
 * Starts the application with PHP's built-in server and requests its routes.
 */
class SmokeTest extends TestCase
{
    /** @var resource|null */
    private static $server = null;
    private static string $base;

    public static function setUpBeforeClass(): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $address = stream_socket_get_name($socket, false);
        fclose($socket);

        self::$base = "http://{$address}";
        self::$server = proc_open(
            [PHP_BINARY, '-S', $address, '-t', 'public', 'public/index.php'],
            [['file', '/dev/null', 'r'], ['file', '/dev/null', 'w'], ['file', '/dev/null', 'w']],
            $pipes,
            dirname(__DIR__),
            [...getenv(), 'DISABLE_FLUXOR_CACHE' => 'true']
        );

        for ($i = 0; $i < 100; $i++) {
            if ($connection = @stream_socket_client("tcp://{$address}", $code, $message, 0.1)) {
                fclose($connection);
                return;
            }
            usleep(20000);
        }
        self::fail('Test server did not start');
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$server !== null) {
            proc_terminate(self::$server);
            proc_close(self::$server);
        }
    }

    public function testHomePageRenders(): void
    {
        [$status, $body] = $this->get('/');

        $this->assertSame(200, $status);
        $this->assertStringContainsString('Welcome to Fluxor', $body);
    }

    public function testApiRoutesReturnJson(): void
    {
        [$status, $body] = $this->get('/api/users');
        $this->assertSame(200, $status);
        $this->assertCount(3, json_decode($body, true));

        [, $body] = $this->get('/api/users/7');
        $this->assertSame(7, json_decode($body, true)['id']);
    }

    public function testUnknownRouteReturns404(): void
    {
        $this->assertSame(404, $this->get('/does-not-exist')[0]);
    }

    /** @return array{int,string} */
    private function get(string $path): array
    {
        $context = stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 5]]);
        $body = file_get_contents(self::$base . $path, false, $context);
        preg_match('#^HTTP/\S+ (\d+)#', $http_response_header[0], $m);

        return [(int) $m[1], (string) $body];
    }
}
