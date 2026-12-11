<?php

use PayNL\Sdk\Exception\PayException;
use PayNL\Sdk\Model\Request\OrderStatusRequest;
use PayNL\Sdk\Model\Request\TransactionStatusRequest;
use PayNL\Sdk\Util\Exchange;
use PayNL\Sdk\Util\Misc;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/fixtures/callbacks.php';

// Run with phpunit tests/CallbackIdsTest.php.
final class CallbackIdsTest extends TestCase
{
    #[DataProvider('returnCases')]
    public function testReturn(array $request, string $expected): void
    {
        $previousRequest = $_REQUEST;
        $_REQUEST = $request;
        try {
            $this->expectException(ReturnResult::class);
            $this->expectExceptionMessage($expected);
            PPMFWC_Gateways::ppmfwc_onReturn();
        } finally {
            $_REQUEST = $previousRequest;
        }
    }

    public static function returnCases(): array
    {
        $payOrderId = '3729920694Xb647c';

        return [
            'Pay. transaction ID' => [['id' => $payOrderId], 'Local transaction ' . $payOrderId],
            '15-character legacy ID' => [['id' => '3729920694Xz123'], 'Local transaction 3729920694Xz123'],
            '17-character legacy ID' => [['id' => '47720091056Xz1234'], 'Local transaction 47720091056Xz1234'],
            'UUID' => [['id' => '67f531c2-5114-8d75-136c-2265038314b1'], 'Local transaction 67f531c2-5114-8d75-136c-2265038314b1'],
            'orderId takes precedence' => [['id' => '123', 'orderId' => $payOrderId], 'Local transaction ' . $payOrderId],
            'wrong ID length' => [['id' => '123456x1234'], 'HTTP 400'],
            'missing ID' => [[], 'HTTP 400'],
            'PayParts order in session' => [['orderId' => '42'], 'PayParts order 42'],
            'PayParts order outside session' => [['orderId' => '43'], 'HTTP 400'],
        ];
    }

    #[DataProvider('invalidExchangeIds')]
    public function testExchangeRejectsInvalidIdBeforeTransport(string $orderId): void
    {
        $exchange = new Exchange(['action' => 'new_ppt', 'order_id' => $orderId]);

        $this->expectException(PayException::class);
        try {
            $exchange->process(PPMFWC_Helper_Config::getPayConfig());
        } catch (PayException $exception) {
            self::assertSame('PAY-' . Misc::ERROR_INVALID_PAY_ORDER_ID, $exception->getPayCode());
            throw $exception;
        }
    }

    public static function invalidExchangeIds(): array
    {
        return [
            'missing ID' => [''],
            'numeric ID' => ['123'],
            'wrong ID length' => ['123456x1234'],
            'wrong TGU ID length' => ['512345x1234'],
            'too few digits before X' => ['123456789X12345'],
            'lowercase separator' => ['3729920694xb647c'],
            'uppercase UUID' => ['67F531C2-5114-8D75-136C-2265038314B1'],
            'slash' => ['a/b'],
            'markup' => ['<invalid>'],
        ];
    }

    #[DataProvider('statusRequests')]
    public function testStatusRequestsRejectInvalidId(string $requestClass): void
    {
        $this->expectException(PayException::class);
        $this->expectExceptionMessage('Invalid Pay. order ID.');
        new $requestClass('123456x1234');
    }

    public static function statusRequests(): array
    {
        return [
            'transaction status' => [TransactionStatusRequest::class],
            'order status' => [OrderStatusRequest::class],
        ];
    }

    public function testExchangeRespondsWithFalseAndHttp200(): void
    {
        // Run the callback separately because the SDK exits after writing the response.
        $fixture = var_export(__DIR__ . '/fixtures/callbacks.php', true);
        $script = 'require ' . $fixture . ';' . <<<'PHP'
            $_GET = ['action' => 'new_ppt', 'order_id' => '123456x1234'];
            $_POST = [];
            http_response_code(200);
            register_shutdown_function(static fn () => print "\nHTTP " . http_response_code());
            PPMFWC_Gateways::ppmfwc_onExchange();
            PHP;
        exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($script), $output, $exitCode);

        self::assertSame(0, $exitCode);
        self::assertSame('FALSE| Invalid pay. order id.', $output[0] ?? null);
        self::assertSame('HTTP 200', $output[1] ?? null);
    }
}
