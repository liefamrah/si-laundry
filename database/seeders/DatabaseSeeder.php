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
        // User::factory(10)->create();

        User::firstOrCreate(
            ['email' => 'owner@laundry.test'],
            ['name' => 'Pemilik Laundry', 'password' => Hash::make('password'), 'role' => 'owner'],
        );
        User::firstOrCreate(
            ['email' => 'admin@laundry.test'],
            ['name' => 'Admin Laundry', 'password' => Hash::make('password'), 'role' => 'admin'],
        );
        User::firstOrCreate(
            ['email' => 'customer@laundry.test'],
            ['name' => 'Pelanggan Contoh', 'password' => Hash::make('password'), 'role' => 'customer', 'phone' => '081234567890'],
        );
    }
}
