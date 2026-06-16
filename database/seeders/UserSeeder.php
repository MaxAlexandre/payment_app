<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['name' => 'Carlos Silva',    'email' => 'carlos@example.com',   'currency' => 'BRL', 'country' => 'BR', 'role' => 'employee'],
            ['name' => 'John Smith',      'email' => 'john@example.com',     'currency' => 'USD', 'country' => 'US', 'role' => 'employee'],
            ['name' => 'Yuki Tanaka',     'email' => 'yuki@example.com',     'currency' => 'JPY', 'country' => 'JP', 'role' => 'employee'],
            ['name' => 'Amara Okonkwo',   'email' => 'amara@example.com',    'currency' => 'NGN', 'country' => 'NG', 'role' => 'employee'],
            ['name' => 'Sophie Lefebvre', 'email' => 'sophie@example.com',   'currency' => 'GBP', 'country' => 'GB', 'role' => 'employee'],
            ['name' => 'Finance Admin',   'email' => 'finance@example.com',  'currency' => 'EUR', 'country' => 'DE', 'role' => 'finance'],
        ];

        foreach ($users as $data) {
            User::create(array_merge($data, ['password' => Hash::make('password')]));
        }
    }
}
