<?php

declare(strict_types=1);

use FoundryCo\TableauApi\Config\TableauConfig;
use FoundryCo\TableauApi\Connection;
use FoundryCo\TableauApi\Resources\Projects;

use function FoundryCo\TableauApi\Tests\Support\mockedClient;
use function FoundryCo\TableauApi\Tests\Support\requestJson;

function projectsResource(array $responses, array &$history = []): Projects
{
    $config = TableauConfig::fromArray(['server_url' => 'https://tableau.example.com']);
    $connection = new Connection($config, mockedClient($responses, $history));
    $connection->setCredentials('token', 'site-1');

    return new Projects($connection);
}

it('transparently walks every page of a list endpoint', function () {
    $history = [];
    $projects = projectsResource([
        ['body' => [
            'projects' => ['project' => [['id' => 'p1', 'name' => 'One'], ['id' => 'p2', 'name' => 'Two']]],
            'pagination' => ['totalAvailable' => 3],
        ]],
        ['body' => [
            'projects' => ['project' => [['id' => 'p3', 'name' => 'Three']]],
            'pagination' => ['totalAvailable' => 3],
        ]],
    ], $history);

    $names = [];
    foreach ($projects->list(pageSize: 2) as $project) {
        $names[] = $project['name'];
    }

    expect($names)->toBe(['One', 'Two', 'Three'])
        ->and($history)->toHaveCount(2);

    $firstQuery = [];
    parse_str($history[0]['request']->getUri()->getQuery(), $firstQuery);
    expect($firstQuery['pageNumber'])->toBe('1')
        ->and($firstQuery['pageSize'])->toBe('2');

    $secondQuery = [];
    parse_str($history[1]['request']->getUri()->getQuery(), $secondQuery);
    expect($secondQuery['pageNumber'])->toBe('2');
});

it('stops paging once totalAvailable has been reached, even mid-page', function () {
    $history = [];
    $projects = projectsResource([
        ['body' => [
            'projects' => ['project' => [['id' => 'p1', 'name' => 'One']]],
            'pagination' => ['totalAvailable' => 1],
        ]],
    ], $history);

    $names = iterator_to_array($projects->list(), false);

    expect($names)->toHaveCount(1)
        ->and($history)->toHaveCount(1);
});

it('does not make any request until the generator is iterated', function () {
    $history = [];
    $projects = projectsResource([
        ['body' => ['projects' => ['project' => []], 'pagination' => ['totalAvailable' => 0]]],
    ], $history);

    $generator = $projects->list();

    expect($history)->toHaveCount(0);

    iterator_to_array($generator);

    expect($history)->toHaveCount(1);
});

it('translates a name filter into a Tableau filter expression', function () {
    $history = [];
    $projects = projectsResource([
        ['body' => ['projects' => ['project' => []], 'pagination' => ['totalAvailable' => 0]]],
    ], $history);

    iterator_to_array($projects->list(['name' => 'Marketing']));

    $query = [];
    parse_str($history[0]['request']->getUri()->getQuery(), $query);
    expect($query['filter'])->toBe('name:eq:Marketing');
});

it('creates a project against the site-scoped endpoint with only the provided attributes', function () {
    $history = [];
    $projects = projectsResource([['body' => ['project' => ['id' => 'p1', 'name' => 'Marketing']]]], $history);

    $projects->create('Marketing');

    $request = $history[0]['request'];
    expect((string) $request->getUri())->toContain('/sites/site-1/projects')
        ->and($request->getMethod())->toBe('POST');

    $body = requestJson($history[0]);
    expect($body['project'])->toBe(['name' => 'Marketing', 'contentPermissions' => 'ManagedByOwner']);
});

it('creates a project including optional attributes when given', function () {
    $history = [];
    $projects = projectsResource([['body' => ['project' => []]]], $history);

    $projects->create('Marketing', description: 'Marketing team content', parentProjectId: 'parent-1');

    $body = requestJson($history[0]);
    expect($body['project'])->toBe([
        'name' => 'Marketing',
        'description' => 'Marketing team content',
        'parentProjectId' => 'parent-1',
        'contentPermissions' => 'ManagedByOwner',
    ]);
});

it('deletes a project by id', function () {
    $history = [];
    $projects = projectsResource([['body' => []]], $history);

    $projects->delete('p1');

    $request = $history[0]['request'];
    expect($request->getMethod())->toBe('DELETE')
        ->and((string) $request->getUri())->toContain('/sites/site-1/projects/p1');
});
