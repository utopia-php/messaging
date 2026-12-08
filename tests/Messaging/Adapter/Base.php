<?php

namespace Utopia\Tests\Adapter;

use PHPUnit\Framework\TestCase;

class Base extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    protected function getLastRequest(): array
    {
        \sleep(2);

        $request = \json_decode(\file_get_contents('http://request-catcher:5000/__last_request__'), true);
        $request['data'] = \json_decode($request['data'], true);

        return $request;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getLastEmail(): array
    {
        sleep(3);

        $emails = \json_decode(\file_get_contents('http://maildev:1080/email'), true);

        if ($emails && \is_array($emails)) {
            return \end($emails);
        }

        return [];
    }

    /**
     * @param  array<string, mixed>  $response
     */
    protected function assertResponse(array $response): void
    {
        $this->assertEquals(1, $response['deliveredTo'], \var_export($response, true));
        $this->assertEquals('', $response['results'][0]['error'], \var_export($response, true));
        $this->assertEquals('success', $response['results'][0]['status'], \var_export($response, true));
    }

    protected function requireEnvironment(string ...$names): void
    {
        $missing = \array_filter($names, fn (string $name) => (\getenv($name) ?: '') === '');

        if ($missing !== []) {
            $this->markTestSkipped('Missing environment: ' . \implode(', ', $missing));
        }
    }
}
