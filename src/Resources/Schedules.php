<?php

declare(strict_types=1);

namespace FoundryCo\TableauApi\Resources;

use Generator;
use FoundryCo\TableauApi\Http\Response;

/**
 * Schedules are a server-level (not site-scoped) resource in the Tableau
 * REST API, so this class talks directly to the Connection rather than
 * the site-scoped Resource helpers.
 *
 * @see https://help.tableau.com/current/api/rest_api/en-us/REST/rest_api_ref_jobs_tasks_and_schedules.htm
 */
final class Schedules extends Resource
{
    public function list(int $pageSize = 100): Generator
    {
        $pageNumber = 1;
        $seen = 0;

        do {
            $response = $this->connection->get('schedules', ['pageSize' => $pageSize, 'pageNumber' => $pageNumber]);
            $payload = $response->json();
            $items = $payload['schedules']['schedule'] ?? [];
            $totalAvailable = (int) ($payload['pagination']['totalAvailable'] ?? count($items));

            foreach ($items as $item) {
                yield $item;
            }

            $seen += count($items);
            $pageNumber++;
        } while ($seen < $totalAvailable && count($items) > 0);
    }

    public function create(string $name, array $attributes = []): Response
    {
        return $this->connection->post('schedules', [
            'schedule' => ['name' => $name, ...$attributes],
        ]);
    }

    public function update(string $scheduleId, array $attributes): Response
    {
        return $this->connection->put("schedules/{$scheduleId}", ['schedule' => $attributes]);
    }

    public function delete(string $scheduleId): Response
    {
        return $this->connection->delete("schedules/{$scheduleId}");
    }

    /** @see https://help.tableau.com/current/api/rest_api/en-us/REST/rest_api_ref_jobs_tasks_and_schedules.htm#add_workbook_to_schedule */
    public function addWorkbook(string $scheduleId, string $workbookId): Response
    {
        return $this->addTarget($scheduleId, 'workbook', $workbookId);
    }

    /** @see https://help.tableau.com/current/api/rest_api/en-us/REST/rest_api_ref_jobs_tasks_and_schedules.htm#add_data_source_to_schedule */
    public function addDatasource(string $scheduleId, string $datasourceId): Response
    {
        return $this->addTarget($scheduleId, 'datasource', $datasourceId);
    }

    private function addTarget(string $scheduleId, string $type, string $targetId): Response
    {
        return $this->httpPut("schedules/{$scheduleId}/{$type}s", [
            $type => ['id' => $targetId],
        ]);
    }
}
