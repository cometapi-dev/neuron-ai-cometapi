<?php

declare(strict_types=1);

namespace CometAPI\NeuronAI;

use InvalidArgumentException;
use NeuronAI\HttpClient\HttpClientInterface;
use NeuronAI\Providers\OpenAILike;

use function rtrim;
use function trim;

/**
 * CometAPI Chat Completions provider for Neuron AI.
 *
 * Uses CometAPI's OpenAI-compatible gateway (https://api.cometapi.com/v1)
 * to access GPT, Grok, and 500+ models with a single API key.
 */
class CometAPI extends OpenAILike
{
    public const DEFAULT_BASE_URI = 'https://api.cometapi.com/v1';

    /**
     * @param array<string, mixed> $parameters
     */
    public function __construct(
        string $key,
        string $model = 'gpt-6.2-sol',
        array $parameters = [],
        bool $strict_response = false,
        ?HttpClientInterface $httpClient = null,
        string $baseUri = self::DEFAULT_BASE_URI,
    ) {
        $normalizedKey = trim($key);
        if ($normalizedKey === '') {
            throw new InvalidArgumentException('CometAPI API key must not be empty.');
        }

        $normalizedBaseUri = rtrim(trim($baseUri), '/');
        if ($normalizedBaseUri === '') {
            throw new InvalidArgumentException('CometAPI base URI must not be empty.');
        }

        parent::__construct(
            baseUri: $normalizedBaseUri,
            key: $normalizedKey,
            model: $model,
            parameters: $parameters,
            strict_response: $strict_response,
            httpClient: $httpClient,
        );
    }

    public function getBaseUri(): string
    {
        return $this->baseUri;
    }
}
