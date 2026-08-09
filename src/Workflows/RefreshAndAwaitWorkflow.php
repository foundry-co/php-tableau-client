<?php

declare(strict_types=1);

namespace FoundryCo\TableauApi\Workflows;

use FoundryCo\TableauApi\Exceptions\TableauException;
use FoundryCo\TableauApi\TableauClient;

/**
 * Encapsulates the "trigger an extract refresh, then poll the Jobs endpoint
 * until it finishes" workflow that would otherwise take several round trips
 * to hand-roll: kick off the refresh, read back the job id, and poll.
 */
final class RefreshAndAwaitWorkflow
{
    public function __construct(private readonly TableauClient $client)
    {
    }

    public function workbook(string $workbookId, int $pollSeconds = 3, int $timeoutSeconds = 600): array
    {
        $job = $this->client->workbooks()->refreshNow($workbookId);

        return $this->await($job['id'], $pollSeconds, $timeoutSeconds);
    }

    public function datasource(string $datasourceId, int $pollSeconds = 3, int $timeoutSeconds = 600): array
    {
        $job = $this->client->datasources()->refreshNow($datasourceId);

        return $this->await($job['id'], $pollSeconds, $timeoutSeconds);
    }

    public function flow(string $flowId, array $flowParams = [], int $pollSeconds = 3, int $timeoutSeconds = 600): array
    {
        $job = $this->client->flows()->runNow($flowId, $flowParams);

        return $this->await($job['id'], $pollSeconds, $timeoutSeconds);
    }

    /**
     * Poll an already-running job id until it finishes or the timeout elapses.
     */
    public function await(string $jobId, int $pollSeconds = 3, int $timeoutSeconds = 600): array
    {
        $jobs = $this->client->jobs();
        $deadline = microtime(true) + $timeoutSeconds;

        $job = $jobs->status($jobId);

        while (! $jobs->isFinished($job)) {
            if (microtime(true) >= $deadline) {
                throw new TableauException("Timed out after {$timeoutSeconds}s waiting for Tableau job [{$jobId}] to finish.");
            }

            usleep($pollSeconds * 1_000_000);
            $job = $jobs->status($jobId);
        }

        if (! $jobs->succeeded($job)) {
            throw new TableauException("Tableau job [{$jobId}] finished unsuccessfully: ".json_encode($job));
        }

        return $job;
    }
}
