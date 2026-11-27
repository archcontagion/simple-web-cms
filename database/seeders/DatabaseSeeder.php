<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        Page::factory()->published()->create([
            'title' => 'About',
            'slug' => 'about',
            'body' => '<p>This is the about page.</p>',
        ]);

        Page::factory()->draft()->create([
            'title' => 'Getting Started',
            'slug' => 'getting-started',
            'body' => '<p>Welcome to your first CMS page.</p>',
        ]);
    }
}
