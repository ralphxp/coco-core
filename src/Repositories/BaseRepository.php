<?php

namespace Codizium\CocoCore\Repositories;

use Codizium\CocoCore\Models\BaseModel;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Base Repository Implementation
 * 
 * Provides standard CRUD operations and common data access patterns
 * for all repository implementations to extend.
 */
abstract class BaseRepository implements BaseRepositoryInterface
{
    /**
     * Eloquent model instance
     */
    protected Model $model;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->model = $this->getModel();
    }

    /**
     * Get the model class that the repository handles
     * 
     * @return string
     */
    abstract public function getModelClass(): string;

    /**
     * Get model instance
     * 
     * @return Model
     */
    protected function getModel(): Model
    {
        $modelClass = $this->getModelClass();
        
        if (!class_exists($modelClass)) {
            throw new \RuntimeException("Model class [{$modelClass}] not found");
        }

        return new $modelClass();
    }

    /**
     * Get all records
     */
    public function all(array $columns = ['*'], array $relations = [], array $filters = [], array $orderBy = []): Collection
    {
        $query = $this->query()
            ->select($columns)
            ->with($relations);

        $query = $this->applyFilters($query, $filters);
        $query = $this->applyOrderBy($query, $orderBy);

        return $query->get();
    }

    /**
     * Get paginated records
     */
    public function paginate(int $perPage = 15, array $columns = ['*'], array $relations = [], array $filters = [], array $orderBy = []): LengthAwarePaginator
    {
        $query = $this->query()
            ->select($columns)
            ->with($relations);

        $query = $this->applyFilters($query, $filters);
        $query = $this->applyOrderBy($query, $orderBy);

        return $query->paginate($perPage, $columns);
    }

    /**
     * Find record by ID
     */
    public function find(string $id, array $columns = ['*'], array $relations = []): ?Model
    {
        return $this->query()
            ->select($columns)
            ->with($relations)
            ->find($id);
    }

    /**
     * Find record by field value
     */
    public function findBy(string $field, mixed $value, array $columns = ['*'], array $relations = []): ?Model
    {
        return $this->query()
            ->select($columns)
            ->with($relations)
            ->where($field, '=', $value)
            ->first();
    }

    /**
     * Find records by field value
     */
    public function findAllBy(string $field, mixed $value, array $columns = ['*'], array $relations = [], array $orderBy = []): Collection
    {
        $query = $this->query()
            ->select($columns)
            ->with($relations)
            ->where($field, '=', $value);

        $query = $this->applyOrderBy($query, $orderBy);

        return $query->get();
    }

    /**
     * Find records with where conditions
     */
    public function findWhere(array $where, array $columns = ['*'], array $relations = [], array $orderBy = [], ?int $limit = null): Collection
    {
        $query = $this->query()
            ->select($columns)
            ->with($relations);

        foreach ($where as $field => $value) {
            if (is_array($value)) {
                $query->whereIn($field, $value);
            } else {
                $query->where($field, '=', $value);
            }
        }

        $query = $this->applyOrderBy($query, $orderBy);

        if ($limit) {
            $query->limit($limit);
        }

        return $query->get();
    }

    /**
     * Search records
     */
    public function search(string $query, array $searchableFields = [], array $columns = ['*'], array $relations = [], array $filters = [], array $orderBy = [], ?int $limit = null): Collection
    {
        if (empty($searchableFields)) {
            $searchableFields = $this->getSearchableFields();
        }

        $builder = $this->query()
            ->select($columns)
            ->with($relations);

        if (!empty($searchableFields) && !empty($query)) {
            $builder->where(function ($q) use ($query, $searchableFields) {
                foreach ($searchableFields as $field) {
                    $q->orWhere($field, 'LIKE', "%{$query}%");
                }
            });
        }

        $builder = $this->applyFilters($builder, $filters);
        $builder = $this->applyOrderBy($builder, $orderBy);

        if ($limit) {
            $builder->limit($limit);
        }

        return $builder->get();
    }

    /**
     * Create new record
     */
    public function create(array $data, array $relations = []): Model
    {
        $model = $this->model->create($data);

        if (!empty($relations)) {
            $model->load($relations);
        }

        return $model;
    }

    /**
     * Update record
     */
    public function update(string $id, array $data, array $relations = []): Model
    {
        $model = $this->find($id);
        
        if (!$model) {
            throw new \RuntimeException("Record not found with ID: {$id}");
        }

        $model->update($data);

        if (!empty($relations)) {
            $model->load($relations);
        }

        return $model->fresh();
    }

    /**
     * Update or create record
     */
    public function updateOrCreate(array $attributes, array $values = [], array $relations = []): Model
    {
        $model = $this->query()->updateOrCreate($attributes, $values);

        if (!empty($relations)) {
            $model->load($relations);
        }

        return $model;
    }

    /**
     * Delete record
     */
    public function delete(string $id): bool
    {
        $model = $this->find($id);
        
        if (!$model) {
            throw new \RuntimeException("Record not found with ID: {$id}");
        }

        return $model->delete();
    }

    /**
     * Delete records by where conditions
     */
    public function deleteWhere(array $where): int
    {
        $query = $this->query();

        foreach ($where as $field => $value) {
            if (is_array($value)) {
                $query->whereIn($field, $value);
            } else {
                $query->where($field, '=', $value);
            }
        }

        return $query->delete();
    }

    /**
     * Bulk insert
     */
    public function createMany(array $data, array $relations = []): Collection
    {
        $models = $this->model->insert($data);

        if ($models) {
            $ids = collect($data)->pluck('id')->toArray();
            $models = $this->query()->whereIn('id', $ids)->get();

            if (!empty($relations)) {
                $models->load($relations);
            }
        }

        return $models ?? collect();
    }

    /**
     * Bulk update
     */
    public function updateWhere(array $where, array $data): int
    {
        $query = $this->query();

        foreach ($where as $field => $value) {
            if (is_array($value)) {
                $query->whereIn($field, $value);
            } else {
                $query->where($field, '=', $value);
            }
        }

        return $query->update($data);
    }

    /**
     * Check if record exists
     */
    public function exists(string $field, mixed $value): bool
    {
        return $this->query()->where($field, '=', $value)->exists();
    }

    /**
     * Count records
     */
    public function count(array $filters = []): int
    {
        $query = $this->query();
        $query = $this->applyFilters($query, $filters);

        return $query->count();
    }

    /**
     * Get first record
     */
    public function first(array $columns = ['*'], array $relations = [], array $filters = [], array $orderBy = []): ?Model
    {
        $query = $this->query()
            ->select($columns)
            ->with($relations);

        $query = $this->applyFilters($query, $filters);
        $query = $this->applyOrderBy($query, $orderBy);

        return $query->first();
    }

    /**
     * Get distinct values
     */
    public function distinct(string $field, array $filters = []): Collection
    {
        $query = $this->query()
            ->distinct($field)
            ->pluck($field);

        $query = $this->applyFilters($query, $filters);

        return $query->get();
    }

    /**
     * Get aggregated data
     */
    public function aggregate(string $aggregate, string $field, array $filters = []): float|int
    {
        $query = $this->query();
        $query = $this->applyFilters($query, $filters);

        return $query->{$aggregate}($field);
    }

    /**
     * Group by and aggregate
     */
    public function groupBy(array $groupBy, array $aggregates, array $filters = []): Collection
    {
        $query = $this->query()
            ->select(array_merge($groupBy, array_keys($aggregates)));

        foreach ($aggregates as $field => $aggregate) {
            $query->addSelect(DB::raw("{$aggregate}({$field}) as {$aggregate}_{$field}"));
        }

        $query->groupBy($groupBy);

        $query = $this->applyFilters($query, $filters);

        return $query->get();
    }

    /**
     * Get records between dates
     */
    public function betweenDates(string $field, string $fromDate, string $toDate, array $columns = ['*'], array $relations = [], array $orderBy = []): Collection
    {
        $query = $this->query()
            ->select($columns)
            ->with($relations)
            ->whereBetween($field, [$fromDate, $toDate]);

        $query = $this->applyOrderBy($query, $orderBy);

        return $query->get();
    }

    /**
     * Get records with pagination and filters
     */
    public function filterPaginate(array $filters = [], int $perPage = 15, array $columns = ['*'], array $relations = [], array $orderBy = [], int $page = 1): LengthAwarePaginator
    {
        $query = $this->query()
            ->select($columns)
            ->with($relations);

        $query = $this->applyFilters($query, $filters);
        $query = $this->applyOrderBy($query, $orderBy);

        return $query->paginate($perPage, $columns, page: $page);
    }

    /**
     * Restore soft deleted record
     */
    public function restore(string $id): bool
    {
        return $this->query()->onlyTrashed()->where('id', $id)->restore();
    }

    /**
     * Get only trashed records
     */
    public function onlyTrashed(array $columns = ['*'], array $relations = [], array $filters = []): Collection
    {
        $query = $this->query()
            ->select($columns)
            ->with($relations)
            ->onlyTrashed();

        $query = $this->applyFilters($query, $filters);

        return $query->get();
    }

    /**
     * Get with trashed records
     */
    public function withTrashed(array $columns = ['*'], array $relations = [], array $filters = []): Collection
    {
        $query = $this->query()
            ->select($columns)
            ->with($relations)
            ->withTrashed();

        $query = $this->applyFilters($query, $filters);

        return $query->get();
    }

    /**
     * Execute transaction
     */
    public function transaction(callable $callback, int $attempts = 1): mixed
    {
        return DB::transaction($callback, $attempts);
    }



    /**
     * Get query builder instance
     */
    public function query(): Builder
    {
        return $this->model->newQuery();
    }

    /**
     * Apply filters to query
     */
    public function applyFilters(Builder $query, array $filters = []): Builder
    {
        foreach ($filters as $filter) {
            if (is_array($filter) && isset($filter['field'], $filter['operator'], $filter['value'])) {
                $query->where($filter['field'], $filter['operator'], $filter['value']);
            } elseif (is_array($filter) && isset($filter['field'], $filter['value'])) {
                $query->where($filter['field'], '=', $filter['value']);
            }
        }

        return $query;
    }

    /**
     * Apply eager loading
     */
    public function withRelations(mixed $model, array $relations = []): mixed
    {
        if (empty($relations)) {
            return $model;
        }

        if ($model instanceof Builder) {
            return $model->with($relations);
        }

        if ($model instanceof Model) {
            return $model->load($relations);
        }

        return $model;
    }

    /**
     * Apply order by to query
     */
    protected function applyOrderBy(Builder $query, array $orderBy = []): Builder
    {
        foreach ($orderBy as $field => $direction) {
            if (is_string($field)) {
                $query->orderBy($field, $direction);
            } elseif (is_string($direction)) {
                $query->orderBy($direction);
            }
        }

        return $query;
    }

    /**
     * Get searchable fields for the model
     */
    protected function getSearchableFields(): array
    {
        $model = $this->model;
        
        if (method_exists($model, 'getSearchableFields')) {
            return $model->getSearchableFields();
        }

        // Fallback to basic text columns
        return collect($model->getFillable())
            ->filter(fn ($field) => in_array($this->getColumnType($field), ['string', 'text']))
            ->toArray();
    }

    /**
     * Get column type
     */
    protected function getColumnType(string $column): string
    {
        $schema = DB::getSchemaBuilder();
        $table = $this->model->getTable();
        
        $columnType = $schema->getColumnType($table, $column);
        
        if (Str::contains($columnType, 'int')) {
            return 'integer';
        } elseif (Str::contains($columnType, 'decimal') || Str::contains($columnType, 'float')) {
            return 'decimal';
        } elseif (Str::contains($columnType, 'bool')) {
            return 'boolean';
        } elseif (Str::contains($columnType, 'date') || Str::contains($columnType, 'time')) {
            return 'date';
        } else {
            return 'string';
        }
    }
}