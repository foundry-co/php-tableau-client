<?php

declare(strict_types=1);

namespace FoundryCo\TableauApi\Resources;

use FoundryCo\TableauApi\Http\Response;

/**
 * @see https://help.tableau.com/current/api/rest_api/en-us/REST/rest_api_ref_favorites.htm
 */
final class Favorites extends Resource
{
    public function list(string $userId): array
    {
        return $this->httpGet("favorites/{$userId}")->json('favorites.favorite') ?? [];
    }

    public function add(string $userId, string $contentType, string $contentId, ?string $label = null): Response
    {
        return $this->httpPut("favorites/{$userId}", [
            'favorite' => [
                'label' => $label ?? $contentId,
                $contentType => ['id' => $contentId],
            ],
        ]);
    }

    public function remove(string $userId, string $contentType, string $contentId): Response
    {
        return $this->httpDelete("favorites/{$userId}/{$contentType}/{$contentId}");
    }
}
