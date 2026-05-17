<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'test@viagem.com'],
            [
                'name' => 'Utilizador Teste',
                'password' => Hash::make('password123'),
            ]
        );
    }
}
