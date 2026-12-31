<?php

declare(strict_types=1);

namespace Utopia\Messaging\Adapter\SMS;

use Utopia\Messaging\Adapter\SMS as SMSAdapter;
use Utopia\Messaging\Messages\SMS as SMSMessage;
use Utopia\Messaging\Response;

// Reference Material
// https://docs.farazsms.com
class FarazSMS extends SMSAdapter
{
    protected const NAME = 'FarazSMS';

    private const string DEFAULT_ENDPOINT = 'https://api.farazsms.com';

    private const string PATH_SIMPLE = '/ws/v1/sms/simple';

    private const int MAX_MESSAGES_PER_REQUEST = 100;

    private readonly string $endpoint;

    /**
     * @param  string  $apiKey Faraz SMS API key sent in the Api-Key header.
     * @param  string|null  $from Default sender line number (e.g. +983000505). Falls back to the message sender.
     * @param  string|null  $endpoint Optional API base URL override (defaults to https://api.farazsms.com).
     * @param  string  $numberFormat Digit format for message numbers ('english' or 'persian').
     */
    public function __construct(
        private readonly string $apiKey,
        private readonly ?string $from = null,
        ?string $endpoint = null,
        private readonly string $numberFormat = 'english',
    ) {
        $this->endpoint = rtrim($endpoint ?? self::DEFAULT_ENDPOINT, '/');

        parent::__construct();
    }

    public function getName(): string
    {
        return static::NAME;
    }

    public function getMaxMessagesPerRequest(): int
    {
        return self::MAX_MESSAGES_PER_REQUEST;
    }

    /**
     * {@inheritdoc}
     */
    protected function process(SMSMessage $message): array
    {
        $recipients = $message->getTo();
        $from = $this->from ?? $message->getFrom();
        $response = new Response($this->getType());

        $result = $this->request(
            method: 'POST',
            url: $this->endpoint.self::PATH_SIMPLE,
            headers: [
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'Api-Key' => $this->apiKey,
            ],
            body: [
                'line_number' => $from,
                'text' => $message->getContent(),
                'recipients' => $recipients,
                'number_format' => $this->numberFormat,
            ],
        );

        $statusCode = $result['statusCode'] ?? 0;
        $body = is_array($result['response'] ?? null) ? $result['response'] : [];
        $metaStatus = $body['meta']['status'] ?? true;

        if ($statusCode >= 200 && $statusCode < 300 && $metaStatus !== false) {
            $response->setDeliveredTo(\count($recipients));
            foreach ($recipients as $to) {
                $response->addResult($to);
            }

            return $response->toArray();
        }

        $error = $body['meta']['message']
            ?? $body['message']
            ?? $body['error']
            ?? "Faraz SMS request failed with status {$statusCode}";

        foreach ($recipients as $to) {
            $response->addResult($to, (string) $error);
        }

        return $response->toArray();
    }
}
