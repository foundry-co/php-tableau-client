<?php

declare(strict_types=1);

use FoundryCo\TableauApi\TableauClient;

use function FoundryCo\TableauApi\Tests\Support\mockedClient;
use function FoundryCo\TableauApi\Tests\Support\requestJson;

function cloningClient(array $responses, array &$history = []): TableauClient
{
    $client = new TableauClient(['server_url' => 'https://tableau.example.com'], mockedClient($responses, $history));
    $client->connection->setCredentials('token', 'site-1');

    return $client;
}

it('reads the source ACL and re-applies each grantee capability set to the target', function () {
    $history = [];
    $client = cloningClient([
        ['body' => ['permissions' => ['granteeCapabilities' => [
            [
                'user' => ['id' => 'user-1'],
                'capabilities' => ['capability' => [
                    ['name' => 'Read', 'mode' => 'Allow'],
                    ['name' => 'Write', 'mode' => 'Allow'],
                ]],
            ],
            [
                'group' => ['id' => 'group-1'],
                'capabilities' => ['capability' => [
                    ['name' => 'ExportData', 'mode' => 'Deny'],
                ]],
            ],
        ]]]], // permissions->get(source)
        ['body' => []], // grant to user-1
        ['body' => []], // grant to group-1
    ], $history);

    $applied = $client->clonePermissions()->run('projects', 'source-proj', 'target-proj');

    expect($history)->toHaveCount(3);

    expect((string) $history[0]['request']->getUri())->toContain('/projects/source-proj/permissions')
        ->and($history[0]['request']->getMethod())->toBe('GET');

    expect((string) $history[1]['request']->getUri())->toContain('/projects/target-proj/permissions');
    $userGrant = requestJson($history[1])['permissions']['granteeCapabilities'][0];
    expect($userGrant['user'])->toBe(['id' => 'user-1'])
        ->and($userGrant['capabilities']['capability'])->toBe([
            ['name' => 'Read', 'mode' => 'Allow'],
            ['name' => 'Write', 'mode' => 'Allow'],
        ]);

    $groupGrant = requestJson($history[2])['permissions']['granteeCapabilities'][0];
    expect($groupGrant['group'])->toBe(['id' => 'group-1'])
        ->and($groupGrant['capabilities']['capability'])->toBe([['name' => 'ExportData', 'mode' => 'Deny']]);

    expect($applied)->toBe([
        ['granteeType' => 'user', 'granteeId' => 'user-1', 'capabilities' => ['Allow' => ['Read', 'Write']]],
        ['granteeType' => 'group', 'granteeId' => 'group-1', 'capabilities' => ['Deny' => ['ExportData']]],
    ]);
});

it('issues one grant call per mode when a grantee has mixed Allow/Deny capabilities', function () {
    $history = [];
    $client = cloningClient([
        ['body' => ['permissions' => ['granteeCapabilities' => [
            [
                'user' => ['id' => 'user-1'],
                'capabilities' => ['capability' => [
                    ['name' => 'Read', 'mode' => 'Allow'],
                    ['name' => 'Delete', 'mode' => 'Deny'],
                ]],
            ],
        ]]]],
        ['body' => []], // Allow grant
        ['body' => []], // Deny grant
    ], $history);

    $client->clonePermissions()->run('workbooks', 'source-wb', 'target-wb');

    expect($history)->toHaveCount(3);

    $allowGrant = requestJson($history[1])['permissions']['granteeCapabilities'][0];
    $denyGrant = requestJson($history[2])['permissions']['granteeCapabilities'][0];

    expect($allowGrant['capabilities']['capability'])->toBe([['name' => 'Read', 'mode' => 'Allow']])
        ->and($denyGrant['capabilities']['capability'])->toBe([['name' => 'Delete', 'mode' => 'Deny']]);
});

it('does nothing when the source has no grantees', function () {
    $history = [];
    $client = cloningClient([
        ['body' => ['permissions' => ['granteeCapabilities' => []]]],
    ], $history);

    $applied = $client->clonePermissions()->run('projects', 'source-proj', 'target-proj');

    expect($applied)->toBe([])
        ->and($history)->toHaveCount(1);
});
