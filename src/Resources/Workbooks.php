<?php

declare(strict_types=1);

namespace FoundryCo\TableauApi\Resources;

use Generator;
use FoundryCo\TableauApi\Http\Response;

/**
 * @see https://help.tableau.com/current/api/rest_api/en-us/REST/rest_api_ref_workbooks_and_views.htm
 */
final class Workbooks extends Resource
{
    public function list(?string $filterExpression = null, int $pageSize = 100): Generator
    {
        $query = $filterExpression !== null ? ['filter' => $filterExpression] : [];

        return $this->paginate('workbooks', 'workbooks', 'workbook', $query, $pageSize);
    }

    public function findByName(string $name): ?array
    {
        foreach ($this->list("name:eq:{$name}") as $workbook) {
            return $workbook;
        }

        return null;
    }

    public function get(string $workbookId): Response
    {
        return $this->httpGet("workbooks/{$workbookId}");
    }

    public function update(string $workbookId, array $attributes): Response
    {
        return $this->httpPut("workbooks/{$workbookId}", ['workbook' => $attributes]);
    }

    public function delete(string $workbookId): Response
    {
        return $this->httpDelete("workbooks/{$workbookId}");
    }

    public function connections(string $workbookId): array
    {
        return $this->httpGet("workbooks/{$workbookId}/connections")->json('connections.connection') ?? [];
    }

    public function updateConnection(string $workbookId, string $connectionId, array $attributes): Response
    {
        return $this->httpPut("workbooks/{$workbookId}/connections/{$connectionId}", ['connection' => $attributes]);
    }

    public function views(string $workbookId, int $pageSize = 100): Generator
    {
        return $this->paginate("workbooks/{$workbookId}/views", 'views', 'view', [], $pageSize);
    }

    /**
     * Kick off an extract refresh for this workbook and return the queued Job payload.
     *
     * @see https://help.tableau.com/current/api/rest_api/en-us/REST/rest_api_ref_workbooks_and_views.htm#update_workbook_now
     */
    public function refreshNow(string $workbookId): array
    {
        return $this->httpPost("workbooks/{$workbookId}/refresh")->json('job') ?? [];
    }

    public function download(string $workbookId, bool $includeExtract = true): string
    {
        return $this->httpGet("workbooks/{$workbookId}/content", ['includeExtract' => $includeExtract ? 'true' : 'false'])->body();
    }

    public function previewImage(string $workbookId): string
    {
        return $this->httpGet("workbooks/{$workbookId}/previewImage")->body();
    }

    /**
     * Publish a workbook (.twb/.twbx) file. For files at or above ~64MB,
     * Tableau requires chunked uploads — see FileUploads::publishLarge()
     * or PublishWorkflow, which handles the threshold automatically.
     *
     * @see https://help.tableau.com/current/api/rest_api/en-us/REST/rest_api_ref_workbooks_and_views.htm#publish_workbook
     */
    public function publish(
        string $filename,
        string $contents,
        string $projectId,
        ?string $name = null,
        bool $overwrite = false,
        bool $showTabs = true,
        ?array $connectionCredentials = null,
    ): array {
        $workbookPayload = array_filter([
            'name' => $name ?? pathinfo($filename, PATHINFO_FILENAME),
            'showTabs' => $showTabs,
            'project' => ['id' => $projectId],
            'connectionCredentials' => $connectionCredentials,
        ], static fn ($value) => $value !== null);

        $response = $this->connection->sendMultipart(
            'post',
            "sites/{site}/workbooks",
            [
                ['name' => 'request_payload', 'contents' => json_encode(['workbook' => $workbookPayload], JSON_THROW_ON_ERROR), 'headers' => ['Content-Type' => 'application/json']],
                ['name' => 'tableau_workbook', 'contents' => $contents, 'filename' => $filename],
            ],
            ['overwrite' => $overwrite ? 'true' : 'false'],
        );

        return $response->json('workbook') ?? [];
    }
}
