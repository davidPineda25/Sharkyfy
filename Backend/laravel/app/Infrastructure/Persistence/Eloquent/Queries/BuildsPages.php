<?php

namespace App\Infrastructure\Persistence\Eloquent\Queries;

use App\Application\Shared\Page;
use Illuminate\Database\Eloquent\Builder;

trait BuildsPages
{
    private function page(Builder $query, int $page, int $perPage, callable $toArray): Page
    {
        $result = $query->paginate(perPage: $perPage, page: $page);

        return new Page(
            array_map($toArray, $result->items()), $result->total(), $result->currentPage(), $perPage,
        );
    }

    /** LIKE treats % and _ as wildcards; a customer typing them means the character. */
    private function contains(Builder $query, array $columns, string $text): Builder
    {
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($text)).'%';

        return $query->where(function (Builder $q) use ($columns, $pattern) {
            foreach ($columns as $column) {
                $q->orWhereRaw("LOWER({$q->getGrammar()->wrap($column)}) LIKE ? ESCAPE '!'", [$pattern]);
            }
        });
    }
}
