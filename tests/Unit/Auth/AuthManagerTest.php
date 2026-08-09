<?php

declare(strict_types=1);

use FoundryCo\TableauApi\Auth\AuthManager;
use FoundryCo\TableauApi\Config\TableauConfig;
use FoundryCo\TableauApi\Connection;
use FoundryCo\TableauApi\Exceptions\TableauException;

use function FoundryCo\TableauApi\Tests\Support\mockedClient;
use function FoundryCo\TableauApi\Tests\Support\requestJson;

function authManager(array $configOverrides, array $responses, array &$history = []): AuthManager
{
    $config = TableauConfig::fromArray(['server_url' => 'https://tableau.example.com', ...$configOverrides]);
    $connection = new Connection($config, mockedClient($responses, $history));

    return new AuthManager($connection);
}

function signInPayload(string $userId = 'user-1'): array
{
    return [
        'credentials' => [
            'token' => 'the-token',
            'site' => ['id' => 'site-1', 'contentUrl' => 'marketing'],
            'user' => ['id' => $userId],
        ],
    ];
}

it('signs in with a personal access token and posts the expected credentials shape', function () {
    $history = [];
    $auth = authManager(
        ['token_name' => 'my-token', 'token_secret' => 'shh', 'site_content_url' => 'marketing'],
        [['body' => signInPayload()]],
        $history,
    );

    $result = $auth->signIn();

    expect($result->token)->toBe('the-token')
        ->and($result->siteId)->toBe('site-1')
        ->and($auth->isSignedIn())->toBeTrue();

    expect($history)->toHaveCount(1);
    $request = $history[0]['request'];
    expect((string) $request->getUri())->toContain('/auth/signin')
        ->and($request->getMethod())->toBe('POST');

    $body = requestJson($history[0]);
    expect($body['credentials']['personalAccessTokenName'])->toBe('my-token')
        ->and($body['credentials']['personalAccessTokenSecret'])->toBe('shh')
        ->and($body['credentials']['site']['contentUrl'])->toBe('marketing');
});

it('signs in with username and password when no PAT is configured', function () {
    $history = [];
    $auth = authManager(
        ['username' => 'alice', 'password' => 'secret'],
        [['body' => signInPayload()]],
        $history,
    );

    $auth->signIn();

    $body = requestJson($history[0]);
    expect($body['credentials']['name'])->toBe('alice')
        ->and($body['credentials']['password'])->toBe('secret');
});

it('prefers a connected app over a PAT and username/password when all are configured', function () {
    $history = [];
    $auth = authManager(
        [
            'connected_app_client_id' => 'client-1',
            'connected_app_secret_id' => 'secret-1',
            'connected_app_secret_value' => 'zK9pW3nQeR7tY1uI5oP8aS2dF6gH0jL4mN9bV3cX7z',
            'connected_app_user' => 'alice@example.com',
            'token_name' => 'ignored',
            'token_secret' => 'ignored',
        ],
        [['body' => signInPayload()]],
        $history,
    );

    $auth->signIn();

    $body = requestJson($history[0]);
    expect($body['credentials'])->toHaveKey('jwt')
        ->and($body['credentials'])->not->toHaveKey('personalAccessTokenName');
});

it('throws when no credentials are configured at all', function () {
    $auth = authManager([], []);

    $auth->signIn();
})->throws(TableauException::class);

it('memoizes signIn: a second call does not hit the network while the session is valid', function () {
    $history = [];
    $auth = authManager(
        ['token_name' => 'n', 'token_secret' => 's'],
        [['body' => signInPayload()]], // only one response queued
        $history,
    );

    $first = $auth->signIn();
    $second = $auth->signIn();

    expect($second)->toBe($first)
        ->and($history)->toHaveCount(1);
});

it('re-authenticates when force is true even if the session is still valid', function () {
    $history = [];
    $auth = authManager(
        ['token_name' => 'n', 'token_secret' => 's'],
        [
            ['body' => signInPayload('user-1')],
            ['body' => signInPayload('user-2')],
        ],
        $history,
    );

    $auth->signIn();
    $second = $auth->signIn(force: true);

    expect($second->userId)->toBe('user-2')
        ->and($history)->toHaveCount(2);
});

it('re-authenticates automatically once the session has expired', function () {
    $history = [];
    $auth = authManager(
        ['token_name' => 'n', 'token_secret' => 's'],
        [
            ['body' => signInPayload('user-1')],
            ['body' => signInPayload('user-2')],
        ],
        $history,
    );

    $auth->signIn();

    // Force the in-memory session to look expired without waiting on a clock.
    (function () {
        $this->expiresAt = time() - 1;
    })->call($auth);

    $second = $auth->signIn();

    expect($second->userId)->toBe('user-2')
        ->and($auth->isExpired())->toBeFalse()
        ->and($history)->toHaveCount(2);
});

it('signOut posts to auth/signout and clears the in-memory session', function () {
    $history = [];
    $auth = authManager(
        ['token_name' => 'n', 'token_secret' => 's'],
        [
            ['body' => signInPayload()],
            ['status' => 204, 'body' => ''],
        ],
        $history,
    );

    $auth->signIn();
    $auth->signOut();

    expect($auth->isSignedIn())->toBeFalse()
        ->and($history)->toHaveCount(2)
        ->and((string) $history[1]['request']->getUri())->toContain('/auth/signout');
});

it('signOut is a no-op when never signed in', function () {
    $history = [];
    $auth = authManager(['token_name' => 'n', 'token_secret' => 's'], [], $history);

    $auth->signOut();

    expect($history)->toHaveCount(0);
});

it('switchSite posts to auth/switchSite and applies the new session', function () {
    $history = [];
    $auth = authManager(
        ['token_name' => 'n', 'token_secret' => 's'],
        [
            ['body' => signInPayload()],
            ['body' => signInPayload('user-on-other-site')],
        ],
        $history,
    );

    $auth->signIn();
    $result = $auth->switchSite('other-site');

    expect($result->userId)->toBe('user-on-other-site')
        ->and((string) $history[1]['request']->getUri())->toContain('/auth/switchSite');

    $body = requestJson($history[1]);
    expect($body['site']['contentUrl'])->toBe('other-site');
});
