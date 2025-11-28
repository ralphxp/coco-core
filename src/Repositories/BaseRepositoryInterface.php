<?php

namespace Codizium\CocoCore\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Base Repository Interface
 * 
 * Defines the contract for repository pattern implementation providing
 * standard CRUD operations and common data access patterns.
 */
interface BaseRepositoryInterface
{
    /**
     * Get all records
     * 
     * @param array $columns Columns to select
     * @param array $relations Relations to eager load
     * @param array $filters Filter criteria
     * @param array $orderBy Order by configuration
     * @return Collection
     */
    public function all(array $columns = ['*'], array $relations = [], array $filters = [], array $orderBy = []): Collection;

    /**
     * Get paginated records
     * 
     * @param int $perPage Items per page
     * @param array $columns Columns to select
     * @param array $relations Relations to eager load
     * @param array $filters Filter criteria
     * @param array $orderBy Order by configuration
     * @return LengthAwarePaginator
     */
    public function paginate(int $perPage = 15, array $columns = ['*'], array $relations = [], array $filters = [], array $orderBy = []): LengthAwarePaginator;

    /**
     * Find record by ID
     * 
     * @param string $id Record ID
     * @param array $columns Columns to select
     * @param array $relations Relations to eager load
     * @return Model|null
     */
    public function find(string $id, array $columns = ['*'], array $relations = []): ?Model;

    /**
     * Find record by field value
     * 
     * @param string $field Field name
     * @param mixed $value Field value
     * @param array $columns Columns to select
     * @param array $relations Relations to eager load
     * @return Model|null
     */
    public function findBy(string $field, mixed $value, array $columns = ['*'], array $relations = []): ?Model;

    /**
     * Find records by field value
     * 
     * @param string $field Field name
     * @param mixed $value Field value
     * @param array $columns Columns to select
     * @param array $relations Relations to eager load
     * @param array $orderBy Order by configuration
     * @return Collection
     */
    public function findAllBy(string $field, mixed $value, array $columns = ['*'], array $relations = [], array $orderBy = []): Collection;

    /**
     * Find records with where conditions
     * 
     * @param array $where Where conditions
     * @param array $columns Columns to select
     * @param array $relations Relations to eager load
     * @param array $orderBy Order by configuration
     * @param int|null $limit Limit results
     * @return Collection
     */
    public function findWhere(array $where, array $columns = ['*'], array $relations = [], array $orderBy = [], ?int $limit = null): Collection;

    /**
     * Search records
     * 
     * @param string $query Search query
     * @param array $searchableFields Fields to search in
     * @param array $columns Columns to select
     * @param array $relations Relations to eager load
     * @param array $filters Additional filters
     * @param array $orderBy Order by configuration
     * @param int|null $limit Limit results
     * @return Collection
     */
    public function search(string $query, array $searchableFields = [], array $columns = ['*'], array $relations = [], array $filters = [], array $orderBy = [], ?int $limit = null): Collection;

    /**
     * Create new record
     * 
     * @param array $data Record data
     * @param array $relations Relations to load after creation
     * @return Model
     */
    public function create(array $data, array $relations = []): Model;

    /**
     * Update record
     * 
     * @param string $id Record ID
     * @param array $data Updated data
     * @param array $relations Relations to load after update
     * @return Model
     * @throws \Exception If record not found
     */
    public function update(string $id, array $data, array $relations = []): Model;

    /**
     * Update or create record
     * 
     * @param array $attributes Update attributes
     * @param array $values Values to update/create
     * @param array $relations Relations to load after operation
     * @return Model
     */
    public function updateOrCreate(array $attributes, array $values = [], array $relations = []): Model;

    /**
     * Delete record
     * 
     * @param string $id Record ID
     * @return bool
     * @throws \Exception If record not found
     */
    public function delete(string $id): bool;

    /**
     * Delete records by where conditions
     * 
     * @param array $where Where conditions
     * @return int Number of deleted records
     */
    public function deleteWhere(array $where): int;

    /**
     * Bulk insert
     * 
     * @param array $data Array of records to insert
     * @param array $relations Relations to load after insert
     * @return Collection
     */
    public function createMany(array $data, array $relations = []): Collection;

