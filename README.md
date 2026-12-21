# CometAPI Provider for Neuron AI

Official [CometAPI](https://www.cometapi.com) provider package for [Neuron AI](https://github.com/neuron-core/neuron-ai) (PHP) — access GPT, Grok, and 500+ models through a single OpenAI-compatible API key (`https://api.cometapi.com/v1`).

## Requirements

- PHP `^8.1`
- `neuron-core/neuron-ai` `^4.0`

## Installation

```bash
composer require cometapi-dev/neuron-ai-cometapi
```

## Quickstart

Set your API key in the environment (`COMETAPI_API_KEY`) and return `CometAPI` from your Neuron `Agent::provider()` method:

```php
<?php

declare(strict_types=1);

namespace App\Neuron;

use CometAPI\NeuronAI\CometAPI;
use NeuronAI\Agent\Agent;
use NeuronAI\Chat\Messages\SystemMessage;
use NeuronAI\Chat\Messages\UserMessage;
use NeuronAI\Providers\AIProviderInterface;

class AssistantAgent extends Agent
{
    protected function provider(): AIProviderInterface
    {
        return new CometAPI(
            key: (string) getenv('COMETAPI_API_KEY'),
            model: 'gpt-6.2-sol', // Or 'grok-4.7' or any model ID supported by CometAPI
        );
    }

    protected function instructions(): SystemMessage
    {
        return new SystemMessage('You are a concise, helpful engineering assistant.');
    }
}

$response = AssistantAgent::make()
    ->chat(new UserMessage('Summarize the benefits of PSR-4 autoloading in two sentences.'))
    ->getMessage();

echo $response->getContent();
```

## Using the Responses API

For workflows that target the OpenAI Responses API (`/responses`), use `CometAPIResponses`:

```php
use CometAPI\NeuronAI\CometAPIResponses;

$provider = new CometAPIResponses(
    key: (string) getenv('COMETAPI_API_KEY'),
    model: 'gpt-6.2-sol',
);
```

## Customizing Parameters & Base URI

Pass provider parameters (such as `temperature` or `max_tokens`), toggle strict structured responses, or override the base URI (for example, when routing through an internal proxy):

```php
use CometAPI\NeuronAI\CometAPI;

$provider = new CometAPI(
    key: (string) getenv('COMETAPI_API_KEY'),
    model: 'grok-4.7',
    parameters: [
        'temperature' => 0.2,
    ],
    strict_response: false,
    baseUri: 'https://api.cometapi.com/v1',
);
```

## Testing

The test suite runs completely offline using an in-memory `HttpClientInterface` double:

```bash
composer install
composer test
```

## License

MIT License. See [LICENSE](LICENSE) for details.
