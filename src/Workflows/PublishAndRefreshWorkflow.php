<?php

declare(strict_types=1);

namespace FoundryCo\TableauApi\Workflows;

use FoundryCo\TableauApi\TableauClient;

/**
 * Encapsulates "publish a workbook/datasource file, then wait for the
 * extract to finish refreshing" — a common deploy-time workflow that
 * otherwise requires publish -> find job id -> poll across three separate
 * resource classes.
 */
final class PublishAndRefreshWorkflow
{
    public function __construct(private readonly TableauClient $client)
    {
    }

    public function workbook(
        string $filename,
        string $contents,
        string $projectId,
        ?string $name = null,
        bool $overwrite = true,
        int $pollSeconds = 3,
        int $timeoutSeconds = 600,
    ): array {
        $workbook = $this->client->workbooks()->publish($filename, $contents, $projectId, $name, $overwrite);

        return [
            'workbook' => $workbook,
            'job' => $this->client->refreshAndAwait()->workbook($workbook['id'], $pollSeconds, $timeoutSeconds),
        ];
    }

    public function datasource(
        string $filename,
        string $contents,
        string $projectId,
        ?string $name = null,
        bool $overwrite = true,
        int $pollSeconds = 3,
        int $timeoutSeconds = 600,
    ): array {
        $datasource = $this->client->datasources()->publish($filename, $contents, $projectId, $name, $overwrite);

        return [
            'datasource' => $datasource,
            'job' => $this->client->refreshAndAwait()->datasource($datasource['id'], $pollSeconds, $timeoutSeconds),
        ];
    }
}
