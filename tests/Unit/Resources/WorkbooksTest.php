<?php

declare(strict_types=1);

use FoundryCo\TableauApi\Config\TableauConfig;
use FoundryCo\TableauApi\Connection;
use FoundryCo\TableauApi\Resources\Workbooks;

use function FoundryCo\TableauApi\Tests\Support\mockedClient;

function workbooksResource(array $responses, array &$history = []): Workbooks
{
    $config = TableauConfig::fromArray(['server_url' => 'https://tableau.example.com']);
    $connection = new Connection($config, mockedClient($responses, $history));
    $connection->setCredentials('token', 'site-1');

    return new Workbooks($connection);
}

it('publishes a workbook as a multipart request with a JSON request_payload part and the file part', function () {
    $history = [];
    $workbooks = workbooksResource([
        ['body' => ['workbook' => ['id' => 'wb-1', 'name' => 'Sales']]],
    ], $history);

    $result = $workbooks->publish('sales.twbx', 'FAKE-TWBX-BYTES', 'proj-1', overwrite: true);

    expect($result)->toBe(['id' => 'wb-1', 'name' => 'Sales']);

    $request = $history[0]['request'];
    expect($request->getMethod())->toBe('POST')
        ->and((string) $request->getUri())->toContain('/sites/site-1/workbooks')
        ->and($request->getHeaderLine('Content-Type'))->toContain('multipart/form-data');

    $query = [];
    parse_str($request->getUri()->getQuery(), $query);
    expect($query['overwrite'])->toBe('true');

    $body = (string) $request->getBody();
    expect($body)->toContain('name="request_payload"')
        ->and($body)->toContain('name="tableau_workbook"; filename="sales.twbx"')
        ->and($body)->toContain('FAKE-TWBX-BYTES')
        ->and($body)->toContain('"project":{"id":"proj-1"}')
        ->and($body)->toContain('"name":"sales"'); // derived from the filename, since no explicit name given
});

it('derives the workbook name from the filename when none is given', function () {
    $history = [];
    $workbooks = workbooksResource([['body' => ['workbook' => []]]], $history);

    $workbooks->publish('Quarterly Report.twbx', 'bytes', 'proj-1');

    $body = (string) $history[0]['request']->getBody();
    expect($body)->toContain('"name":"Quarterly Report"');
});

it('uses an explicit name over the filename-derived one', function () {
    $history = [];
    $workbooks = workbooksResource([['body' => ['workbook' => []]]], $history);

    $workbooks->publish('file.twbx', 'bytes', 'proj-1', name: 'Custom Name');

    $body = (string) $history[0]['request']->getBody();
    expect($body)->toContain('"name":"Custom Name"');
});

it('defaults overwrite to false when publishing', function () {
    $history = [];
    $workbooks = workbooksResource([['body' => ['workbook' => []]]], $history);

    $workbooks->publish('file.twbx', 'bytes', 'proj-1');

    $query = [];
    parse_str($history[0]['request']->getUri()->getQuery(), $query);
    expect($query['overwrite'])->toBe('false');
});

it('triggers an extract refresh and returns the job payload', function () {
    $history = [];
    $workbooks = workbooksResource([['body' => ['job' => ['id' => 'job-1', 'status' => 'InProgress']]]], $history);

    $job = $workbooks->refreshNow('wb-1');

    expect($job)->toBe(['id' => 'job-1', 'status' => 'InProgress']);
    $request = $history[0]['request'];
    expect($request->getMethod())->toBe('POST')
        ->and((string) $request->getUri())->toContain('/workbooks/wb-1/refresh');
});

it('fetches a workbook preview image and returns the raw body', function () {
    $history = [];
    $workbooks = workbooksResource([['body' => 'FAKE-PNG-BYTES']], $history);

    $image = $workbooks->previewImage('wb-1');

    expect($image)->toBe('FAKE-PNG-BYTES');
    $request = $history[0]['request'];
    expect($request->getMethod())->toBe('GET')
        ->and((string) $request->getUri())->toContain('/workbooks/wb-1/previewImage');
});
