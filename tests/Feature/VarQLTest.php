<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class VarQLTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_fetch_specific_fields()
    {
        $user = User::factory()->create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
        ]);

        $response = $this->getJson('/varql?model=user&fields=name&id=' . $user->id);

        $response->assertStatus(200);
        $response->assertJson([
            'name' => 'John Doe',
        ]);
        $response->assertJsonMissing(['email' => 'john@example.com']);
    }

    public function test_can_fetch_nested_relations()
    {
        $user = User::factory()->create(['name' => 'John Doe']);
        Post::create([
            'user_id' => $user->id,
            'title' => 'First Post',
            'content' => 'Hello World',
        ]);

        $response = $this->getJson('/varql?model=user&fields=name,posts.title&id=' . $user->id);

        $response->assertStatus(200);
        $response->assertJsonFragment([
            'name' => 'John Doe',
        ]);
        $response->assertJsonPath('posts.0.title', 'First Post');
        $response->assertJsonMissingPath('posts.0.content');
        $response->assertJsonMissingPath('posts.0.user_id'); // user_id should be hidden if not requested
        $response->assertJsonMissingPath('posts.0.id'); // id should be hidden if not requested
        $response->assertJsonMissingPath('id'); // user id should be hidden if not requested
    }

    public function test_can_fetch_belongs_to_relation()
    {
        $user = User::factory()->create(['name' => 'John Doe']);
        $post = Post::create([
            'user_id' => $user->id,
            'title' => 'First Post',
            'content' => 'Hello World',
        ]);

        $response = $this->getJson('/varql?model=post&fields=title,user.name&id=' . $post->id);

        $response->assertStatus(200);
        $response->assertJsonFragment([
            'title' => 'First Post',
        ]);
        $response->assertJsonPath('user.name', 'John Doe');
    }

    public function test_sensitive_fields_are_hidden()
    {
        $user = User::factory()->create(['password' => 'secret123']);

        $response = $this->getJson('/varql?model=user&fields=name,password&id=' . $user->id);

        $response->assertStatus(200);
        $response->assertJsonMissing(['password' => 'secret123']);
    }

    public function test_can_resolve_model_from_custom_namespace()
    {
        // Mocking the model resolution by pointing it to User for testing purposes
        config(['varql.namespaces' => [
            'App\\Models\\',
            'App\\NonExistent\\',
        ]]);

        $user = User::factory()->create(['name' => 'Custom User']);

        // model=user should resolve to App\Models\User
        $response = $this->getJson('/varql?model=user&fields=name&id=' . $user->id);

        $response->assertStatus(200);
        $response->assertJson(['name' => 'Custom User']);
    }

    public function test_can_paginate_results()
    {
        User::factory()->count(10)->create();

        $response = $this->getJson('/varql?model=user&fields=name&per_page=5');

        $response->assertStatus(200);
        $response->assertJsonCount(5, 'data');
        $this->assertEquals(10, $response->json('total'));
    }

    public function test_can_sort_results()
    {
        User::factory()->create(['name' => 'Zebra']);
        User::factory()->create(['name' => 'Apple']);

        $response = $this->getJson('/varql?model=user&fields=name&sort_by=name&sort_order=asc');

        $response->assertStatus(200);
        $this->assertEquals('Apple', $response->json('0.name'));
        $this->assertEquals('Zebra', $response->json('1.name'));
    }

    public function test_can_filter_with_operators()
    {
        User::factory()->create(['name' => 'John', 'email' => 'john@example.com']);
        User::factory()->create(['name' => 'Jane', 'email' => 'jane@example.com']);

        $response = $this->getJson('/varql?model=user&fields=name&filters[email][like]=jane%');

        $response->assertStatus(200);
        $response->assertJsonCount(1);
        $response->assertJsonFragment(['name' => 'Jane']);
    }

    public function test_schema_is_cached()
    {
        Cache::shouldReceive('has')
            ->once()
            ->with('varql_schema_users')
            ->andReturn(true);

        Cache::shouldReceive('get')
            ->once()
            ->with('varql_schema_users')
            ->andReturn(['id', 'name', 'email']);

        $response = $this->getJson('/varql?model=user&fields=name&id=1');
        $response->assertStatus(200);
    }

    public function test_can_limit_related_records()
    {
        $user = User::factory()->create(['name' => 'John Doe']);
        for ($i = 1; $i <= 5; $i++) {
            Post::create([
                'user_id' => $user->id,
                'title' => "Post $i",
                'content' => "Content $i",
            ]);
        }

        $response = $this->getJson('/varql?model=user&fields=name,posts.title&id=' . $user->id . '&limit[posts]=2');

        $response->assertStatus(200);
        $response->assertJsonCount(2, 'posts');
    }
}
