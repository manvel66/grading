<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Akun demo untuk login.
     *
     * Guru  : guru@example.com     / password
     * Guru  : gurutkj@example.com  / password (guru TKJ)
     * Siswa : siswa@example.com    / password
     */
    public function run(): void
    {
        $users = [
            [
                'name' => 'Rina Kartika, S.Pd.',
                'email' => 'guru@example.com',
                'role' => 'teacher',
            ],
            [
                'name' => 'Guru TKJ',
                'email' => 'gurutkj@example.com',
                'role' => 'teacher',
            ],
            [
                'name' => 'Adi Nugroho',
                'email' => 'siswa@example.com',
                'role' => 'student',
            ],
            [
                'name' => 'Siti Rahmawati',
                'email' => 'siti@example.com',
                'role' => 'student',
            ],
            [
                'name' => 'Budi Santoso',
                'email' => 'budi@example.com',
                'role' => 'student',
            ],
            [
                'name' => 'Dewi Lestari',
                'email' => 'dewi@example.com',
                'role' => 'student',
            ],
            [
                'name' => 'Eko Prasetyo',
                'email' => 'eko@example.com',
                'role' => 'student',
            ],
            [
                'name' => 'Fitri Handayani',
                'email' => 'fitri@example.com',
                'role' => 'student',
            ],
            [
                'name' => 'Gilang Ramadhan',
                'email' => 'gilang@example.com',
                'role' => 'student',
            ],
        ];

        foreach ($users as $user) {
            // role tidak termasuk $fillable, jadi pakai forceFill().
            // firstOrNew membuat seeder aman dijalankan berulang kali.
            $model = User::firstOrNew(['email' => $user['email']]);
            $model->forceFill([
                'name' => $user['name'],
                'role' => $user['role'],
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
            ])->save();
        }
    }
}
