<?php

declare(strict_types=1);

use FoundryCo\TableauApi\Config\TableauConfig;
use FoundryCo\TableauApi\Connection;
use FoundryCo\TableauApi\Exceptions\TableauApiException;
use FoundryCo\TableauApi\Exceptions\TableauException;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Request as PsrRequest;
use GuzzleHttp\Psr7\Response as PsrResponse;

use function FoundryCo\TableauApi\Tests\Support\mockedClient;

function connection(array $configOverrides = [], array $responses = [], array &$history = []): Connection
{
    $config = TableauConfig::fromArray(['server_url' => 'https://tableau.example.com', ...$configOverrides]);

    return new Connection($config, mockedClient($responses, $history, $config->baseApiUrl().'/'));
}

it('sends requests relative to the versioned api base url', function () {
    $history = [];
    $conn = connection(['api_version' => '3.20'], [['body' => ['ok' => true]]], $history);

    $conn->get('serverInfo');

    expect((string) $history[0]['request']->getUri())->toBe('https://tableau.example.com/api/3.20/serverInfo');
});

it('substitutes {site} with the authenticated site id', function () {
    $history = [];
    $conn = connection([], [['body' => ['ok' => true]]], $history);
    $conn->setCredentials('token-abc', 'site-123');

    $conn->get('sites/{site}/projects');

    expect((string) $history[0]['request']->getUri())->toContain('/sites/site-123/projects');
});

it('throws when a {site}-scoped request is made before signing in', function () {
    $conn = connection();

    $conn->get('sites/{site}/projects');
})->throws(TableauApiException::class, 'no site is set');

it('sends the X-Tableau-Auth header once credentials are set, and omits it otherwise', function () {
    $history = [];
    $conn = connection([], [['body' => []], ['body' => []]], $history);

    $conn->get('auth/signin', withAuth: false);
    expect($history[0]['request']->hasHeader('X-Tableau-Auth'))->toBeFalse();

    $conn->setCredentials('token-abc', 'site-1');
    $conn->get('serverInfo');
    expect($history[1]['request']->getHeaderLine('X-Tableau-Auth'))->toBe('token-abc');
});

it('maps a Tableau error envelope to TableauApiException with the parsed details', function () {
    $conn = connection([], [[
        'status' => 409,
        'body' => ['error' => ['code' => '409009', 'summary' => 'Conflict', 'detail' => 'Project already exists.']],
    ]]);

    try {
        $conn->get('projects');
        expect(false)->toBeTrue('Expected an exception to be thrown.');
    } catch (TableauApiException $e) {
        expect($e->tableauErrorCode)->toBe('409009')
            ->and($e->tableauDetail)->toBe('Project already exists.')
            ->and($e->httpStatus)->toBe(409)
            ->and($e->getMessage())->toContain('Conflict')
            ->and($e->getMessage())->toContain('409009');
    }
});

it('retries transport-level failures up to max_retries, then throws', function () {
    $stack = HandlerStack::create(new MockHandler([
        new ConnectException('boom', new PsrRequest('GET', 'https://x/api/3.24/serverInfo')),
        new ConnectException('boom', new PsrRequest('GET', 'https://x/api/3.24/serverInfo')),
        new ConnectException('boom', new PsrRequest('GET', 'https://x/api/3.24/serverInfo')),
    ]));

    $config = TableauConfig::fromArray([
        'server_url' => 'https://x',
        'max_retries' => 2,
        'retry_delay_ms' => 1,
    ]);
    $conn = new Connection($config, new \GuzzleHttp\Client(['handler' => $stack]));

    $conn->get('serverInfo');
})->throws(TableauException::class);

it('succeeds if a retry after a transport failure returns a good response', function () {
    $stack = HandlerStack::create(new MockHandler([
        new ConnectException('boom', new PsrRequest('GET', 'https://x/api/3.24/serverInfo')),
        new PsrResponse(200, [], json_encode(['ok' => true])),
    ]));

    $config = TableauConfig::fromArray([
        'server_url' => 'https://x',
        'max_retries' => 2,
        'retry_delay_ms' => 1,
    ]);
    $conn = new Connection($config, new \GuzzleHttp\Client(['handler' => $stack]));

    $response = $conn->get('serverInfo');

    expect($response->json('ok'))->toBeTrue();
});

it('builds a default Guzzle client from config when none is injected', function () {
    $config = TableauConfig::fromArray(['server_url' => 'https://tableau.example.com']);
    $conn = new Connection($config);

    expect($conn->config()->serverUrl)->toBe('https://tableau.example.com');
});
