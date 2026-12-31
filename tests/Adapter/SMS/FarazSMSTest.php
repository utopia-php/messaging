<?php

declare(strict_types=1);

namespace Utopia\Messaging\Tests\Adapter\SMS;

use PHPUnit\Framework\TestCase;
use Utopia\Messaging\Adapter\SMS\FarazSMS;
use Utopia\Messaging\Messages\SMS;

class FarazSMSTest extends TestCase
{
    public function testSendSingleRecipientSuccess(): void
    {
        $adapter = $this->getMockBuilder(FarazSMS::class)
            ->setConstructorArgs(['test-api-key', '+983000505'])
            ->onlyMethods(['request'])
            ->getMock();

        $adapter->expects($this->once())
            ->method('request')
            ->with(
                'POST',
                'https://api.farazsms.com/ws/v1/sms/simple',
                [
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                    'Api-Key' => 'test-api-key',
                ],
                [
                    'line_number' => '+983000505',
                    'text' => 'Your verification code is 482910',
                    'recipients' => ['+989121234567'],
                    'number_format' => 'english',
                ],
            )
            ->willReturn([
                'statusCode' => 200,
                'response' => [
                    'meta' => ['status' => true, 'message' => 'OK'],
                    'data' => ['message_outbox_ids' => [1001]],
                ],
            ]);

        $response = $adapter->send(new SMS(
            to: ['+989121234567'],
            content: 'Your verification code is 482910',
        ));

        $this->assertSame(1, $response['deliveredTo']);
        $this->assertSame('success', $response['results'][0]['status']);
        $this->assertSame('+989121234567', $response['results'][0]['recipient']);
    }

    public function testSendMultipleRecipientsAndMessageFromFallback(): void
    {
        $adapter = $this->getMockBuilder(FarazSMS::class)
            ->setConstructorArgs(['test-api-key', null, 'https://api.farazsms.com/'])
            ->onlyMethods(['request'])
            ->getMock();

        $adapter->expects($this->once())
            ->method('request')
            ->with(
                'POST',
                'https://api.farazsms.com/ws/v1/sms/simple',
                $this->callback(fn (array $h): bool => ($h['Api-Key'] ?? null) === 'test-api-key'),
                [
                    'line_number' => '+983000505',
                    'text' => 'System alert',
                    'recipients' => ['+989121111111', '+989122222222'],
                    'number_format' => 'english',
                ],
            )
            ->willReturn([
                'statusCode' => 200,
                'response' => ['meta' => ['status' => true]],
            ]);

        $response = $adapter->send(new SMS(
            to: ['+989121111111', '+989122222222'],
            content: 'System alert',
            from: '+983000505',
        ));

        $this->assertSame(2, $response['deliveredTo']);
        $this->assertCount(2, $response['results']);
        $this->assertSame('success', $response['results'][0]['status']);
        $this->assertSame('success', $response['results'][1]['status']);
    }

    public function testSendHandlesHttpError(): void
    {
        $adapter = $this->getMockBuilder(FarazSMS::class)
            ->setConstructorArgs(['bad-key', '+983000505'])
            ->onlyMethods(['request'])
            ->getMock();

        $adapter->expects($this->once())
            ->method('request')
            ->willReturn([
                'statusCode' => 401,
                'response' => [
                    'meta' => ['status' => false, 'message' => 'Invalid Api-Key'],
                ],
            ]);

        $response = $adapter->send(new SMS(
            to: ['+989121234567'],
            content: 'Hello',
        ));

        $this->assertSame(0, $response['deliveredTo']);
        $this->assertSame('failure', $response['results'][0]['status']);
        $this->assertSame('Invalid Api-Key', $response['results'][0]['error']);
    }

    public function testSendHandlesMetaStatusFalseOn200(): void
    {
        $adapter = $this->getMockBuilder(FarazSMS::class)
            ->setConstructorArgs(['test-api-key', '+983000505'])
            ->onlyMethods(['request'])
            ->getMock();

        $adapter->expects($this->once())
            ->method('request')
            ->willReturn([
                'statusCode' => 200,
                'response' => [
                    'meta' => ['status' => false, 'message' => 'Insufficient credit'],
                ],
            ]);

        $response = $adapter->send(new SMS(
            to: ['+989121234567'],
            content: 'Hello',
        ));

        $this->assertSame(0, $response['deliveredTo']);
        $this->assertSame('failure', $response['results'][0]['status']);
        $this->assertSame('Insufficient credit', $response['results'][0]['error']);
    }
}
