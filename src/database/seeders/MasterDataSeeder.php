<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $kategori = [
            ['nama_kategori' => 'Seni Kontemporer', 'deskripsi' => 'Pameran dan pertunjukan seni rupa kontemporer.'],
            ['nama_kategori' => 'Budaya & Tradisi', 'deskripsi' => 'Kegiatan budaya, adat, dan tradisi Yogyakarta.'],
            ['nama_kategori' => 'Festival Musik', 'deskripsi' => 'Konser dan festival musik.'],
            ['nama_kategori' => 'Kuliner', 'deskripsi' => 'Festival dan pasar kuliner.'],
            ['nama_kategori' => 'Kampung Wisata', 'deskripsi' => 'Kegiatan berbasis kampung wisata dan masyarakat.'],
        ];
        foreach ($kategori as $k) {
            DB::table('event_categories')->updateOrInsert(['nama_kategori' => $k['nama_kategori']], $k);
        }

        $lokasi = [
            ['nama_lokasi' => 'Jogja National Museum', 'alamat' => 'Jl. Prof. Ki Amri Yahya No.1, Pakuncen', 'kecamatan' => 'Wirobrajan', 'kapasitas' => 3000],
            ['nama_lokasi' => 'Taman Budaya Yogyakarta', 'alamat' => 'Jl. Sriwedani No.1', 'kecamatan' => 'Gondomanan', 'kapasitas' => 2000],
            ['nama_lokasi' => 'Kampung Ketandan', 'alamat' => 'Jl. Ketandan, kawasan Malioboro', 'kecamatan' => 'Gondomanan', 'kapasitas' => 5000],
            ['nama_lokasi' => 'Kawasan Tugu Yogyakarta', 'alamat' => 'Jl. Jend. Sudirman, kawasan Tugu Pal Putih', 'kecamatan' => 'Jetis', 'kapasitas' => 10000],
            ['nama_lokasi' => 'Kawasan Pasar Kembang', 'alamat' => 'Jl. Pasar Kembang, Sosromenduran', 'kecamatan' => 'Gedongtengen', 'kapasitas' => 1500],
        ];
        foreach ($lokasi as $l) {
            DB::table('locations')->updateOrInsert(['nama_lokasi' => $l['nama_lokasi']], $l);
        }

        $penyelenggara = [
            ['email' => 'penyelenggara1@agravent.test', 'nama_organisasi' => 'Komunitas Seni Jogja', 'jenis_penyelenggara' => 'Komunitas', 'nama_pic' => 'Penyelenggara Satu', 'kontak_pic' => '081200000001'],
            ['email' => 'penyelenggara2@agravent.test', 'nama_organisasi' => 'Jogja Event Organizer', 'jenis_penyelenggara' => 'EO Swasta', 'nama_pic' => 'Penyelenggara Dua', 'kontak_pic' => '081200000002'],
        ];
        foreach ($penyelenggara as $p) {
            $idUser = User::where('email', $p['email'])->value('id_user');
            unset($p['email']);
            DB::table('organizers')->updateOrInsert(
                ['nama_organisasi' => $p['nama_organisasi']],
                $p + ['id_user' => $idUser, 'status_verifikasi' => 'terverifikasi']
            );
        }
    }
}
