<?php

declare(strict_types=1);

use FoundryCo\TableauApi\Exceptions\TableauException;
use FoundryCo\TableauApi\TableauClient;

use function FoundryCo\TableauApi\Tests\Support\mockedClient;

function clientReadyToRefresh(array $responses, array &$history = []): TableauClient
{
    $client = new TableauClient(['server_url' => 'https://tableau.example.com'], mockedClient($responses, $history));
    // Pre-seed an authenticated session so refresh/job calls don't need a sign-in response queued.
    $client->connection->setCredentials('token', 'site-1');

    return $client;
}

it('kicks off a workbook refresh and polls until the job succeeds', function () {
    $history = [];
    $client = clientReadyToRefresh([
        ['body' => ['job' => ['id' => 'job-1', 'status' => 'InProgress']]], // refreshNow()
        ['body' => ['job' => ['id' => 'job-1', 'status' => 'InProgress']]], // status(): still running
        ['body' => ['job' => ['id' => 'job-1', 'status' => 'Success', 'finishCode' => '0']]], // status(): done
    ], $history);

    $job = $client->refreshAndAwait()->workbook('wb-1', pollSeconds: 0, timeoutSeconds: 60);

    expect($job['finishCode'])->toBe('0')
        ->and($history)->toHaveCount(3)
        ->and((string) $history[0]['request']->getUri())->toContain('/workbooks/wb-1/refresh');
});

it('kicks off a datasource refresh and awaits completion', function () {
    $history = [];
    $client = clientReadyToRefresh([
        ['body' => ['job' => ['id' => 'job-2', 'status' => 'InProgress']]],
        ['body' => ['job' => ['id' => 'job-2', 'status' => 'Success', 'finishCode' => '0']]],
    ], $history);

    $job = $client->refreshAndAwait()->datasource('ds-1', pollSeconds: 0);

    expect($job['id'])->toBe('job-2')
        ->and((string) $history[0]['request']->getUri())->toContain('/datasources/ds-1/refresh');
});

it('runs a flow and awaits completion', function () {
    $history = [];
    $client = clientReadyToRefresh([
        ['body' => ['job' => ['id' => 'job-3', 'status' => 'InProgress']]],
        ['body' => ['job' => ['id' => 'job-3', 'status' => 'Success', 'finishCode' => '0']]],
    ], $history);

    $job = $client->refreshAndAwait()->flow('flow-1', pollSeconds: 0);

    expect($job['id'])->toBe('job-3')
        ->and((string) $history[0]['request']->getUri())->toContain('/flows/flow-1/run');
});

it('throws when the job finishes with a non-success finish code', function () {
    $history = [];
    $client = clientReadyToRefresh([
        ['body' => ['job' => ['id' => 'job-1', 'status' => 'Failed', 'finishCode' => '1']]],
    ], $history);

    $client->refreshAndAwait()->await('job-1', pollSeconds: 0);
})->throws(TableauException::class, 'finished unsuccessfully');

it('throws a timeout error if the job never finishes in time', function () {
    $history = [];
    $client = clientReadyToRefresh([
        ['body' => ['job' => ['id' => 'job-1', 'status' => 'InProgress']]],
    ], $history);

    $client->refreshAndAwait()->await('job-1', pollSeconds: 0, timeoutSeconds: 0);
})->throws(TableauException::class, 'Timed out');
