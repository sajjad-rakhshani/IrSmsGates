<?php

use PHPUnit\Framework\TestCase;
use SajjadRakhshani\IrSmsGates\Gateways\FarazSms;

class FarazSmsTest extends TestCase
{
    private static $server;
    private static int $port;
    private static string $capture_file;
    private static string $base_url;

    public static function setUpBeforeClass() : void
    {
        self::$capture_file = sys_get_temp_dir() . '/farazsms-capture-' . getmypid() . '.json';
        self::$port = 18000 + random_int(0, 1000);
        self::$base_url = 'http://127.0.0.1:' . self::$port;
        $router = __DIR__ . '/mock/farazsms-router.php';
        $command = ['php', '-S', '127.0.0.1:' . self::$port, $router];
        $descriptor = [
            0 => ['pipe', 'r'],
            1 => ['file', sys_get_temp_dir() . '/farazsms-mock-server.log', 'a'],
            2 => ['file', sys_get_temp_dir() . '/farazsms-mock-server.log', 'a'],
        ];
        putenv('FARAZSMS_CAPTURE_FILE=' . self::$capture_file);
        self::$server = proc_open($command, $descriptor, $pipes);
        if (!is_resource(self::$server)) {
            self::fail('Unable to start Faraz SMS mock HTTP server');
        }
        if (isset($pipes[0]) && is_resource($pipes[0])) {
            fclose($pipes[0]);
        }
        $deadline = microtime(true) + 5;
        while (microtime(true) < $deadline) {
            $socket = @fsockopen('127.0.0.1', self::$port);
            if ($socket) {
                fclose($socket);
                return;
            }
            usleep(50000);
        }
        self::fail('Faraz SMS mock HTTP server did not start');
    }

    public static function tearDownAfterClass() : void
    {
        if (is_resource(self::$server)) {
            $status = proc_get_status(self::$server);
            if (!empty($status['pid'])) {
                exec('kill ' . (int) $status['pid']);
            }
            proc_terminate(self::$server);
            proc_close(self::$server);
        }
        if (is_file(self::$capture_file)) {
            unlink(self::$capture_file);
        }
    }

    protected function setUp() : void
    {
        if (is_file(self::$capture_file)) {
            unlink(self::$capture_file);
        }
    }

    public function testDefaultBaseUrlIsFarazSmsApi() : void
    {
        $gateway = new FarazSms('test-api-key');
        $class = $gateway->GateWayClass();
        $property = new ReflectionProperty($class, 'base_url');
        $property->setAccessible(true);
        $this->assertSame('https://api.farazsms.com', $property->getValue($class));
    }

    public function testSimpleSendPostsUrlApiKeyHeaderAndJsonPayload() : void
    {
        $gateway = new FarazSms('test-api-key', self::$base_url);
        $result = $gateway
            ->from('3000505')
            ->to('09120000000')
            ->text('hello from farazsms')
            ->send();

        $this->assertTrue($result);
        $capture = $this->readCapture();
        $this->assertSame('POST', $capture['method']);
        $this->assertSame('/ws/v1/sms/simple', $capture['uri']);
        $this->assertSame('test-api-key', $this->header($capture, 'Api-Key'));
        $this->assertSame('application/json', $this->header($capture, 'Content-Type'));
        $this->assertSame('application/json', $this->header($capture, 'Accept'));
        $this->assertSame([
            'text' => 'hello from farazsms',
            'recipients' => ['09120000000'],
            'line_number' => '3000505',
            'number_format' => 'english',
        ], json_decode($capture['body'], true));
    }

    public function testSimpleSendAcceptsMultipleRecipients() : void
    {
        $gateway = new FarazSms('test-api-key', self::$base_url);
        $result = $gateway
            ->from('3000505')
            ->to(['09120000000', '09120000001'])
            ->text('bulk hello')
            ->send();

        $this->assertTrue($result);
        $payload = json_decode($this->readCapture()['body'], true);
        $this->assertSame(['09120000000', '09120000001'], $payload['recipients']);
    }

    public function testPatternSendPostsUrlApiKeyHeaderAndJsonPayload() : void
    {
        $gateway = new FarazSms('test-api-key', self::$base_url);
        $result = $gateway
            ->from('3000505')
            ->to('09120000000')
            ->pattern('otp-pattern')
            ->text(['var1' => '1'])
            ->send();

        $this->assertTrue($result);
        $capture = $this->readCapture();
        $this->assertSame('POST', $capture['method']);
        $this->assertSame('/ws/v1/sms/pattern', $capture['uri']);
        $this->assertSame('test-api-key', $this->header($capture, 'Api-Key'));
        $this->assertSame('application/json', $this->header($capture, 'Content-Type'));
        $this->assertSame('application/json', $this->header($capture, 'Accept'));
        $this->assertSame([
            'code' => 'otp-pattern',
            'attributes' => ['var1' => '1'],
            'recipient' => '09120000000',
            'line_number' => '3000505',
            'number_format' => 'english',
        ], json_decode($capture['body'], true));
    }

    public function testFailedApiResponseReturnsFalse() : void
    {
        $gateway = new FarazSms('bad-api-key', self::$base_url);
        $result = $gateway
            ->from('3000505')
            ->to('09120000000')
            ->text('hello from farazsms')
            ->send();
        $this->assertFalse($result);
    }

    private function readCapture() : array
    {
        $this->assertFileExists(self::$capture_file);
        $capture = json_decode(file_get_contents(self::$capture_file), true);
        $this->assertIsArray($capture);
        return $capture;
    }

    private function header(array $capture, string $name) : ?string
    {
        foreach ($capture['headers'] as $header => $value) {
            if (strcasecmp($header, $name) === 0) return $value;
        }
        return null;
    }
}
