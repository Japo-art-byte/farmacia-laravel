<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::query()->firstOrCreate(
            ['email' => 'jap@gmail.com'],
            [
                'name' => 'Japo',
                'password' => Hash::make('12345678'),
            ],
        )->assignRole('Super Admin');
    }
}
