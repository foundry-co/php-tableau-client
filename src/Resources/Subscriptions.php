<?php

declare(strict_types=1);

namespace FoundryCo\TableauApi\Resources;

use Generator;
use FoundryCo\TableauApi\Http\Response;

/**
 * @see https://help.tableau.com/current/api/rest_api/en-us/REST/rest_api_ref_subscriptions.htm
 */
final class Subscriptions extends Resource
{
    public function list(int $pageSize = 100): Generator
    {
        return $this->paginate('subscriptions', 'subscriptions', 'subscription', [], $pageSize);
    }

    public function get(string $subscriptionId): Response
    {
        return $this->httpGet("subscriptions/{$subscriptionId}");
    }

    public function create(string $subject, string $contentType, string $contentId, string $scheduleId, string $userId): Response
    {
        return $this->httpPost('subscriptions', [
            'subscription' => [
                'subject' => $subject,
                'content' => ['id' => $contentId, 'type' => $contentType],
                'schedule' => ['id' => $scheduleId],
                'user' => ['id' => $userId],
            ],
        ]);
    }

    public function update(string $subscriptionId, array $attributes): Response
    {
        return $this->httpPut("subscriptions/{$subscriptionId}", ['subscription' => $attributes]);
    }

    public function delete(string $subscriptionId): Response
    {
        return $this->httpDelete("subscriptions/{$subscriptionId}");
    }
}
