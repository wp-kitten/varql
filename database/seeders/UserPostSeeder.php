<?php

namespace Database\Seeders;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserPostSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::factory(50)->create();

        // Each user will have 200 posts to reach 10,000 posts in total (50 * 200 = 10,000)
        Post::factory(10000)->recycle($users)->create();
    }
}
