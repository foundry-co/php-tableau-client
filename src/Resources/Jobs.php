<?php

declare(strict_types=1);

namespace FoundryCo\TableauApi\Resources;

use FoundryCo\TableauApi\Http\Response;

/**
 * @see https://help.tableau.com/current/api/rest_api/en-us/REST/rest_api_ref_jobs_tasks_and_schedules.htm
 */
final class Jobs extends Resource
{
    public function get(string $jobId): Response
    {
        return $this->httpGet("jobs/{$jobId}");
    }

    public function cancel(string $jobId): Response
    {
        return $this->httpPut("jobs/{$jobId}");
    }

    public function status(string $jobId): array
    {
        return $this->get($jobId)->json('job') ?? [];
    }

    /**
     * True once the job has moved past status "InProgress"/"Created". A
     * finishedCode of 0 means success; 1 means error; 2 means cancelled.
     */
    public function isFinished(array $job): bool
    {
        return array_key_exists('finishCode', $job) || in_array($job['status'] ?? null, ['Success', 'Failed', 'Cancelled'], true);
    }

    public function succeeded(array $job): bool
    {
        return ($job['finishCode'] ?? null) === '0';
    }
}
