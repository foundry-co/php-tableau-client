<?php

declare(strict_types=1);

namespace FoundryCo\TableauApi\Resources;

use Generator;
use FoundryCo\TableauApi\Http\Response;

/**
 * @see https://help.tableau.com/current/api/rest_api/en-us/REST/rest_api_ref_users_and_groups.htm
 */
final class Users extends Resource
{
    public function list(?string $filterExpression = null, int $pageSize = 100): Generator
    {
        $query = $filterExpression !== null ? ['filter' => $filterExpression] : [];

        return $this->paginate('users', 'users', 'user', $query, $pageSize);
    }

    public function findByName(string $name): ?array
    {
        foreach ($this->list("name:eq:{$name}") as $user) {
            return $user;
        }

        return null;
    }

    public function get(string $userId): Response
    {
        return $this->httpGet("users/{$userId}");
    }

    public function add(string $name, string $siteRole, ?string $authSetting = null): Response
    {
        return $this->httpPost('users', [
            'user' => array_filter([
                'name' => $name,
                'siteRole' => $siteRole,
                'authSetting' => $authSetting,
            ], static fn ($value) => $value !== null),
        ]);
    }

    public function update(string $userId, array $attributes): Response
    {
        return $this->httpPut("users/{$userId}", ['user' => $attributes]);
    }

    public function remove(string $userId): Response
    {
        return $this->httpDelete("users/{$userId}");
    }

    /** @see https://help.tableau.com/current/api/rest_api/en-us/REST/rest_api_ref_users_and_groups.htm#query_groups_for_a_user */
    public function groups(string $userId, int $pageSize = 100): Generator
    {
        return $this->paginate("users/{$userId}/groups", 'groups', 'group', [], $pageSize);
    }

    /** @see https://help.tableau.com/current/api/rest_api/en-us/REST/rest_api_ref_users_and_groups.htm#query_workbooks_for_a_user */
    public function workbooks(string $userId, int $pageSize = 100): Generator
    {
        return $this->paginate("users/{$userId}/workbooks", 'workbooks', 'workbook', [], $pageSize);
    }
}
