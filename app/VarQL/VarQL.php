<?php

namespace App\VarQL;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOneOrMany;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class VarQL
{
    protected array $fieldMap = [];
    protected array $config = [];
    protected ?CacheRepository $cache = null;
    protected ?ConnectionInterface $dbConnection = null;
    protected ?SchemaParser $schemaParser = null;

    /**
     * Create a new VarQL instance.
     *
     * @param array $config
     * @param CacheRepository|null $cache
     * @param ConnectionInterface|null $dbConnection
     */
    public function __construct(array $config = [], ?CacheRepository $cache = null, ?ConnectionInterface $dbConnection = null)
    {
        $this->config = array_merge([
            'namespaces' => ['App\\Models\\'],
            'sensitive_fields' => ['password', 'remember_token', 'password_hash', 'secret', 'api_token'],
            'connection' => null,
            'cache_ttl' => 3600,
            'max_results' => 100,
            'static_schema_path' => null,
        ], $config);

        $this->cache = $cache;
        $this->dbConnection = $dbConnection;
        $this->schemaParser = new SchemaParser();
    }

    /**
     * Execute a full VarQL request.
     * @throws \Psr\SimpleCache\InvalidArgumentException
     */
    public function execute(array $params): mixed
    {
        $modelName = $params['model'] ?? null;
        $fieldsStr = $params['fields'] ?? '';
        $fields = array_filter(explode(',', $fieldsStr));

        if (!$modelName) {
            throw new InvalidArgumentException('Model is required');
        }

        $modelClass = $this->resolveModel($modelName);

        if (!$modelClass) {
            throw new RuntimeException("Model {$modelName} not found");
        }

        $varQLResult = $this->build($modelClass, $fields, $params['limit'] ?? []);
        $query = $varQLResult['builder'];
        $requestedFields = $varQLResult['requested_fields'];

        // Advanced Filtering with Operators
        if (!empty($params['filters'])) {
            $this->applyFilters($query, $params['filters']);
        }

        // Simple filtering (ID)
        if (!empty($params['id'])) {
            $result = $query->find($params['id']);
            return $this->clean($result, $requestedFields);
        }

        // Sorting
        $sortBy = $params['sort_by'] ?? null;
        $sortOrder = $params['sort_order'] ?? 'asc';
        if ($sortBy) {
            $query->orderBy($sortBy, $sortOrder);
        }

        // Pagination or Global Limit
        $perPage = $params['per_page'] ?? null;
        $maxResults = $this->config['max_results'] ?? 100;

        if ($perPage) {
            $results = $query->paginate(min((int)$perPage, $maxResults));
            return $this->clean($results, $requestedFields);
        }

        $results = $query->limit($maxResults)->get();
        return $this->clean($results, $requestedFields);
    }

    protected function resolveModel(string $modelName): ?string
    {
        $namespaces = $this->config['namespaces'] ?? ['App\\Models\\'];

        foreach ($namespaces as $namespace) {
            $class = rtrim($namespace, '\\') . '\\' . Str::studly($modelName);
            if (class_exists($class)) {
                return $class;
            }
        }

        return null;
    }

    protected function applyFilters(Builder $query, array $filters): void
    {
        foreach ($filters as $column => $value) {
            if (is_array($value)) {
                foreach ($value as $operator => $actualValue) {
                    switch ($operator) {
                        case 'gt':
                            $query->where($column, '>', $actualValue);
                            break;
                        case 'gte':
                            $query->where($column, '>=', $actualValue);
                            break;
                        case 'lt':
                            $query->where($column, '<', $actualValue);
                            break;
                        case 'lte':
                            $query->where($column, '<=', $actualValue);
                            break;
                        case 'like':
                            $query->where($column, 'like', $actualValue);
                            break;
                        case 'in':
                            $query->whereIn($column, (array)$actualValue);
                            break;
                        case 'not_in':
                            $query->whereNotIn($column, (array)$actualValue);
                            break;
                    }
                }
            }
            else {
                $query->where($column, $value);
            }
        }
    }

    /**
     * Build an optimized query based on requested fields.
     * @throws \Psr\SimpleCache\InvalidArgumentException
     */
    public function build(string|Model $model, array $fields, array $limits = []): array
    {
        $query = is_string($model) ? $model::query() : $model->newQuery();
        $tableName = $query->getModel()->getTable();

        $selectableFields = $this->getSelectableFields($tableName);
        $fieldsToSelect = [];
        $relationsToInclude = [];
        $requestedFieldsMap = [];

        foreach ($fields as $field) {
            if (str_contains($field, '.')) {
                // Relationship handling (e.g., posts.title)
                [$relation, $subField] = explode('.', $field, 2);
                $relationsToInclude[$relation][] = $subField;
                $requestedFieldsMap[$relation][] = $subField;
            }
            elseif (in_array($field, $selectableFields)) {
                $fieldsToSelect[] = $field;
                $requestedFieldsMap[] = $field;
            }
        }

        // Always include the ID if not present, for relationships
        if (!empty($relationsToInclude) && !in_array('id', $fieldsToSelect)) {
            $fieldsToSelect[] = 'id';
        }

        foreach ($relationsToInclude as $relation => $subFields) {
            if (method_exists($query->getModel(), $relation)) {
                $relationObj = $query->getModel()->$relation();

                $query->with([$relation => function ($q) use ($subFields, $relationObj, &$requestedFieldsMap, $relation, $limits) {
                    $relatedModel = $q->getModel();
                    $relatedTable = $relatedModel->getTable();
                    $relatedSelectable = $this->getSelectableFields($relatedTable);

                    $toSelect = array_intersect($subFields, $relatedSelectable);

                    if (!empty($toSelect)) {
                        // Always include ID
                        if (!in_array('id', $toSelect)) {
                            $toSelect[] = 'id';
                        }

                        // Critical: Include foreign keys for the relationship to work
                        if ($relationObj instanceof HasOneOrMany) {
                            $foreignKey = explode('.', $relationObj->getQualifiedForeignKeyName());
                            $foreignKey = end($foreignKey);
                            if (!in_array($foreignKey, $toSelect)) {
                                $toSelect[] = $foreignKey;
                            }
                        }
                        elseif ($relationObj instanceof BelongsTo) {
                            $ownerKey = $relationObj->getOwnerKeyName();
                            if (!in_array($ownerKey, $toSelect)) {
                                $toSelect[] = $ownerKey;
                            }
                        }

                        $q->select($toSelect);
                    }

                    // Apply limit if requested for this relation
                    if (isset($limits[$relation])) {
                        $q->limit((int)$limits[$relation]);
                    }
                }]);

                // If it's a BelongsTo, we MUST select the foreign key in the PARENT query
                if ($relationObj instanceof BelongsTo) {
                    $foreignKey = $relationObj->getForeignKeyName();
                    if (!in_array($foreignKey, $fieldsToSelect)) {
                        $fieldsToSelect[] = $foreignKey;
                    }
                }
            }
        }

        if (!empty($fieldsToSelect)) {
            $query->select($fieldsToSelect);
        }

        return [
            'builder' => $query,
            'requested_fields' => $requestedFieldsMap
        ];
    }

