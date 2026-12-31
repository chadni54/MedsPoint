<?php

namespace App\Shared\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/** The "meta" part of every response that holds one page of a list. */
class PageMeta
{
    /** @return array{page: int, per_page: int, total: int, last_page: int} */
    public static function of(LengthAwarePaginator $page): array
    {
        return [
            'page' => $page->currentPage(),
            'per_page' => $page->perPage(),
            'total' => $page->total(),
            'last_page' => $page->lastPage(),
        ];
    }
}
