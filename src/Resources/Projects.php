<?php

declare(strict_types=1);

namespace FoundryCo\TableauApi\Resources;

use Generator;
use FoundryCo\TableauApi\Http\Response;

/**
 * @see https://help.tableau.com/current/api/rest_api/en-us/REST/rest_api_ref_projects.htm
 */
final class Projects extends Resource
{
    public function list(array $filter = [], int $pageSize = 100): Generator
    {
        return $this->paginate('projects', 'projects', 'project', $this->filterQuery($filter), $pageSize);
    }

    public function find(string $projectId): ?array
    {
        foreach ($this->list(['id' => $projectId]) as $project) {
            return $project;
        }

        return null;
    }

    public function findByName(string $name): ?array
    {
        foreach ($this->list(['name' => $name]) as $project) {
            return $project;
        }

        return null;
    }

    public function create(string $name, ?string $description = null, ?string $parentProjectId = null, string $contentPermissions = 'ManagedByOwner'): Response
    {
        return $this->httpPost('projects', [
            'project' => array_filter([
                'name' => $name,
                'description' => $description,
                'parentProjectId' => $parentProjectId,
                'contentPermissions' => $contentPermissions,
            ], static fn ($value) => $value !== null),
        ]);
    }

    public function update(string $projectId, array $attributes): Response
    {
        return $this->httpPut("projects/{$projectId}", ['project' => $attributes]);
    }

    public function delete(string $projectId): Response
    {
        return $this->httpDelete("projects/{$projectId}");
    }

    private function filterQuery(array $filter): array
    {
        if ($filter === []) {
            return [];
        }

        $expressions = [];
        foreach ($filter as $field => $value) {
            $expressions[] = "{$field}:eq:{$value}";
        }

        return ['filter' => implode(',', $expressions)];
    }
}
