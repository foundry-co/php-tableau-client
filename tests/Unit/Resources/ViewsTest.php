<?php

declare(strict_types=1);

use FoundryCo\TableauApi\Config\TableauConfig;
use FoundryCo\TableauApi\Connection;
use FoundryCo\TableauApi\Resources\Views;

use function FoundryCo\TableauApi\Tests\Support\mockedClient;

function viewsResource(array $responses, array &$history = []): Views
{
    $config = TableauConfig::fromArray(['server_url' => 'https://tableau.example.com']);
    $connection = new Connection($config, mockedClient($responses, $history));
    $connection->setCredentials('token', 'site-1');

    return new Views($connection);
}

it('fetches a view preview image and returns the raw body', function () {
    $history = [];
    $views = viewsResource([['body' => 'FAKE-PNG-BYTES']], $history);

    $image = $views->previewImage('wb-1', 'view-1');

    expect($image)->toBe('FAKE-PNG-BYTES');
    $request = $history[0]['request'];
    expect($request->getMethod())->toBe('GET')
        ->and((string) $request->getUri())->toContain('/workbooks/wb-1/views/view-1/previewImage');
});
