<?php

declare(strict_types=1);

use FoundryCo\TableauApi\Auth\ConnectedAppToken;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

const CONNECTED_APP_SECRET = 'zK9pW3nQeR7tY1uI5oP8aS2dF6gH0jL4mN9bV3cX7z';

it('signs a JWT with the header and claims Tableau Connected Apps expect', function () {
    $jwt = ConnectedAppToken::build(
        clientId: 'client-123',
        secretId: 'secret-456',
        secretValue: CONNECTED_APP_SECRET,
        subjectUser: 'alice@example.com',
        scopes: ['tableau:content:read', 'tableau:content:write'],
    );

    [$headerB64] = explode('.', $jwt);
    $padded = strtr($headerB64, '-_', '+/');
    $padded .= str_repeat('=', (4 - strlen($padded) % 4) % 4);
    $header = json_decode(base64_decode($padded), true);

    expect($header['alg'])->toBe('HS256')
        ->and($header['kid'])->toBe('secret-456')
        ->and($header['iss'])->toBe('client-123');

    $payload = JWT::decode($jwt, new Key(CONNECTED_APP_SECRET, 'HS256'));

    expect($payload->iss)->toBe('client-123')
        ->and($payload->sub)->toBe('alice@example.com')
        ->and($payload->aud)->toBe('tableau')
        ->and($payload->scp)->toBe(['tableau:content:read', 'tableau:content:write'])
        ->and($payload->jti)->not->toBeEmpty();
});

it('rejects the token as invalid when signed with the wrong secret', function () {
    $jwt = ConnectedAppToken::build('client-123', 'secret-456', CONNECTED_APP_SECRET, 'alice', ['tableau:content:read']);

    JWT::decode($jwt, new Key('a-completely-different-secret-value-here', 'HS256'));
})->throws(\Firebase\JWT\SignatureInvalidException::class);

it('caps the token lifetime at 10 minutes even if a longer ttl is requested', function () {
    $jwt = ConnectedAppToken::build(
        clientId: 'client-123',
        secretId: 'secret-456',
        secretValue: CONNECTED_APP_SECRET,
        subjectUser: 'alice',
        scopes: [],
        ttlSeconds: 3600,
    );

    $payload = JWT::decode($jwt, new Key(CONNECTED_APP_SECRET, 'HS256'));

    expect($payload->exp - time())->toBeLessThanOrEqual(600);
});

it('mints a fresh jti on every call so tokens are never replayed', function () {
    $first = ConnectedAppToken::build('c', 's', CONNECTED_APP_SECRET, 'alice', []);
    $second = ConnectedAppToken::build('c', 's', CONNECTED_APP_SECRET, 'alice', []);

    $jtiOf = fn (string $jwt) => JWT::decode($jwt, new Key(CONNECTED_APP_SECRET, 'HS256'))->jti;

    expect($jtiOf($first))->not->toBe($jtiOf($second));
});
