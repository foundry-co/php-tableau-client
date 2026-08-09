<?php

declare(strict_types=1);

namespace FoundryCo\TableauApi\Support;

use Generator;

/**
 * Lazily iterates every page of a paginated Tableau REST API list endpoint,
 * yielding each item across all pages without loading them all into memory.
 */
final class Pager
{
    /**
     * @param callable(int $pageNumber, int $pageSize): array{items: array, totalAvailable: int} $fetcher
     */
    public static function each(callable $fetcher, int $pageSize = 100): Generator
    {
        $pageNumber = 1;
        $seen = 0;

        do {
            $result = $fetcher($pageNumber, $pageSize);
            $items = $result['items'];
            $totalAvailable = $result['totalAvailable'];

            foreach ($items as $item) {
                yield $item;
            }

            $seen += count($items);
            $pageNumber++;
        } while ($seen < $totalAvailable && count($items) > 0);
    }

    /**
     * @param callable(int $pageNumber, int $pageSize): array{items: array, totalAvailable: int} $fetcher
     */
    public static function all(callable $fetcher, int $pageSize = 100): array
    {
        return iterator_to_array(self::each($fetcher, $pageSize), false);
    }
}
