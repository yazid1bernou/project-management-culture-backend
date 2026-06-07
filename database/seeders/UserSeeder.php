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
            ['name' => 'مكلف بالدراسات و التلخيص رقم 1', 'email' => 'ces1@m-culture.dz', 'role' => 'clerk'],
            ['name' => 'مكلف بالدراسات و التلخيص رقم 2', 'email' => 'ces2@m-culture.dz', 'role' => 'clerk'],
            ['name' => 'مكلف بالدراسات و التلخيص رقم 3', 'email' => 'ces3@m-culture.dz', 'role' => 'clerk'],
        ];

        foreach ($users as $data) {
            User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => Hash::make('123456ABC'),
                    'role' => $data['role'],
                ]
            );
        }
    }
}
