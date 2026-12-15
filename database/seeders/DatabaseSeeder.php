<?php

namespace Database\Seeders;

use App\Enums\UserRole;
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
        $this->call(WellWiseSeeder::class);

        // A local owner account for development only. The real owner is invited on the live site.
        if (app()->isLocal()) {
            User::factory()->create([
                'name' => 'Test Owner',
                'email' => 'test@example.com',
                'role' => UserRole::Owner,
            ]);

            $this->call(SampleArticlesSeeder::class);
        }
    }
}
