<?php

declare(strict_types=1);

namespace FoundryCo\TableauApi\Tests\Support;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response as PsrResponse;

/**
 * Builds a Guzzle client backed by a queue of canned responses. Every
 * request sent through it is appended to $history (each entry has 'request'
 * and 'options' keys), so tests can assert on the exact method, URI,
 * headers, and body the library sent — without hitting a real server.
 *
 * $baseUri mirrors what Connection would normally set on its default
 * client, so relative request URIs resolve to realistic absolute ones
 * (matching `TableauConfig::baseApiUrl()` for the server_url/api_version
 * a given test's config uses) instead of coming through relative/host-less.
 *
 * @param list<array{status?: int, body?: array|string, headers?: array}> $responses
 * @param list<array{request: \Psr\Http\Message\RequestInterface, options: array}> $history
 */
function mockedClient(array $responses, array &$history = [], string $baseUri = 'https://tableau.example.com/api/3.24/'): Client
{
    $queue = array_map(
        static fn (array $r) => new PsrResponse(
            $r['status'] ?? 200,
            $r['headers'] ?? [],
            is_array($r['body'] ?? null) ? json_encode($r['body']) : ($r['body'] ?? ''),
        ),
        $responses,
    );

    $stack = HandlerStack::create(new MockHandler($queue));
    $stack->push(Middleware::history($history));

    return new Client(['handler' => $stack, 'base_uri' => $baseUri]);
}

/**
 * Decodes the JSON body of a captured history entry's request.
 */
function requestJson(array $historyEntry): array
{
    return json_decode((string) $historyEntry['request']->getBody(), true) ?? [];
}
