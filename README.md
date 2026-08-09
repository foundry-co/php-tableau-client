# foundry-co/tableau-api

A modern, framework-agnostic PHP client for the [Tableau Server / Tableau Cloud REST API](https://help.tableau.com/current/api/rest_api/en-us/REST/rest_api.htm).

- **Framework agnostic.** No dependency on a Laravel application — usable in any PHP 8.4+ project.
- **Built on Guzzle.** Uses `guzzlehttp/guzzle` directly for HTTP — the only hard dependency.
- **Optional Laravel integration.** Ships a service provider, facade, and publishable config file for Laravel apps (requires `illuminate/support` + `illuminate/contracts` when used).
- **Workflow helpers.** Common multi-call Tableau operations (publish-then-refresh, provision-a-user, clone-permissions, refresh-and-wait) are wrapped in single method calls.

## Requirements

- PHP 8.4+
- `guzzlehttp/guzzle` ^7.8

## Installation

```bash
composer require foundry-co/tableau-api
```

## Quick start (framework agnostic)

```php
use FoundryCo\TableauApi\TableauClient;

$tableau = TableauClient::make([
    'server_url' => 'https://tableau.example.com',
    'site_content_url' => 'marketing',   // '' for the Default site
    'token_name' => 'my-personal-access-token-name',
    'token_secret' => 'my-personal-access-token-secret',
]);

$tableau->signIn();

foreach ($tableau->projects()->list() as $project) {
    echo $project['name'], PHP_EOL;
}

$tableau->signOut();
```

Username/password sign-in is also supported (Tableau is deprecating this for most deployments, but it's still available where enabled):

```php
$tableau = TableauClient::make([
    'server_url' => 'https://tableau.example.com',
    'username' => 'alice',
    'password' => 'secret',
]);
```

You can also build the client from an explicit `TableauConfig` value object, or inject your own `GuzzleHttp\ClientInterface` (useful for testing with a mock handler, or to add your own middleware/logging):

```php
use FoundryCo\TableauApi\Config\TableauConfig;
use FoundryCo\TableauApi\TableauClient;
use GuzzleHttp\Client as GuzzleClient;

$config = new TableauConfig(
    serverUrl: 'https://tableau.example.com',
    apiVersion: '3.24',
    siteContentUrl: 'marketing',
    tokenName: 'name',
    tokenSecret: 'secret',
);

$tableau = new TableauClient($config, new GuzzleClient());
```

If you don't pass a Guzzle client, `TableauClient` builds one for you from the `TableauConfig` (base URL, timeout, SSL verification, user agent).

## Laravel integration (optional)

The package auto-discovers `FoundryCo\TableauApi\Laravel\TableauServiceProvider`. Publish the config file:

```bash
php artisan vendor:publish --tag=tableau-config
```

Set the relevant `TABLEAU_*` environment variables (see `config/tableau.php`):

```
TABLEAU_SERVER_URL=https://tableau.example.com
TABLEAU_SITE_CONTENT_URL=marketing
TABLEAU_TOKEN_NAME=my-token-name
TABLEAU_TOKEN_SECRET=my-token-secret
```

Then resolve the client via the container, dependency injection, or the `Tableau` facade:

```php
use FoundryCo\TableauApi\Laravel\Tableau;
use FoundryCo\TableauApi\TableauClient;

// Facade
Tableau::signIn();
$workbooks = Tableau::workbooks()->list();

// Container / constructor injection
class ReportSyncController
{
    public function __construct(private TableauClient $tableau) {}
}
```

The bound `TableauClient` is a singleton per application lifecycle, so `signIn()` only needs to run once (e.g. in a service boot, middleware, or lazily before first use).

## Resources

Each resource class is accessed from `TableauClient` and mirrors a section of the REST API reference:

| Method | Resource | Docs |
|---|---|---|
| `sites()` | `Resources\Sites` | [Sites](https://help.tableau.com/current/api/rest_api/en-us/REST/rest_api_ref_sites.htm) |
| `projects()` | `Resources\Projects` | [Projects](https://help.tableau.com/current/api/rest_api/en-us/REST/rest_api_ref_projects.htm) |
| `users()` | `Resources\Users` | [Users and Groups](https://help.tableau.com/current/api/rest_api/en-us/REST/rest_api_ref_users_and_groups.htm) |
| `groups()` | `Resources\Groups` | [Users and Groups](https://help.tableau.com/current/api/rest_api/en-us/REST/rest_api_ref_users_and_groups.htm) |
| `workbooks()` | `Resources\Workbooks` | [Workbooks and Views](https://help.tableau.com/current/api/rest_api/en-us/REST/rest_api_ref_workbooks_and_views.htm) |
| `datasources()` | `Resources\Datasources` | [Data Sources](https://help.tableau.com/current/api/rest_api/en-us/REST/rest_api_ref_data_sources.htm) |
| `views()` | `Resources\Views` | [Workbooks and Views](https://help.tableau.com/current/api/rest_api/en-us/REST/rest_api_ref_workbooks_and_views.htm) |
| `jobs()` | `Resources\Jobs` | [Jobs, Tasks, and Schedules](https://help.tableau.com/current/api/rest_api/en-us/REST/rest_api_ref_jobs_tasks_and_schedules.htm) |
| `schedules()` | `Resources\Schedules` | [Jobs, Tasks, and Schedules](https://help.tableau.com/current/api/rest_api/en-us/REST/rest_api_ref_jobs_tasks_and_schedules.htm) |
| `permissions()` | `Resources\Permissions` | [Permissions](https://help.tableau.com/current/api/rest_api/en-us/REST/rest_api_ref_permissions.htm) |
| `flows()` | `Resources\Flows` | [Flows](https://help.tableau.com/current/api/rest_api/en-us/REST/rest_api_ref_flows.htm) |
| `subscriptions()` | `Resources\Subscriptions` | [Subscriptions](https://help.tableau.com/current/api/rest_api/en-us/REST/rest_api_ref_subscriptions.htm) |
| `favorites()` | `Resources\Favorites` | [Favorites](https://help.tableau.com/current/api/rest_api/en-us/REST/rest_api_ref_favorites.htm) |

List endpoints return PHP `Generator`s that transparently walk every page:

```php
foreach ($tableau->workbooks()->list(filterExpression: 'name:eq:Sales Overview') as $workbook) {
    // one HTTP request per page of 100, fetched lazily as you iterate
}
```

Every resource method returns either the decoded array Tableau sent back, or a `FoundryCo\TableauApi\Http\Response` (a small read-only DTO with `json()`, `body()`, `status()`, `header()`, `successful()`/`failed()`) when you might want status codes/headers — check each method's return type.

## Workflow helpers

Several Tableau operations require multiple, ordered REST calls. The client wraps the common ones so you don't have to hand-roll them:

### Publish a workbook/datasource and wait for its extract refresh

```php
$result = $tableau->publishAndRefresh()->workbook(
    filename: 'sales.twbx',
    contents: file_get_contents('sales.twbx'),
    projectId: $projectId,
    overwrite: true,
);

// $result['workbook'] — the published workbook payload
// $result['job']      — the finished refresh job payload
```

### Refresh and wait for completion

```php
$job = $tableau->refreshAndAwait()->workbook($workbookId, pollSeconds: 5, timeoutSeconds: 900);
// or ->datasource($datasourceId) / ->flow($flowId) / ->await($existingJobId)
```

### Provision a user (create + add to groups + grant project permissions)

```php
$user = $tableau->provisionUser()->run(
    name: 'alice@example.com',
    siteRole: 'Explorer',
    groupIds: [$analystsGroupId],
    projectPermissions: [
        $marketingProjectId => ['Read', 'Filter', 'ViewComments'],
    ],
);
```

### Clone permissions from one content item to another

```php
$tableau->clonePermissions()->run(
    contentType: 'projects',
    sourceId: $templateProjectId,
    targetId: $newProjectId,
);
```

## Error handling

Failed API calls throw `FoundryCo\TableauApi\Exceptions\TableauApiException`, which exposes the Tableau error code/detail and the underlying HTTP response:

```php
use FoundryCo\TableauApi\Exceptions\TableauApiException;

try {
    $tableau->projects()->create('Marketing');
} catch (TableauApiException $e) {
    report($e->tableauErrorCode);  // e.g. "429006"
    report($e->tableauDetail);
    report($e->httpStatus);
}
```

Configuration/usage errors (e.g. missing credentials) throw `FoundryCo\TableauApi\Exceptions\TableauException`.

## Testing your own code against this client

Because the client is built directly on Guzzle, you can inject a client using Guzzle's `MockHandler` in tests:

```php
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response as PsrResponse;

$mock = new MockHandler([
    new PsrResponse(200, [], json_encode(['credentials' => [
        'token' => 'fake-token',
        'site' => ['id' => 'site-id', 'contentUrl' => ''],
        'user' => ['id' => 'user-id'],
    ]])),
    new PsrResponse(200, [], json_encode(['projects' => ['project' => []], 'pagination' => ['totalAvailable' => 0]])),
]);

$http = new GuzzleClient(['handler' => HandlerStack::create($mock)]);

$tableau = TableauClient::make(['server_url' => 'https://tableau.example.com'], $http);
$tableau->signIn();
```

## License

MIT
