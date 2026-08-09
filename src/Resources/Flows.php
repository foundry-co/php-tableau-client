<?php

declare(strict_types=1);

namespace FoundryCo\TableauApi\Resources;

use Generator;
use FoundryCo\TableauApi\Http\Response;

/**
 * @see https://help.tableau.com/current/api/rest_api/en-us/REST/rest_api_ref_flows.htm
 */
final class Flows extends Resource
{
    public function list(?string $filterExpression = null, int $pageSize = 100): Generator
    {
        $query = $filterExpression !== null ? ['filter' => $filterExpression] : [];

        return $this->paginate('flows', 'flows', 'flow', $query, $pageSize);
    }

    public function get(string $flowId): Response
    {
        return $this->httpGet("flows/{$flowId}");
    }

    public function delete(string $flowId): Response
    {
        return $this->httpDelete("flows/{$flowId}");
    }

    /** @see https://help.tableau.com/current/api/rest_api/en-us/REST/rest_api_ref_flows.htm#run_flow_now */
    public function runNow(string $flowId, array $flowParams = []): array
    {
        $payload = $flowParams !== []
            ? ['flowRunSpec' => ['flowParameterSpecs' => ['flowParameterSpec' => $flowParams]]]
            : [];

        return $this->httpPost("flows/{$flowId}/run", $payload)->json('job') ?? [];
    }

    public function publish(string $filename, string $contents, string $projectId, ?string $name = null, bool $overwrite = false): array
    {
        $flowPayload = [
            'name' => $name ?? pathinfo($filename, PATHINFO_FILENAME),
            'project' => ['id' => $projectId],
        ];

        $response = $this->connection->sendMultipart(
            'post',
            'sites/{site}/flows',
            [
                ['name' => 'request_payload', 'contents' => json_encode(['flow' => $flowPayload], JSON_THROW_ON_ERROR), 'headers' => ['Content-Type' => 'application/json']],
                ['name' => 'tableau_flow', 'contents' => $contents, 'filename' => $filename],
            ],
            ['overwrite' => $overwrite ? 'true' : 'false'],
        );

        return $response->json('flow') ?? [];
    }
}
