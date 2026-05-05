<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'demo@example.com'],
            ['name' => 'Demo User', 'password' => 'password'],
        );

        foreach (['Internal Tools', 'Mobile App', 'Website Revamp', 'Data Platform'] as $name) {
            Project::firstOrCreate(['name' => $name], ['is_active' => true]);
        }
    }
}
