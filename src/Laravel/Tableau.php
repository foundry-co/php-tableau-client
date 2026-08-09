<?php

declare(strict_types=1);

namespace FoundryCo\TableauApi\Laravel;

use FoundryCo\TableauApi\TableauClient;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \FoundryCo\TableauApi\Auth\AuthResult signIn()
 * @method static void signOut()
 * @method static bool isSignedIn()
 * @method static \FoundryCo\TableauApi\Auth\AuthResult switchSite(string $siteContentUrl)
 * @method static \FoundryCo\TableauApi\Resources\Sites sites()
 * @method static \FoundryCo\TableauApi\Resources\Projects projects()
 * @method static \FoundryCo\TableauApi\Resources\Users users()
 * @method static \FoundryCo\TableauApi\Resources\Groups groups()
 * @method static \FoundryCo\TableauApi\Resources\Workbooks workbooks()
 * @method static \FoundryCo\TableauApi\Resources\Datasources datasources()
 * @method static \FoundryCo\TableauApi\Resources\Views views()
 * @method static \FoundryCo\TableauApi\Resources\Jobs jobs()
 * @method static \FoundryCo\TableauApi\Resources\Schedules schedules()
 * @method static \FoundryCo\TableauApi\Resources\Permissions permissions()
 * @method static \FoundryCo\TableauApi\Resources\Flows flows()
 * @method static \FoundryCo\TableauApi\Resources\Subscriptions subscriptions()
 * @method static \FoundryCo\TableauApi\Resources\Favorites favorites()
 * @method static \FoundryCo\TableauApi\Workflows\PublishAndRefreshWorkflow publishAndRefresh()
 * @method static \FoundryCo\TableauApi\Workflows\RefreshAndAwaitWorkflow refreshAndAwait()
 * @method static \FoundryCo\TableauApi\Workflows\ProvisionUserWorkflow provisionUser()
 * @method static \FoundryCo\TableauApi\Workflows\PermissionCloneWorkflow clonePermissions()
 *
 * @see TableauClient
 */
final class Tableau extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return TableauClient::class;
    }
}
