<?php

namespace Utopia\Tests\Adapter\SMS;

use Utopia\Messaging\Adapter\SMS\Fast2SMS;
use Utopia\Messaging\Messages\SMS;
use Utopia\Tests\Adapter\Base;

class Fast2SMSTest extends Base
{
    /**
     * Test Quick SMS route
     */
    public function testQuickSMS(): void
    {
        $this->requireEnvironment('FAST2SMS_API_KEY', 'FAST2SMS_TO');

        $sender = new Fast2SMS(
            apiKey: getenv('FAST2SMS_API_KEY'),
            useDLT: false
        );

        $message = new SMS(
            to: [getenv('FAST2SMS_TO')],
            content: 'Test Quick SMS Content',
        );

        $response = $sender->send($message);

        $this->assertResponse($response);
    }

    /**
     * Test DLT route
     */
    public function testDLTSMS(): void
    {
        $this->requireEnvironment('FAST2SMS_API_KEY', 'FAST2SMS_SENDER_ID', 'FAST2SMS_MESSAGE_ID', 'FAST2SMS_TO');

        $sender = new Fast2SMS(
            apiKey: getenv('FAST2SMS_API_KEY'),
            senderId: getenv('FAST2SMS_SENDER_ID'),
            messageId: getenv('FAST2SMS_MESSAGE_ID'),
            useDLT: true
        );

        $message = new SMS(
            to: [getenv('FAST2SMS_TO')],
            content: '12345',
        );

        $response = $sender->send($message);

        $this->assertResponse($response);
    }
}
