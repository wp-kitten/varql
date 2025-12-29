# VarQL - Simplified Data Fetching System for Laravel & PHP

VarQL is a simplified data fetching system for Laravel and standalone PHP projects using Eloquent.
Designed as a developer-friendly and lightweight alternative to GraphQL, it allows clients to request exactly the fields
they need, optimizing database performance while maintaining ease of use.

## Core Concept

VarQL is a middleware or library that dynamically generates database queries based on client-requested fields. It uses database schema information (from live introspection) to validate requests and optimize data retrieval.

### Technical Implementation Strategies

*   **Schema Discovery**: To know which tables and columns are available, the system uses **Live Introspection (Database Scan)**, querying information schemas at runtime. Results are cached to avoid redundant scans.
*   **Dynamic Query Building**: Instead of `SELECT *`, the server parses the `fields` parameter from the request and constructs a specific SQL query.
    *   **Example Input**: `model=getInfo`, `fields=first_name,last_name`
    *   **Generated SQL**: `SELECT first_name, last_name FROM users WHERE id = ?`
*   **Security**: Use parameterized queries or an ORM (like Eloquent) to prevent SQL injection.
*   **Handling Relationships**: One of GraphQL's strengths is fetching nested data. VarQL supports it via dot notation or JSON-like structures:
    *   **Request**: `fields=name, posts.title, posts.created_at`
    *   **Implementation**: The script detects the `posts` relationship and performs optimized eager loading.

## Key Features

1. **Dynamic Schema Discovery**: Automatically detects available table columns, eliminating the need for manual field definitions.
2. **Intelligent Query Optimization**:
    - Generates optimized SQL that selects only the client-requested fields.
    - Automatically includes essential keys (like `id` and foreign keys) for internal Eloquent relationship mapping, but automatically hides them from the final response unless they were explicitly requested.
3. **Advanced Relationship Handling**: Supports fetching nested data using dot notation (e.g., `fields=name,posts.title`).
4. **Built-in Security**: Automatically filters out sensitive columns such as `password`, `remember_token`, `password_hash`, and `secret` from any request.
5. **Flexible Filtering**: Supports basic filtering (by ID) and advanced filtering with operators (e.g., `filters[age][gt]=18`).
6. **Pagination & Sorting**: Built-in support for paginated results and custom ordering.
7. **Performance Caching**: Automatically caches database schema discovery to minimize query overhead.
8. **Global Safety Limits**: Configurable maximum result limits to protect your API from heavy loads.
9. **Standalone Support**: Can be used in any PHP project that uses `illuminate/database` (Eloquent).

## Quick Start (Laravel)

### 1. Installation

Copy `app/VarQL/VarQL.php` to your project and register the route.

### 2. Usage

```bash
GET /varql?model=user&fields=name,posts.title&id=1
```

## Standalone Usage (Outside Full Laravel)