    /**
     * Apply "hidden" to unrequested fields recursively.
     */
    public function clean($results, array $requestedFields)
    {
        if ($results instanceof LengthAwarePaginator) {
            $results->getCollection()->each(fn($model) => $this->cleanModel($model, $requestedFields));
        }
        elseif ($results instanceof Collection) {
            $results->each(fn($model) => $this->cleanModel($model, $requestedFields));
        }
        elseif ($results instanceof Model) {
            $this->cleanModel($results, $requestedFields);
        }

        return $results;
    }

    protected function cleanModel(Model $model, array $requestedFields): void
    {
        $allRequested = [];
        $nestedRequested = [];

        foreach ($requestedFields as $key => $value) {
            if (is_numeric($key)) {
                $allRequested[] = $value;
            }
            else {
                $allRequested[] = $key;
                $nestedRequested[$key] = $value;
            }
        }

        // Hide any attribute that wasn't requested
        $attributes = array_keys($model->getAttributes());
        $toHide = array_diff($attributes, $allRequested);
        $model->makeHidden($toHide);

        // Recursively clean relations
        foreach ($nestedRequested as $relation => $subFields) {
            if ($model->relationLoaded($relation)) {
                $this->clean($model->getRelation($relation), $subFields);
            }
        }
    }

    /**
     * Get fields that can be safely selected from a table.
     * @throws \Psr\SimpleCache\InvalidArgumentException
     */
    protected function getSelectableFields(string $table): array
    {
        if (isset($this->fieldMap[$table])) {
            return $this->fieldMap[$table];
        }

        $cacheTtl = $this->config['cache_ttl'] ?? 3600;
        $cacheKey = "varql_schema_{$table}";

        if ($cacheTtl > 0 && $this->cache && $this->cache->has($cacheKey)) {
            return $this->fieldMap[$table] = $this->cache->get($cacheKey);
        }

        // Fallback to Laravel Cache facade if no repository injected
        if ($cacheTtl > 0 && !$this->cache && class_exists(Cache::class) && Cache::has($cacheKey)) {
            return $this->fieldMap[$table] = Cache::get($cacheKey);
        }

        // Try static schema discovery first if configured
        if (!empty($this->config['static_schema_path'])) {
            $staticSchema = $this->schemaParser->parseSqlFiles($this->config['static_schema_path']);
            if (isset($staticSchema[$table])) {
                $selectable = $staticSchema[$table];
                // Apply sensitive fields filter even for static schema
                $sensitiveFields = $this->config['sensitive_fields'] ?? ['password', 'remember_token', 'password_hash', 'secret'];
                $selectable = array_values(array_filter($selectable, function ($column) use ($sensitiveFields) {
                    return !in_array($column, $sensitiveFields);
                }));

                if ($cacheTtl > 0) {
                    $this->cacheSchema($cacheKey, $selectable, $cacheTtl);
                }
                return $this->fieldMap[$table] = $selectable;
            }
        }

        $connectionName = $this->config['connection'] ?? null;
        $schema = null;

        if ($this->dbConnection) {
            $schema = $this->dbConnection->getSchemaBuilder();
        }
        elseif (class_exists(Schema::class)) {
            $schema = Schema::connection($connectionName);
        }

        if (!$schema) {
            throw new RuntimeException("Schema builder not found. Please provide a DB connection or ensure Laravel Schema is available.");
        }

        $columns = $schema->getColumnListing($table);

        // Basic security: hide sensitive fields from config
        $sensitiveFields = $this->config['sensitive_fields'] ?? ['password', 'remember_token', 'password_hash', 'secret'];

        $selectable = array_values(array_filter($columns, function ($column) use ($sensitiveFields) {
            return !in_array($column, $sensitiveFields);
        }));

        if ($cacheTtl > 0) {
            $this->cacheSchema($cacheKey, $selectable, $cacheTtl);
        }

        return $this->fieldMap[$table] = $selectable;
    }

    protected function cacheSchema(string $cacheKey, array $selectable, int $cacheTtl): void
    {
        if ($this->cache) {
            $this->cache->put($cacheKey, $selectable, $cacheTtl);
        }
        elseif (class_exists(Cache::class)) {
            Cache::put($cacheKey, $selectable, $cacheTtl);
        }
    }
}
