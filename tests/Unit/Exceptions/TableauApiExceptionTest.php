<?php

declare(strict_types=1);

use FoundryCo\TableauApi\Exceptions\TableauApiException;
use FoundryCo\TableauApi\Http\Response;

it('parses the Tableau error envelope into a descriptive exception', function () {
    $response = new Response(409, [], json_encode([
        'error' => ['code' => '409009', 'summary' => 'Conflict', 'detail' => 'Project already exists.'],
    ]));

    $exception = TableauApiException::fromResponse($response);

    expect($exception->tableauErrorCode)->toBe('409009')
        ->and($exception->tableauDetail)->toBe('Project already exists.')
        ->and($exception->httpStatus)->toBe(409)
        ->and($exception->response)->toBe($response)
        ->and($exception->getMessage())->toBe('Conflict: Project already exists. (HTTP 409, Tableau error code 409009)');
});

it('falls back to a generic message when the error envelope is missing detail', function () {
    $response = new Response(500, [], json_encode(['error' => ['code' => '500001', 'summary' => 'Internal Error']]));

    $exception = TableauApiException::fromResponse($response);

    expect($exception->getMessage())->toBe('Internal Error (HTTP 500, Tableau error code 500001)')
        ->and($exception->tableauDetail)->toBeNull();
});

it('handles a response with no error envelope at all', function () {
    $response = new Response(503, [], '');

    $exception = TableauApiException::fromResponse($response);

    expect($exception->getMessage())->toBe('Unknown Tableau API error (HTTP 503)')
        ->and($exception->tableauErrorCode)->toBeNull();
});
