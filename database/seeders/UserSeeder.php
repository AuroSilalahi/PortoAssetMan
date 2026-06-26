<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::create([
            'name' => 'Super Admin',
            'email' => 'ifs18051.aurosilalahi@gmail.com',
            'password' => 'Loader01==',
            'role' => User::ROLE_ADMIN,
            'status' => 'active',
        ]);
    }
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }
}
