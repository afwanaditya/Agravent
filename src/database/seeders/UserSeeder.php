<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $role = fn (string $nama) => Role::where('nama_role', $nama)->value('id_role');

        // Semua akun demo memakai password: password
        $users = [
            ['role' => 'admin', 'nama_lengkap' => 'Admin Sistem', 'email' => 'admin@agravent.test', 'instansi' => 'Dinas Pariwisata Kota Yogyakarta'],
            ['role' => 'kepala_dinas', 'nama_lengkap' => 'Darmogon Syarif Budianto', 'email' => 'kadis@agravent.test', 'instansi' => 'Dinas Pariwisata Kota Yogyakarta'],
            ['role' => 'staf_dinas', 'nama_lengkap' => 'Staf Bidang Event', 'email' => 'staf@agravent.test', 'instansi' => 'Bidang Pemasaran Pariwisata'],
            ['role' => 'penyelenggara', 'nama_lengkap' => 'Penyelenggara Satu', 'email' => 'penyelenggara1@agravent.test', 'instansi' => 'Komunitas Seni Jogja'],
            ['role' => 'penyelenggara', 'nama_lengkap' => 'Penyelenggara Dua', 'email' => 'penyelenggara2@agravent.test', 'instansi' => 'Jogja Event Organizer'],
        ];

        foreach ($users as $u) {
            User::updateOrCreate(
                ['email' => $u['email']],
                [
                    'id_role' => $role($u['role']),
                    'nama_lengkap' => $u['nama_lengkap'],
                    'password_hash' => 'password',
                    'instansi' => $u['instansi'],
                    'status_aktif' => true,
                ]
            );
        }
    }
}
