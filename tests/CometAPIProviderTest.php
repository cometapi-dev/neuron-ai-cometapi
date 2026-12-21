<?php

declare(strict_types=1);

namespace CometAPI\NeuronAI\Tests;

use CometAPI\NeuronAI\CometAPI;
use CometAPI\NeuronAI\CometAPIResponses;
use InvalidArgumentException;
use LogicException;
use NeuronAI\Chat\Messages\UserMessage;
use NeuronAI\HttpClient\HttpClientInterface;
use NeuronAI\HttpClient\HttpMethod;
use NeuronAI\HttpClient\HttpRequest;
use NeuronAI\HttpClient\HttpResponse;
use NeuronAI\HttpClient\StreamInterface;
use PHPUnit\Framework\TestCase;

final class CometAPIProviderTest extends TestCase
{
    private const CHAT_COMPLETION_BODY = '{"choices":[{"index":0,"finish_reason":"stop","message":{"role":"assistant","content":"Hello from CometAPI"}}]}';
    private const RESPONSES_BODY = '{"status":"completed","output":[{"type":"message","content":[{"type":"output_text","text":"Hello from Responses API"}]}]}';

    public function testDefaultBaseUriIsSetForBothProviders(): void
    {
        $chat = new CometAPI(key: 'sk-test-key');
        $responses = new CometAPIResponses(key: 'sk-test-key');

        self::assertSame('https://api.cometapi.com/v1', $chat->getBaseUri());
        self::assertSame('https://api.cometapi.com/v1', $responses->getBaseUri());
        self::assertSame('gpt-6.2-sol', $chat->getModel());
    }

    public function testTrailingSlashInBaseUriIsNormalized(): void
    {
        $chat = new CometAPI(
            key: 'sk-test-key',
            baseUri: 'https://api.cometapi.com/v1/',
        );
        $responses = new CometAPIResponses(
            key: 'sk-test-key',
            baseUri: '  https://proxy.example.com/v1///  ',
        );

        self::assertSame('https://api.cometapi.com/v1', $chat->getBaseUri());
        self::assertSame('https://proxy.example.com/v1', $responses->getBaseUri());
    }

    public function testEmptyKeyThrowsInvalidArgumentExceptionForChatProvider(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new CometAPI(key: '   ');
    }

    public function testEmptyKeyThrowsInvalidArgumentExceptionForResponsesProvider(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new CometAPIResponses(key: '');
    }

    public function testEmptyBaseUriThrowsInvalidArgumentException(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new CometAPI(key: 'sk-test-key', baseUri: '   ');
    }

    public function testChatProviderSendsExpectedHttpRequest(): void
    {
        $client = $this->createRecordingClient(self::CHAT_COMPLETION_BODY);

        $provider = new CometAPI(
            key: 'sk-test-cometapi',
            model: 'grok-4.7',
            parameters: ['temperature' => 0.2],
            httpClient: $client,
        );

        $response = $provider->chat(new UserMessage('Ping'));

        self::assertSame('Hello from CometAPI', $response->message()->getContent());
        self::assertCount(1, $client->requests);

        $request = $client->requests[0];
        self::assertSame(HttpMethod::POST, $request->method);
        self::assertSame('https://api.cometapi.com/v1/chat/completions', $request->uri);
        self::assertSame('Bearer sk-test-cometapi', $request->headers['Authorization'] ?? null);
        self::assertIsArray($request->body);
        self::assertSame('grok-4.7', $request->body['model'] ?? null);
        self::assertSame(0.2, $request->body['temperature'] ?? null);
    }

    public function testResponsesProviderSendsExpectedHttpRequest(): void
    {
        $client = $this->createRecordingClient(self::RESPONSES_BODY);

        $provider = new CometAPIResponses(
            key: 'sk-test-responses',
            model: 'gpt-6.2-sol',
            parameters: ['max_output_tokens' => 256],
            httpClient: $client,
            baseUri: 'https://api.cometapi.com/v1/',
        );

        $response = $provider->chat(new UserMessage('Ping'));

        self::assertSame('Hello from Responses API', $response->message()->getContent());
        self::assertCount(1, $client->requests);

        $request = $client->requests[0];
        self::assertSame(HttpMethod::POST, $request->method);
        self::assertSame('https://api.cometapi.com/v1/responses', $request->uri);
        self::assertSame('Bearer sk-test-responses', $request->headers['Authorization'] ?? null);
        self::assertIsArray($request->body);
        self::assertSame('gpt-6.2-sol', $request->body['model'] ?? null);
        self::assertSame(256, $request->body['max_output_tokens'] ?? null);
    }

    private function createRecordingClient(string $responseBody): HttpClientInterface
    {
        return new class ($responseBody) implements HttpClientInterface {
            /** @var list<HttpRequest> */
            public array $requests = [];

            public function __construct(private readonly string $responseBody)
            {
            }

            public function request(HttpRequest $request): HttpResponse
            {
                $this->requests[] = $request;

                return new HttpResponse(
                    statusCode: 200,
                    body: $this->responseBody,
                    headers: ['Content-Type' => 'application/json'],
                );
            }

            public function stream(HttpRequest $request): StreamInterface
            {
                throw new LogicException('Streaming is not used in this unit test.');
            }
        };
    }
}
