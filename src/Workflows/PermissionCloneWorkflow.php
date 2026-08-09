<?php

declare(strict_types=1);

namespace FoundryCo\TableauApi\Workflows;

use FoundryCo\TableauApi\TableauClient;

/**
 * Encapsulates copying every grantee's capabilities from one content item
 * to another — e.g. cloning a project's permission set onto a new project,
 * or replicating a workbook's ACL onto a re-published copy. Doing this by
 * hand means reading the source ACL, then issuing one grant call per
 * grantee/capability pair.
 */
final class PermissionCloneWorkflow
{
    public function __construct(private readonly TableauClient $client)
    {
    }

    /**
     * @param 'workbooks'|'datasources'|'projects'|'flows'|'views' $contentType
     */
    public function run(string $contentType, string $sourceId, string $targetId): array
    {
        $permissions = $this->client->permissions();
        $granteeCapabilities = $permissions->get($contentType, $sourceId)->json('permissions.granteeCapabilities') ?? [];

        $applied = [];

        foreach ($granteeCapabilities as $grant) {
            $granteeType = isset($grant['user']) ? 'user' : 'group';
            $granteeId = $grant[$granteeType]['id'];

            $byMode = [];
            foreach ($grant['capabilities']['capability'] as $capability) {
                $byMode[$capability['mode']][] = $capability['name'];
            }

            foreach ($byMode as $mode => $capabilityNames) {
                $permissions->grant($contentType, $targetId, $granteeType, $granteeId, $capabilityNames, $mode);
            }

            $applied[] = ['granteeType' => $granteeType, 'granteeId' => $granteeId, 'capabilities' => $byMode];
        }

        return $applied;
    }
}