    /**
     * Bulk update
     * 
     * @param array $where Where conditions
     * @param array $data Updated data
     * @return int Number of updated records
     */
    public function updateWhere(array $where, array $data): int;

    /**
     * Check if record exists
     * 
     * @param string $field Field name
     * @param mixed $value Field value
     * @return bool
     */
    public function exists(string $field, mixed $value): bool;

    /**
     * Count records
     * 
     * @param array $filters Filter criteria
     * @return int
     */
    public function count(array $filters = []): int;

    /**
     * Get first record
     * 
     * @param array $columns Columns to select
     * @param array $relations Relations to eager load
     * @param array $filters Filter criteria
     * @param array $orderBy Order by configuration
     * @return Model|null
     */
    public function first(array $columns = ['*'], array $relations = [], array $filters = [], array $orderBy = []): ?Model;

    /**
     * Get distinct values
     * 
     * @param string $field Field name
     * @param array $filters Filter criteria
     * @return Collection
     */
    public function distinct(string $field, array $filters = []): Collection;

    /**
     * Get aggregated data
     * 
     * @param string $aggregate Aggregate function (sum, avg, max, min, count)
     * @param string $field Field to aggregate
     * @param array $filters Filter criteria
     * @return float|int
     */
    public function aggregate(string $aggregate, string $field, array $filters = []): float|int;

    /**
     * Group by and aggregate
     * 
     * @param array $groupBy Fields to group by
     * @param array $aggregates Aggregates to calculate
     * @param array $filters Filter criteria
     * @return Collection
     */
    public function groupBy(array $groupBy, array $aggregates, array $filters = []): Collection;

    /**
     * Get records between dates
     * 
     * @param string $field Date field
     * @param string $fromDate From date
     * @param string $toDate To date
     * @param array $columns Columns to select
     * @param array $relations Relations to eager load
     * @param array $orderBy Order by configuration
     * @return Collection
     */
    public function betweenDates(string $field, string $fromDate, string $toDate, array $columns = ['*'], array $relations = [], array $orderBy = []): Collection;

    /**
     * Get records with pagination and filters
     * 
     * @param array $filters Filter criteria
     * @param int $perPage Items per page
     * @param array $columns Columns to select
     * @param array $relations Relations to eager load
     * @param array $orderBy Order by configuration
     * @param int $page Page number
     * @return LengthAwarePaginator
     */
    public function filterPaginate(array $filters = [], int $perPage = 15, array $columns = ['*'], array $relations = [], array $orderBy = [], int $page = 1): LengthAwarePaginator;

    /**
     * Restore soft deleted record
     * 
     * @param string $id Record ID
     * @return bool
     */
    public function restore(string $id): bool;

    /**
     * Get only trashed records
     * 
     * @param array $columns Columns to select
     * @param array $relations Relations to eager load
     * @param array $filters Filter criteria
     * @return Collection
     */
    public function onlyTrashed(array $columns = ['*'], array $relations = [], array $filters = []): Collection;

    /**
     * Get with trashed records
     * 
     * @param array $columns Columns to select
     * @param array $relations Relations to eager load
     * @param array $filters Filter criteria
     * @return Collection
     */
    public function withTrashed(array $columns = ['*'], array $relations = [], array $filters = []): Collection;

    /**
     * Execute transaction
     * 
     * @param callable $callback Transaction callback
     * @param int $attempts Number of attempts
     * @return mixed
     * @throws \Exception
     */
    public function transaction(callable $callback, int $attempts = 1): mixed;

    /**
     * Get repository model class
     * 
     * @return string
     */
    public function getModelClass(): string;

    /**
     * Get query builder instance
     * 
     * @return Builder
     */
    public function query(): Builder;

    /**
     * Apply filters to query
     * 
     * @param Builder $query Query builder
     * @param array $filters Filter criteria
     * @return Builder
     */
    public function applyFilters(Builder $query, array $filters = []): Builder;

    /**
     * Apply eager loading
     * 
     * @param mixed $model Model or query
     * @param array $relations Relations to eager load
     * @return mixed
     */
    public function withRelations(mixed $model, array $relations = []): mixed;
}