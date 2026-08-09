<?php

declare(strict_types=1);

use FoundryCo\TableauApi\TableauClient;

use function FoundryCo\TableauApi\Tests\Support\mockedClient;
use function FoundryCo\TableauApi\Tests\Support\requestJson;

function provisioningClient(array $responses, array &$history = []): TableauClient
{
    $client = new TableauClient(['server_url' => 'https://tableau.example.com'], mockedClient($responses, $history));
    $client->connection->setCredentials('token', 'site-1');

    return $client;
}

it('creates a new user, adds them to groups, and grants project permissions', function () {
    $history = [];
    $client = provisioningClient([
        ['body' => ['users' => ['user' => []], 'pagination' => ['totalAvailable' => 0]]], // findByName: no match
        ['body' => ['user' => ['id' => 'user-1', 'name' => 'alice@example.com']]], // users->add()
        ['body' => []], // groups->addUser(group-a)
        ['body' => []], // groups->addUser(group-b)
        ['body' => []], // permissions->grant(project-1)
    ], $history);

    $user = $client->provisionUser()->run(
        name: 'alice@example.com',
        siteRole: 'Explorer',
        groupIds: ['group-a', 'group-b'],
        projectPermissions: ['project-1' => ['Read', 'Filter']],
    );

    expect($user)->toBe(['id' => 'user-1', 'name' => 'alice@example.com'])
        ->and($history)->toHaveCount(5);

    // Order matters: find, create, then each group add, then each permission grant.
    expect((string) $history[1]['request']->getUri())->toContain('/users')
        ->and(requestJson($history[1])['user'])->toBe(['name' => 'alice@example.com', 'siteRole' => 'Explorer']);

    expect((string) $history[2]['request']->getUri())->toContain('/groups/group-a/users')
        ->and(requestJson($history[2])['user'])->toBe(['id' => 'user-1']);

    expect((string) $history[3]['request']->getUri())->toContain('/groups/group-b/users');

    expect((string) $history[4]['request']->getUri())->toContain('/projects/project-1/permissions');
    $grant = requestJson($history[4])['permissions']['granteeCapabilities'][0];
    expect($grant['user'])->toBe(['id' => 'user-1'])
        ->and($grant['capabilities']['capability'])->toBe([
            ['name' => 'Read', 'mode' => 'Allow'],
            ['name' => 'Filter', 'mode' => 'Allow'],
        ]);
});

it('reuses an existing user instead of creating a duplicate', function () {
    $history = [];
    $client = provisioningClient([
        ['body' => [
            'users' => ['user' => [['id' => 'existing-1', 'name' => 'bob@example.com']]],
            'pagination' => ['totalAvailable' => 1],
        ]], // findByName: match
        ['body' => []], // groups->addUser
    ], $history);

    $user = $client->provisionUser()->run(
        name: 'bob@example.com',
        siteRole: 'Viewer',
        groupIds: ['group-a'],
    );

    expect($user)->toBe(['id' => 'existing-1', 'name' => 'bob@example.com'])
        ->and($history)->toHaveCount(2); // no POST /users call at all
});

it('does nothing beyond find/create when no groups or permissions are given', function () {
    $history = [];
    $client = provisioningClient([
        ['body' => ['users' => ['user' => []], 'pagination' => ['totalAvailable' => 0]]],
        ['body' => ['user' => ['id' => 'user-1', 'name' => 'carol@example.com']]],
    ], $history);

    $client->provisionUser()->run(name: 'carol@example.com', siteRole: 'Viewer');

    expect($history)->toHaveCount(2);
});
