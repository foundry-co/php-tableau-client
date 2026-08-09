<?php

declare(strict_types=1);

namespace FoundryCo\TableauApi;

use FoundryCo\TableauApi\Auth\AuthManager;
use FoundryCo\TableauApi\Auth\AuthResult;
use FoundryCo\TableauApi\Config\TableauConfig;
use FoundryCo\TableauApi\Resources\Datasources;
use FoundryCo\TableauApi\Resources\Favorites;
use FoundryCo\TableauApi\Resources\Flows;
use FoundryCo\TableauApi\Resources\Groups;
use FoundryCo\TableauApi\Resources\Jobs;
use FoundryCo\TableauApi\Resources\Permissions;
use FoundryCo\TableauApi\Resources\Projects;
use FoundryCo\TableauApi\Resources\Schedules;
use FoundryCo\TableauApi\Resources\Sites;
use FoundryCo\TableauApi\Resources\Subscriptions;
use FoundryCo\TableauApi\Resources\Users;
use FoundryCo\TableauApi\Resources\Views;
use FoundryCo\TableauApi\Resources\Workbooks;
use FoundryCo\TableauApi\Workflows\PermissionCloneWorkflow;
use FoundryCo\TableauApi\Workflows\ProvisionUserWorkflow;
use FoundryCo\TableauApi\Workflows\PublishAndRefreshWorkflow;
use FoundryCo\TableauApi\Workflows\RefreshAndAwaitWorkflow;
use GuzzleHttp\ClientInterface;

/**
 * Entry point for the Tableau REST API client. Construct one instance per
 * server/site combination — it owns the HTTP connection, authentication
 * session, resource clients, and multi-call workflow helpers.
 *
 * Basic usage:
 *
 *     $tableau = TableauClient::make([
 *         'server_url' => 'https://tableau.example.com',
 *         'site_content_url' => 'marketing',
 *         'token_name' => 'my-token',
 *         'token_secret' => 'secret',
 *     ]);
 *
 *     $tableau->signIn();
 *     foreach ($tableau->projects()->list() as $project) { ... }
 */
final class TableauClient
{
    public readonly AuthManager $auth;

    public readonly Connection $connection;

    private array $resources = [];

    public function __construct(TableauConfig $config, ?ClientInterface $http = null)
    {
        $this->connection = new Connection($config, $http);
        $this->auth = new AuthManager($this->connection);
    }

    public static function make(array|TableauConfig $config, ?ClientInterface $http = null): self
    {
        $config = is_array($config) ? TableauConfig::fromArray($config) : $config;

        return new self($config, $http);
    }

    public function config(): TableauConfig
    {
        return $this->connection->config();
    }

    public function signIn(): AuthResult
    {
        return $this->auth->signIn();
    }

    public function signOut(): void
    {
        $this->auth->signOut();
    }

    public function switchSite(string $siteContentUrl): AuthResult
    {
        return $this->auth->switchSite($siteContentUrl);
    }

    public function isSignedIn(): bool
    {
        return $this->auth->isSignedIn();
    }

    public function sites(): Sites
    {
        return $this->resource(Sites::class);
    }

    public function projects(): Projects
    {
        return $this->resource(Projects::class);
    }

    public function users(): Users
    {
        return $this->resource(Users::class);
    }

    public function groups(): Groups
    {
        return $this->resource(Groups::class);
    }

    public function workbooks(): Workbooks
    {
        return $this->resource(Workbooks::class);
    }

    public function datasources(): Datasources
    {
        return $this->resource(Datasources::class);
    }

    public function views(): Views
    {
        return $this->resource(Views::class);
    }

    public function jobs(): Jobs
    {
        return $this->resource(Jobs::class);
    }

    public function schedules(): Schedules
    {
        return $this->resource(Schedules::class);
    }

    public function permissions(): Permissions
    {
        return $this->resource(Permissions::class);
    }

    public function flows(): Flows
    {
        return $this->resource(Flows::class);
    }

    public function subscriptions(): Subscriptions
    {
        return $this->resource(Subscriptions::class);
    }

    public function favorites(): Favorites
    {
        return $this->resource(Favorites::class);
    }

    /**
     * Publish a workbook or datasource and block until any triggered
     * background extract job finishes.
     */
    public function publishAndRefresh(): PublishAndRefreshWorkflow
    {
        return new PublishAndRefreshWorkflow($this);
    }

    /**
     * Trigger a workbook/datasource refresh and poll until the job completes.
     */
    public function refreshAndAwait(): RefreshAndAwaitWorkflow
    {
        return new RefreshAndAwaitWorkflow($this);
    }

    /**
     * Create a user, add them to groups, and grant project permissions in one call.
     */
    public function provisionUser(): ProvisionUserWorkflow
    {
        return new ProvisionUserWorkflow($this);
    }

    /**
     * Copy every grantee's capabilities from one piece of content to another.
     */
    public function clonePermissions(): PermissionCloneWorkflow
    {
        return new PermissionCloneWorkflow($this);
    }

    /**
     * @template T of \FoundryCo\TableauApi\Resources\Resource
     * @param class-string<T> $class
     * @return T
     */
    private function resource(string $class): object
    {
        return $this->resources[$class] ??= new $class($this->connection);
    }
}
