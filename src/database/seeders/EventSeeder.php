<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EventSeeder extends Seeder
{
    public function run(): void
    {
        $kategori = fn (string $n) => DB::table('event_categories')->where('nama_kategori', $n)->value('id_kategori');
        $lokasi = fn (string $n) => DB::table('locations')->where('nama_lokasi', $n)->value('id_lokasi');
        $org = fn (string $n) => DB::table('organizers')->where('nama_organisasi', $n)->value('id_penyelenggara');
        $staf = User::where('email', 'staf@agravent.test')->value('id_user');
        $p1 = User::where('email', 'penyelenggara1@agravent.test')->value('id_user');
        $p2 = User::where('email', 'penyelenggara2@agravent.test')->value('id_user');

        $events = [
            [
                'nama_event' => 'Pameran Seni Rupa Kontemporer 2027',
                'deskripsi' => 'Pameran karya seniman muda dan seniman anak dengan tema ruang kota.',
                'id_kategori' => $kategori('Seni Kontemporer'), 'id_lokasi' => $lokasi('Jogja National Museum'),
                'id_penyelenggara' => $org('Komunitas Seni Jogja'), 'created_by' => $p1,
                'tanggal_mulai' => '2027-06-01', 'tanggal_selesai' => '2027-08-31', 'waktu_mulai' => '10:00', 'waktu_selesai' => '21:00',
                'penanggung_jawab' => 'Penyelenggara Satu', 'status_event' => 'terpublikasi',
            ],
            [
                'nama_event' => 'Karnaval Malam Budaya Jogja',
                'deskripsi' => 'Pawai budaya malam hari di kawasan Tugu dengan tema wayang.',
                'id_kategori' => $kategori('Budaya & Tradisi'), 'id_lokasi' => $lokasi('Kawasan Tugu Yogyakarta'),
                'id_penyelenggara' => $org('Jogja Event Organizer'), 'created_by' => $staf,
                'tanggal_mulai' => '2027-10-07', 'tanggal_selesai' => '2027-10-07', 'waktu_mulai' => '19:00', 'waktu_selesai' => '23:00',
                'penanggung_jawab' => 'Penyelenggara Dua', 'status_event' => 'terpublikasi',
            ],
            [
                'nama_event' => 'Pekan Budaya Peranakan',
                'deskripsi' => 'Pertunjukan budaya, kuliner, dan pameran sejarah peranakan Tionghoa.',
                'id_kategori' => $kategori('Budaya & Tradisi'), 'id_lokasi' => $lokasi('Kampung Ketandan'),
                'id_penyelenggara' => $org('Jogja Event Organizer'), 'created_by' => $p2,
                'tanggal_mulai' => '2027-02-15', 'tanggal_selesai' => '2027-02-21', 'waktu_mulai' => '16:00', 'waktu_selesai' => '22:00',
                'penanggung_jawab' => 'Penyelenggara Dua', 'status_event' => 'terpublikasi',
            ],
            [
                'nama_event' => 'Festival Musik Pasar Kembang',
                'deskripsi' => 'Festival musik lintas genre di kawasan Pasar Kembang.',
                'id_kategori' => $kategori('Festival Musik'), 'id_lokasi' => $lokasi('Kawasan Pasar Kembang'),
                'id_penyelenggara' => $org('Komunitas Seni Jogja'), 'created_by' => $p1,
                'tanggal_mulai' => '2027-05-14', 'tanggal_selesai' => '2027-05-16', 'waktu_mulai' => '15:00', 'waktu_selesai' => '23:00',
                'penanggung_jawab' => 'Penyelenggara Satu', 'status_event' => 'draft',
            ],
            // Dua event berikut sengaja bentrok (lokasi sama, tanggal beririsan) untuk menguji KF-06
            [
                'nama_event' => 'Pasar Kuliner Tempo Dulu',
                'deskripsi' => 'Pasar kuliner tradisional dan jajanan lawas.',
                'id_kategori' => $kategori('Kuliner'), 'id_lokasi' => $lokasi('Taman Budaya Yogyakarta'),
                'id_penyelenggara' => $org('Komunitas Seni Jogja'), 'created_by' => $p1,
                'tanggal_mulai' => '2027-07-10', 'tanggal_selesai' => '2027-07-14', 'waktu_mulai' => '17:00', 'waktu_selesai' => '22:00',
                'penanggung_jawab' => 'Penyelenggara Satu', 'status_event' => 'draft',
            ],
            [
                'nama_event' => 'Gelar Karya Kampung Wisata',
                'deskripsi' => 'Pameran produk dan pertunjukan dari kampung-kampung wisata Kota Yogyakarta.',
                'id_kategori' => $kategori('Kampung Wisata'), 'id_lokasi' => $lokasi('Taman Budaya Yogyakarta'),
                'id_penyelenggara' => $org('Jogja Event Organizer'), 'created_by' => $p2,
                'tanggal_mulai' => '2027-07-12', 'tanggal_selesai' => '2027-07-16', 'waktu_mulai' => '18:00', 'waktu_selesai' => '22:00',
                'penanggung_jawab' => 'Penyelenggara Dua', 'status_event' => 'draft',
            ],
            // Event yang sudah terlaksana untuk menguji evaluasi (KF-16, KF-17)
            [
                'nama_event' => 'Festival Kuliner Kampung 2026',
                'deskripsi' => 'Festival kuliner khas kampung-kampung di Kota Yogyakarta.',
                'id_kategori' => $kategori('Kuliner'), 'id_lokasi' => $lokasi('Kampung Ketandan'),
                'id_penyelenggara' => $org('Komunitas Seni Jogja'), 'created_by' => $p1,
                'tanggal_mulai' => '2026-11-01', 'tanggal_selesai' => '2026-11-03', 'waktu_mulai' => '16:00', 'waktu_selesai' => '22:00',
                'penanggung_jawab' => 'Penyelenggara Satu', 'status_event' => 'terpublikasi',
            ],
        ];

        foreach ($events as $e) {
            DB::table('events')->updateOrInsert(['nama_event' => $e['nama_event']], $e);
        }
    }
}
