<?php

namespace Tests\Feature;

use App\Models\User;
use App\VarQL\VarQL;
use App\Http\Middleware\VarQLMiddleware;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class VarQLExtendedTest extends TestCase
{
    use RefreshDatabase;

    public function test_static_schema_parser()
    {
        $config = [
            'static_schema_path' => base_path('tests/temp_migrations'),
        ];
        $varQL = new VarQL($config);

        // This should use the static parser
        $fields = $this->invokeMethod($varQL, 'getSelectableFields', ['users']);

        $this->assertContains('id', $fields);
        $this->assertContains('name', $fields);
        $this->assertContains('email', $fields);
        $this->assertNotContains('password', $fields); // Should be filtered by sensitive_fields
    }

    public function test_middleware_integration()
    {
        // Register a temporary route with the middleware
        Route::get('/test-varql', function () {
            return response()->json(['message' => 'Original Response']);
        })->middleware(VarQLMiddleware::class);

        $user = User::factory()->create(['name' => 'John Doe']);

        // Request with varql parameter should be intercepted
        $response = $this->getJson('/test-varql?varql=1&model=user&fields=name&id=' . $user->id);

        $response->assertStatus(200);
        $response->assertJson(['name' => 'John Doe']);
        $response->assertJsonMissing(['message' => 'Original Response']);

        // Request without varql parameter should NOT be intercepted
        $response = $this->getJson('/test-varql');
        $response->assertStatus(200);
        $response->assertJson(['message' => 'Original Response']);
    }

    /**
     * Helper to call protected methods.
     */
    protected function invokeMethod(&$object, $methodName, array $parameters = [])
    {
        $reflection = new \ReflectionClass(get_class($object));
        $method = $reflection->getMethod($methodName);
        $method->setAccessible(true);

        return $method->invokeArgs($object, $parameters);
    }
}
