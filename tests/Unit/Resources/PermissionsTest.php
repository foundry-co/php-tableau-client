<?php

declare(strict_types=1);

use FoundryCo\TableauApi\Config\TableauConfig;
use FoundryCo\TableauApi\Connection;
use FoundryCo\TableauApi\Resources\Permissions;

use function FoundryCo\TableauApi\Tests\Support\mockedClient;
use function FoundryCo\TableauApi\Tests\Support\requestJson;

function permissionsResource(array $responses, array &$history = []): Permissions
{
    $config = TableauConfig::fromArray(['server_url' => 'https://tableau.example.com']);
    $connection = new Connection($config, mockedClient($responses, $history));
    $connection->setCredentials('token', 'site-1');

    return new Permissions($connection);
}

it('grants capabilities to a user against the correct content-type endpoint', function () {
    $history = [];
    $permissions = permissionsResource([['body' => []]], $history);

    $permissions->grant('projects', 'proj-1', 'user', 'user-1', ['Read', 'Write']);

    $request = $history[0]['request'];
    expect($request->getMethod())->toBe('PUT')
        ->and((string) $request->getUri())->toContain('/sites/site-1/projects/proj-1/permissions');

    $body = requestJson($history[0]);
    $grantee = $body['permissions']['granteeCapabilities'][0];

    expect(array_keys($body['permissions']))->toBe(['granteeCapabilities'])
        ->and($grantee['user'])->toBe(['id' => 'user-1'])
        ->and($grantee['capabilities']['capability'])->toBe([
            ['name' => 'Read', 'mode' => 'Allow'],
            ['name' => 'Write', 'mode' => 'Allow'],
        ]);
});

it('grants capabilities to a group with a custom mode', function () {
    $history = [];
    $permissions = permissionsResource([['body' => []]], $history);

    $permissions->grant('workbooks', 'wb-1', 'group', 'group-1', ['ExportData'], mode: 'Deny');

    $body = requestJson($history[0]);
    $grantee = $body['permissions']['granteeCapabilities'][0];

    expect($grantee['group'])->toBe(['id' => 'group-1'])
        ->and($grantee['capabilities']['capability'])->toBe([['name' => 'ExportData', 'mode' => 'Deny']]);
});

it('revokes a single capability via a DELETE to the grantee/capability/mode path', function () {
    $history = [];
    $permissions = permissionsResource([['body' => []]], $history);

    $permissions->revoke('projects', 'proj-1', 'user', 'user-1', 'Read', 'Allow');

    $request = $history[0]['request'];
    expect($request->getMethod())->toBe('DELETE')
        ->and((string) $request->getUri())->toContain('/projects/proj-1/permissions/users/user-1/Read/Allow');
});

it('rejects an unsupported content type before making any request', function () {
    $history = [];
    $permissions = permissionsResource([], $history);

    $permissions->grant('not-a-real-type', 'id-1', 'user', 'user-1', ['Read']);
})->throws(InvalidArgumentException::class);

it('deleteAllForGrantee issues one revoke call per capability/mode pair', function () {
    $history = [];
    $permissions = permissionsResource([['body' => []], ['body' => []]], $history);

    $permissions->deleteAllForGrantee('projects', 'proj-1', 'user', 'user-1', [
        'Read' => 'Allow',
        'Write' => 'Deny',
    ]);

    expect($history)->toHaveCount(2)
        ->and((string) $history[0]['request']->getUri())->toContain('/Read/Allow')
        ->and((string) $history[1]['request']->getUri())->toContain('/Write/Deny');
});
