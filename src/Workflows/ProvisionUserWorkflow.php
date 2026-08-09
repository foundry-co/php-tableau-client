<?php

declare(strict_types=1);

namespace FoundryCo\TableauApi\Workflows;

use FoundryCo\TableauApi\TableauClient;

/**
 * Encapsulates the "onboard a user" workflow: create/find the user, add
 * them to zero or more groups, and optionally grant project-level
 * permissions — normally 1 + N + N separate API calls done by hand.
 */
final class ProvisionUserWorkflow
{
    public function __construct(private readonly TableauClient $client)
    {
    }

    /**
     * @param list<string> $groupIds
     * @param array<string, list<string>> $projectPermissions Map of projectId => capability names to grant (Allow).
     */
    public function run(
        string $name,
        string $siteRole,
        array $groupIds = [],
        array $projectPermissions = [],
        ?string $authSetting = null,
    ): array {
        $users = $this->client->users();
        $groups = $this->client->groups();
        $permissions = $this->client->permissions();

        $existing = $users->findByName($name);
        $user = $existing ?? $users->add($name, $siteRole, $authSetting)->json('user');

        foreach ($groupIds as $groupId) {
            $groups->addUser($groupId, $user['id']);
        }

        foreach ($projectPermissions as $projectId => $capabilities) {
            $permissions->grant('projects', $projectId, 'user', $user['id'], $capabilities);
        }

        return $user;
    }
}