VarQL is designed to be usable in any PHP project that uses [Eloquent](https://laravel.com/docs/eloquent) (via `illuminate/database`), even if you aren't using the full Laravel framework.

### 1. Installation

Ensure you have the necessary Illuminate components:

```bash
composer require illuminate/database illuminate/pagination illuminate/support illuminate/cache
```

### 2. Manual Instantiation

You can manually create a `VarQL` instance by passing its dependencies:

```php
use App\VarQL\VarQL;
use Illuminate\Database\Capsule\Manager as Capsule;

// Example configuration
$config = [
    'namespaces' => ['App\\Models\\'],
    'cache_ttl' => 3600,
];

// Optional: Provide a Cache Repository and DB Connection
// If null, it will attempt to use Laravel Facades if available.
$varQL = new VarQL($config, $cacheRepository, Capsule::connection());

// Execute a request
$params = [
    'model' => 'user',
    'fields' => 'name,email',
    'id' => 1
];

$result = $varQL->execute($params);
```

---

## Technical Implementation

### Core Components

* **`App\VarQL\VarQL`**: The core service responsible for processing requests. It handles model resolution, schema discovery, query building, filtering, sorting, pagination, and response cleaning.
* **`App\Http\Controllers\VarQLController`**: A lightweight controller that receives HTTP requests and delegates the execution to the `VarQL` service.
* **`config/VarQL.php`**: Configuration file for customizing model namespaces, sensitive fields, and database connections.
* **Routes**: Exposed via `/VarQL` endpoint supporting both `GET` and `POST` methods.

### Internal Architecture

1.  **Scanner Module**: `App\VarQL\VarQL::getSelectableFields` - Uses `Schema::getColumnListing` (or `ConnectionInterface::getSchemaBuilder()->getColumnListing()`) to read database structure. Alternatively, it can use `App\VarQL\SchemaParser` to parse `.sql` migration files for static schema discovery. Results are cached according to `cache_ttl` to avoid redundant scans.
2.  **Request Parser**: `App\VarQL\VarQL::execute` - Extracts `model`, `filters`, `fields`, `sort_by`, `sort_order`, and `per_page` from incoming requests.
3.  **Validation Engine**: `App\VarQL\VarQL::build` - Ensures requested fields are valid for the given model/table by checking against the discovered schema.
4.  **Query Executor**: `App\VarQL\VarQL::build` - Leverages Eloquent to build and execute sparse fieldset queries, applying limits and pagination. It handles relationship detection via dot notation to perform optimized eager loading.
5.  **Response Formatter**: `App\VarQL\VarQL::clean` - Recursively hides internal keys and unrequested fields, mapping results back to the client.

## Implementation Roadmap

1.  **MVP**: Implemented a core PHP/Laravel service that connects to a database, resolves Eloquent models, and filters columns based on URL parameters.
2.  **Schema Parser**: Built a parser for common migration formats (e.g., `.sql` files) to allow schema discovery without a live database connection.
3.  **Middleware Integration**: Formalized VarQL as a Laravel middleware to provide a "plug-and-play" experience and established a foundation for expansion to other ecosystems.
4.  **Security Layer**: Implemented a robust security layer with configurable "sensitive fields" to protect internal data from being exposed.

## Configuration

VarQL can be customized via the `config/VarQL.php` file:

```php
return [
    // Namespaces to search for models
    'namespaces' => [
        'App\\Models\\',
    ],

    // Fields to automatically exclude from all queries
    'sensitive_fields' => [
        'password',
        'remember_token',
        'password_hash',
        'secret',
    ],

    // Custom database connection (null uses the default)
    'connection' => null,

    // Time-to-live for schema cache in seconds (0 to disable)
    'cache_ttl' => 3600,

    // Maximum number of results to return per query
    'max_results' => 100,

    // Path to .sql files for static schema discovery (null to disable)
    'static_schema_path' => base_path('database/migrations'),
];
```

## How to Use

### Endpoint

`GET/POST /VarQL`

### Parameters

* **`model`**: The name of the Model (e.g., `user`, `post`).
* **`fields`**: Comma-separated list of fields to retrieve. Use dot notation for relationships (e.g., `name,posts.title`).
* **`id`**: (Optional) Filter by a specific primary key.
* **`filters`**: (Optional) Key-value pairs for advanced filtering. Supports operators via nested arrays:
    * `gt`, `gte`: Greater than (or equal).
    * `lt`, `lte`: Less than (or equal).
    * `like`: SQL LIKE operator.
    * `in`, `not_in`: Array of values.
* **`sort_by`**: (Optional) Field name to sort by.
* **`sort_order`**: (Optional) `asc` (default) or `desc`.
* **`per_page`**: (Optional) Number of results for pagination.
* **`limit`**: (Optional) Key-value pairs to limit the number of related records returned (e.g., `limit[posts]=5`).

### Examples

**Fetch specific fields for a user:**

```
GET /varql?model=user&fields=name,email&id=1
```

**Fetch user with nested relationship data:**

```
GET /varql?model=user&fields=name,posts.title&id=1
```

**Fetch list of users and their posts:**

```
GET /varql?model=user&fields=name,posts.title
```

Example response:

```json
[
    {
        "name": "Dixie Lehner",
        "posts": [
            {
                "title": "Quis sint inventore alias."
            },
            {
                "title": "Est omnis et non ut nobis."
            }
        ]
    }
]
```

**Advanced filtering with operators:**

```
GET /varql?model=user&fields=name&filters[email][like]=john%
```

**Sorting and Pagination:**

```
GET /varql?model=user&fields=name&sort_by=name&sort_order=desc&per_page=10
```

**Limiting Related Records:**

```
GET /varql?model=user&fields=name,posts.title&limit[posts]=5
```

## Comparison: GraphQL vs. VarQL

VarQL provides a subset of GraphQL-like functionality focused on the most common use case: dynamic field selection and relationship fetching from a relational database.

### Why VarQL is a strong competitor:

1. **Zero-Config Schema**: Unlike GraphQL, which requires manual Type and Resolver definitions, VarQL **automatically discovers** your database structure.
2. **Eloquent-Native**: Built specifically for Eloquent, supporting dot-notation (`fields=name,posts.title`) and automatic SQL optimization.
3. **Low Overhead**: A single core class that avoids the weight of a full GraphQL engine (like Lighthouse).
4. **No New Query Language**: Uses standard HTTP parameters, making it compatible with any client without learning GraphQL syntax.
5. **Performance**: Directly hooks into the query building phase to avoid N+1 performance pitfalls.

### Comparison Table

| Feature            | GraphQL                          | VarQL                                   |
|:-------------------|:---------------------------------|:----------------------------------------|
| **Setup Overhead** | High (Schemas, Resolvers, Types) | Low (Auto-discovery from DB)            |
| **Flexibility**    | Extreme (Multi-source, custom)   | High (Field-level control, nested data) |
| **Performance**    | Good (but can have N+1 issues)   | Excellent (Direct SQL optimization)     |
| **Learning Curve** | Steep                            | Very Shallow (Standard HTML Forms/JSON) |
| **Caching**        | Complex (Client-side)            | Simple (Server-side schema caching)     |
| **Development**    | Slower (Constant schema updates) | Faster (Instant access to new columns)  |

### When to choose VarQL over GraphQL?

- **Speed of Development**: You want to expose your Eloquent models to the frontend without writing schemas or resolvers.
- **Minimal Boilerplate**: You don't want the overhead of a full GraphQL server (like Lighthouse or GraphQL-PHP).
- **Relational Focus**: Your data is primarily in a SQL database and follows standard Eloquent relationship patterns.
- **REST-like Simplicity**: You prefer using standard HTTP parameters and JSON responses without a complex query language.

### When is GraphQL still better?

- **Multiple Data Sources**: You need to aggregate data from SQL, NoSQL, and external APIs into a single graph.
- **Strong Typing/Introspection**: You require a strictly typed schema with tooling like Apollo or Relay.
- **Complex Mutations**: You need a standardized way to handle complex, multistep writes.
- **Ecosystem**: You need existing tools like GraphiQL or specialized client-side cache management.

## Testing

A comprehensive test suite is available at `tests/Feature/VarQLTest.php` covering:

* Specific field selection.
* Nested relationship fetching.
* Security (hidden sensitive fields).

## License

MIT
