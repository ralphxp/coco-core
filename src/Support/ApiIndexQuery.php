<?php

namespace Codizium\Core\Support;

use Illuminate\Database\Eloquent\Builder;

class ApiIndexQuery
{
    public static function resolvePerPage(array $params, int $default = 15, int $max = 100): int
    {
        $perPage = (int) ($params['per_page'] ?? $default);
        if ($perPage < 1) {
            return $default;
        }

        return min($perPage, $max);
    }

    public static function applySearch(Builder $query, array $params, array $columns): Builder
    {
        $search = trim((string) ($params['search'] ?? ''));
        if ($search === '' || $columns === []) {
            return $query;
        }

        return $query->where(function (Builder $builder) use ($columns, $search): void {
            foreach ($columns as $column) {
                $builder->orWhere($column, 'like', '%' . $search . '%');
            }
        });
    }

    public static function applyFilters(Builder $query, array $params, array $filterMap): Builder
    {
        foreach ($filterMap as $param => $column) {
            $value = $params[$param] ?? null;
            if ($value === null || $value === '') {
                continue;
            }

            $query->where($column, $value);
        }

        return $query;
    }

    public static function applySorting(
        Builder $query,
        array $params,
        array $sortableColumns,
        string $defaultColumn = 'created_at',
        string $defaultDirection = 'desc'
    ): Builder {
        $direction = strtolower((string) ($params['sort_dir'] ?? $defaultDirection));
        $direction = $direction === 'asc' ? 'asc' : 'desc';

        $column = (string) ($params['sort_by'] ?? '');
        $sort = (string) ($params['sort'] ?? '');

        if ($sort !== '') {
            $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
            $column = ltrim($sort, '-');
        }

        if ($column === '' || !in_array($column, $sortableColumns, true)) {
            $column = $defaultColumn;
            $direction = $defaultDirection === 'asc' ? 'asc' : 'desc';
        }

        return $query->orderBy($column, $direction);
    }
}
