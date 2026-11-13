<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Default demo users for Phase 1 testing.
        User::updateOrCreate(
            ['email' => 'imonitor2026@gmail.com'],
            [
                'name' => 'System Admin',
                'password' => Hash::make('charlscanillo2004'),
                'role' => 'admin',
            ]
        );

        User::updateOrCreate(
            ['email' => 'staff1@imonitor.local'],
            [
                'name' => 'Staff One',
                'password' => Hash::make('password123'),
                'role' => 'staff1',
            ]
        );

        User::updateOrCreate(
            ['email' => 'staff2@imonitor.local'],
            [
                'name' => 'Staff Two',
                'password' => Hash::make('password123'),
                'role' => 'staff2',
            ]
        );
    }
}
