<?php

declare(strict_types=1);

namespace FoundryCo\TableauApi\Resources;

use FoundryCo\TableauApi\Http\Response;

/**
 * @see https://help.tableau.com/current/api/rest_api/en-us/REST/rest_api_ref_sites.htm
 */
final class Sites extends Resource
{
    public function get(string $siteId): Response
    {
        return $this->connection->get("sites/{$siteId}");
    }

    public function getByContentUrl(string $contentUrl): Response
    {
        return $this->connection->get("sites/{$contentUrl}", ['key' => 'contentUrl']);
    }

    /** @return list<array> */
    public function all(): array
    {
        return $this->connection->get('sites')->json('sites.site') ?? [];
    }

    public function create(string $name, string $contentUrl, array $settings = []): Response
    {
        return $this->connection->post('sites', [
            'site' => [
                'name' => $name,
                'contentUrl' => $contentUrl,
                ...$settings,
            ],
        ]);
    }

    public function update(string $siteId, array $attributes): Response
    {
        return $this->connection->put("sites/{$siteId}", ['site' => $attributes]);
    }

    public function delete(string $siteId): Response
    {
        return $this->connection->delete("sites/{$siteId}");
    }
}
