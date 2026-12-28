<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['nama_role' => 'admin', 'deskripsi' => 'Mengelola akun, hak akses, log audit, serta backup dan restore sistem.'],
            ['nama_role' => 'kepala_dinas', 'deskripsi' => 'Memantau kalender dan laporan dampak, serta memutuskan persetujuan atau penolakan izin.'],
            ['nama_role' => 'staf_dinas', 'deskripsi' => 'Mengelola data master dan event, memverifikasi izin, mempublikasikan promosi, dan memvalidasi evaluasi.'],
            ['nama_role' => 'penyelenggara', 'deskripsi' => 'Mengajukan event dan izin, memperbaiki dokumen, serta mengirim data evaluasi untuk event miliknya.'],
            ['nama_role' => 'masyarakat', 'deskripsi' => 'Mengakses portal publik tanpa login untuk melihat dan mencari event terpublikasi.'],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['nama_role' => $role['nama_role']], $role);
        }
    }
}
