<?php

declare(strict_types=1);

namespace FoundryCo\TableauApi\Resources;

use Generator;
use FoundryCo\TableauApi\Http\Response;

/**
 * @see https://help.tableau.com/current/api/rest_api/en-us/REST/rest_api_ref_data_sources.htm
 */
final class Datasources extends Resource
{
    public function list(?string $filterExpression = null, int $pageSize = 100): Generator
    {
        $query = $filterExpression !== null ? ['filter' => $filterExpression] : [];

        return $this->paginate('datasources', 'datasources', 'datasource', $query, $pageSize);
    }

    public function findByName(string $name): ?array
    {
        foreach ($this->list("name:eq:{$name}") as $datasource) {
            return $datasource;
        }

        return null;
    }

    public function get(string $datasourceId): Response
    {
        return $this->httpGet("datasources/{$datasourceId}");
    }

    public function update(string $datasourceId, array $attributes): Response
    {
        return $this->httpPut("datasources/{$datasourceId}", ['datasource' => $attributes]);
    }

    public function delete(string $datasourceId): Response
    {
        return $this->httpDelete("datasources/{$datasourceId}");
    }

    public function connections(string $datasourceId): array
    {
        return $this->httpGet("datasources/{$datasourceId}/connections")->json('connections.connection') ?? [];
    }

    public function updateConnection(string $datasourceId, string $connectionId, array $attributes): Response
    {
        return $this->httpPut("datasources/{$datasourceId}/connections/{$connectionId}", ['connection' => $attributes]);
    }

    /** @see https://help.tableau.com/current/api/rest_api/en-us/REST/rest_api_ref_data_sources.htm#update_data_source_now */
    public function refreshNow(string $datasourceId): array
    {
        return $this->httpPost("datasources/{$datasourceId}/refresh")->json('job') ?? [];
    }

    public function download(string $datasourceId, bool $includeExtract = true): string
    {
        return $this->httpGet("datasources/{$datasourceId}/content", ['includeExtract' => $includeExtract ? 'true' : 'false'])->body();
    }

    public function publish(
        string $filename,
        string $contents,
        string $projectId,
        ?string $name = null,
        bool $overwrite = false,
        bool $asExtract = false,
        ?array $connectionCredentials = null,
    ): array {
        $datasourcePayload = array_filter([
            'name' => $name ?? pathinfo($filename, PATHINFO_FILENAME),
            'project' => ['id' => $projectId],
            'connectionCredentials' => $connectionCredentials,
        ], static fn ($value) => $value !== null);

        $response = $this->connection->sendMultipart(
            'post',
            'sites/{site}/datasources',
            [
                ['name' => 'request_payload', 'contents' => json_encode(['datasource' => $datasourcePayload], JSON_THROW_ON_ERROR), 'headers' => ['Content-Type' => 'application/json']],
                ['name' => 'tableau_datasource', 'contents' => $contents, 'filename' => $filename],
            ],
            [
                'overwrite' => $overwrite ? 'true' : 'false',
                'asJob' => 'false',
                ...($asExtract ? ['asExtract' => 'true'] : []),
            ],
        );

        return $response->json('datasource') ?? [];
    }
}
