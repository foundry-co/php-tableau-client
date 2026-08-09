<?php

declare(strict_types=1);

use FoundryCo\TableauApi\Support\Pager;

it('each() lazily yields items across pages until totalAvailable is reached', function () {
    $calls = [];

    $fetcher = function (int $pageNumber, int $pageSize) use (&$calls) {
        $calls[] = [$pageNumber, $pageSize];

        $pages = [
            1 => ['items' => ['a', 'b'], 'totalAvailable' => 3],
            2 => ['items' => ['c'], 'totalAvailable' => 3],
        ];

        return $pages[$pageNumber];
    };

    $items = iterator_to_array(Pager::each($fetcher, pageSize: 2), false);

    expect($items)->toBe(['a', 'b', 'c'])
        ->and($calls)->toBe([[1, 2], [2, 2]]);
});

it('all() eagerly collects every item into an array', function () {
    $fetcher = fn (int $pageNumber, int $pageSize) => match ($pageNumber) {
        1 => ['items' => ['x', 'y'], 'totalAvailable' => 2],
    };

    expect(Pager::all($fetcher, pageSize: 2))->toBe(['x', 'y']);
});

it('stops immediately when the first page is already empty', function () {
    $fetcher = fn (int $pageNumber, int $pageSize) => ['items' => [], 'totalAvailable' => 0];

    expect(Pager::all($fetcher))->toBe([]);
});
