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
        User::updateOrCreate(
            ['email' => 'admin@carrental.com'],
            [
                'name' => 'System Admin',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'employee@carrental.com'],
            [
                'name' => 'Operations Employee',
                'password' => Hash::make('password'),
                'role' => 'employee',
                'email_verified_at' => now(),
            ]
        );

        $this->call([
            VehicleCategorySeeder::class,
            VehicleSeeder::class,
        ]);
    }
}
