<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Akun internal. Kata sandi dev: "password" (JANGAN dipakai di produksi).
     */
    public function run(): void
    {
        $staf = [
            [
                'name' => 'Budi Santoso',
                'email' => 'budi@kebunsayur.test',
                'role' => User::ROLE_ADMIN_CS,
                'phone' => '0812-1000-0001',
            ],
            [
                'name' => 'Dimas Prasetyo',
                'email' => 'dimas@kebunsayur.test',
                'role' => User::ROLE_ADMIN_CS,
                'phone' => '0812-1000-0002',
            ],
            [
                'name' => 'Bayu Antariksa',
                'email' => 'kasir@kebunsayur.test',
                'role' => User::ROLE_KASIR,
                'phone' => '0812-1000-0004',
            ],
            [
                'name' => 'Ibu Wati',
                'email' => 'pemilik@kebunsayur.test',
                'role' => User::ROLE_PEMILIK,
                'phone' => '0812-1000-0003',
            ],
        ];

        foreach ($staf as $data) {
            User::updateOrCreate(
                ['email' => $data['email']],
                $data + ['password' => 'password', 'is_active' => true],
            );
        }
    }
}
