<?php

declare(strict_types=1);

namespace FoundryCo\TableauApi\Resources;

use FoundryCo\TableauApi\Connection;
use Generator;
use FoundryCo\TableauApi\Http\Response;

/**
 * Base class for all site-scoped Tableau REST API resource clients.
 *
 * All URIs passed to helper methods may contain a `{site}` placeholder,
 * which Connection resolves against the currently authenticated site id.
 *
 * The http* method names (rather than get/post/put/delete) deliberately avoid
 * colliding with the resource-specific public methods (e.g. Users::get(),
 * Users::delete()) that subclasses expose.
 */
abstract class Resource
{
    public function __construct(protected readonly Connection $connection)
    {
    }

    protected function httpGet(string $uri, array $query = []): Response
    {
        return $this->connection->get("sites/{site}/{$uri}", $query);
    }

    protected function httpPost(string $uri, array $json = []): Response
    {
        return $this->connection->post("sites/{site}/{$uri}", $json);
    }

    protected function httpPut(string $uri, array $json = []): Response
    {
        return $this->connection->put("sites/{site}/{$uri}", $json);
    }

    protected function httpDelete(string $uri, array $json = []): Response
    {
        return $this->connection->delete("sites/{site}/{$uri}", $json);
    }

    /**
     * Iterate every item across all pages of a paginated list endpoint.
     *
     * @param non-empty-string $itemsKey e.g. "user", "project", "workbook" — the singular key
     *                                   nested inside the plural wrapper Tableau returns.
     */
    protected function paginate(string $uri, string $wrapperKey, string $itemsKey, array $query = [], int $pageSize = 100): Generator
    {
        $pageNumber = 1;
        $seen = 0;

        do {
            $response = $this->httpGet($uri, [...$query, 'pageSize' => $pageSize, 'pageNumber' => $pageNumber]);
            $payload = $response->json();

            $items = $payload[$wrapperKey][$itemsKey] ?? [];
            $items = is_array($items) && array_is_list($items) ? $items : ($items === [] ? [] : [$items]);

            $totalAvailable = (int) ($payload['pagination']['totalAvailable'] ?? count($items));

            foreach ($items as $item) {
                yield $item;
            }

            $seen += count($items);
            $pageNumber++;
        } while ($seen < $totalAvailable && count($items) > 0);
    }
}
