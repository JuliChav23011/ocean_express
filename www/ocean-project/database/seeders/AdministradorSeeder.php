<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdministradorSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin123@admin.com'],
            [
                'name' => 'Administrador principal',
                'password' => Hash::make('12345678'),
                'rol' => 'administrador',
            ]
        );
    }
}
