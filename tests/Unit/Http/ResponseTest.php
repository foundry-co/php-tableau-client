<?php

declare(strict_types=1);

use FoundryCo\TableauApi\Http\Response;

it('decodes the JSON body and reads nested keys with dot notation', function () {
    $response = new Response(200, [], json_encode(['job' => ['id' => 'job-1', 'nested' => ['deep' => 'value']]]));

    expect($response->json())->toBe(['job' => ['id' => 'job-1', 'nested' => ['deep' => 'value']]])
        ->and($response->json('job.id'))->toBe('job-1')
        ->and($response->json('job.nested.deep'))->toBe('value');
});

it('returns the default when a dotted key is missing', function () {
    $response = new Response(200, [], json_encode(['job' => ['id' => 'job-1']]));

    expect($response->json('job.missing', 'fallback'))->toBe('fallback')
        ->and($response->json('missing.entirely'))->toBeNull();
});

it('exposes status, body, and success/failure', function () {
    $ok = new Response(200, [], '{}');
    $clientError = new Response(404, [], '{}');
    $serverError = new Response(500, [], '{}');

    expect($ok->successful())->toBeTrue()->and($ok->failed())->toBeFalse()
        ->and($clientError->successful())->toBeFalse()->and($clientError->failed())->toBeTrue()
        ->and($serverError->failed())->toBeTrue()
        ->and($ok->status())->toBe(200)
        ->and($ok->body())->toBe('{}');
});

it('reads a header case-insensitively', function () {
    $response = new Response(200, ['X-Custom-Header' => ['abc']], '{}');

    expect($response->header('x-custom-header'))->toBe('abc')
        ->and($response->header('X-CUSTOM-HEADER'))->toBe('abc')
        ->and($response->header('missing'))->toBeNull();
});

it('treats a non-JSON body as an empty decoded payload rather than throwing', function () {
    $response = new Response(200, [], 'not json at all');

    expect($response->json())->toBe([]);
});
