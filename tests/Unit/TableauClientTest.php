<?php

declare(strict_types=1);

use FoundryCo\TableauApi\Config\TableauConfig;
use FoundryCo\TableauApi\Exceptions\TableauException;
use FoundryCo\TableauApi\Resources\Projects;
use FoundryCo\TableauApi\TableauClient;

use function FoundryCo\TableauApi\Tests\Support\mockedClient;

it('accepts a plain config array', function () {
    $client = new TableauClient(['server_url' => 'https://tableau.example.com/']);

    expect($client->config())->toBeInstanceOf(TableauConfig::class)
        ->and($client->config()->serverUrl)->toBe('https://tableau.example.com');
});

it('accepts an already-built TableauConfig object', function () {
    $config = new TableauConfig(serverUrl: 'https://tableau.example.com');
    $client = new TableauClient($config);

    expect($client->config())->toBe($config);
});

it('builds a default Guzzle client when none is injected', function () {
    $client = new TableauClient(['server_url' => 'https://tableau.example.com']);

    expect($client->connection)->not->toBeNull();
});

it('returns the same resource instance on repeated calls', function () {
    $client = new TableauClient(['server_url' => 'https://tableau.example.com'], mockedClient([]));

    expect($client->projects())->toBeInstanceOf(Projects::class)
        ->and($client->projects())->toBe($client->projects());
});

it('signInAs throws when the connected app credentials are not configured', function () {
    $client = new TableauClient(['server_url' => 'https://tableau.example.com'], mockedClient([]));

    $client->signInAs('alice@example.com');
})->throws(TableauException::class, 'requires connected_app_client_id');

it('signInAs succeeds once connected app credentials are configured, impersonating the given user', function () {
    $history = [];
    $client = new TableauClient([
        'server_url' => 'https://tableau.example.com',
        'connected_app_client_id' => 'client-1',
        'connected_app_secret_id' => 'secret-1',
        'connected_app_secret_value' => 'zK9pW3nQeR7tY1uI5oP8aS2dF6gH0jL4mN9bV3cX7z',
    ], mockedClient([
        ['body' => ['credentials' => ['token' => 't', 'site' => ['id' => 's', 'contentUrl' => ''], 'user' => ['id' => 'u']]]],
    ], $history));

    $client->signInAs('alice@example.com');

    $body = json_decode((string) $history[0]['request']->getBody(), true);
    expect($body['credentials'])->toHaveKey('jwt');
});
