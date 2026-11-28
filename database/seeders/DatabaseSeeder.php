<?php

namespace Database\Seeders;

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
        $this->call([
            RolePermissionSeeder::class,
            SampleDataSeeder::class,
            MediaAssetSeeder::class,
            LearningSeeder::class,
            EventSeeder::class,
            DemoContentSeeder::class,
            MoreCoursesSeeder::class,
        ]);
    }
}
