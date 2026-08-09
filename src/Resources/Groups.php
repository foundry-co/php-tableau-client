<?php

declare(strict_types=1);

namespace FoundryCo\TableauApi\Resources;

use Generator;
use FoundryCo\TableauApi\Http\Response;

/**
 * @see https://help.tableau.com/current/api/rest_api/en-us/REST/rest_api_ref_users_and_groups.htm
 */
final class Groups extends Resource
{
    public function list(int $pageSize = 100): Generator
    {
        return $this->paginate('groups', 'groups', 'group', [], $pageSize);
    }

    public function findByName(string $name): ?array
    {
        foreach ($this->list() as $group) {
            if ($group['name'] === $name) {
                return $group;
            }
        }

        return null;
    }

    public function create(string $name, ?string $minimumSiteRole = null): Response
    {
        return $this->httpPost('groups', [
            'group' => array_filter([
                'name' => $name,
                'import' => $minimumSiteRole !== null ? ['siteRole' => $minimumSiteRole] : null,
            ], static fn ($value) => $value !== null),
        ]);
    }

    public function update(string $groupId, array $attributes): Response
    {
        return $this->httpPut("groups/{$groupId}", ['group' => $attributes]);
    }

    public function delete(string $groupId): Response
    {
        return $this->httpDelete("groups/{$groupId}");
    }

    public function users(string $groupId, int $pageSize = 100): Generator
    {
        return $this->paginate("groups/{$groupId}/users", 'users', 'user', [], $pageSize);
    }

    public function addUser(string $groupId, string $userId): Response
    {
        return $this->httpPost("groups/{$groupId}/users", ['user' => ['id' => $userId]]);
    }

    public function removeUser(string $groupId, string $userId): Response
    {
        return $this->httpDelete("groups/{$groupId}/users/{$userId}");
    }
}
