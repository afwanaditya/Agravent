<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EvaluationSeeder extends Seeder
{
    /**
     * Data rekaan untuk menguji dashboard perbandingan dampak (KF-18, KF-19).
     */
    public function run(): void
    {
        $kategori = DB::table('event_categories')->pluck('id_kategori', 'nama_kategori');
        $lokasi = DB::table('locations')->pluck('id_lokasi', 'nama_lokasi');
        $org = DB::table('organizers')->pluck('id_penyelenggara', 'nama_organisasi');
        $staf = User::where('email', 'staf@agravent.test')->value('id_user');
        $p1 = User::where('email', 'penyelenggara1@agravent.test')->value('id_user');
        $p2 = User::where('email', 'penyelenggara2@agravent.test')->value('id_user');

        $komunitas = ['id_penyelenggara' => $org['Komunitas Seni Jogja'], 'created_by' => $p1, 'penanggung_jawab' => 'Penyelenggara Satu'];
        $eo = ['id_penyelenggara' => $org['Jogja Event Organizer'], 'created_by' => $p2, 'penanggung_jawab' => 'Penyelenggara Dua'];

        $data = [
            [
                'event' => $eo + [
                    'nama_event' => 'Kirab Lampion Tugu 2026',
                    'deskripsi' => 'Kirab lampion dan pertunjukan tari di kawasan Tugu.',
                    'id_kategori' => $kategori['Budaya & Tradisi'], 'id_lokasi' => $lokasi['Kawasan Tugu Yogyakarta'],
                    'tanggal_mulai' => '2026-03-14', 'tanggal_selesai' => '2026-03-15', 'waktu_mulai' => '18:00', 'waktu_selesai' => '22:00',
                ],
                'evaluasi' => [
                    'pengunjung_domestik' => 118500, 'pengunjung_mancanegara' => 6200, 'total_pengunjung' => 124700,
                    'rata_lama_tinggal_hari' => 2.4, 'rata_pengeluaran_rupiah' => 1850000, 'persen_persepsi_positif' => 74.5,
                    'sumber_data' => 'Survei pengunjung dan estimasi petugas lapangan', 'periode_pengumpulan' => '14-15 Maret 2026',
                    'jumlah_responden' => 420, 'validated_at' => '2026-04-02 03:00:00',
                ],
            ],
            [
                'event' => $komunitas + [
                    'nama_event' => 'Biennale Rupa Muda 2026',
                    'deskripsi' => 'Pameran karya perupa muda dari berbagai kota.',
                    'id_kategori' => $kategori['Seni Kontemporer'], 'id_lokasi' => $lokasi['Jogja National Museum'],
                    'tanggal_mulai' => '2026-05-08', 'tanggal_selesai' => '2026-06-07', 'waktu_mulai' => '10:00', 'waktu_selesai' => '21:00',
                ],
                'evaluasi' => [
                    'pengunjung_domestik' => 32800, 'pengunjung_mancanegara' => 4150, 'total_pengunjung' => 36950,
                    'rata_lama_tinggal_hari' => 3.6, 'rata_pengeluaran_rupiah' => 4275000, 'persen_persepsi_positif' => 79.2,
                    'sumber_data' => 'Data tiket dan kuesioner pengunjung', 'periode_pengumpulan' => '8 Mei-7 Juni 2026',
                    'jumlah_responden' => 610, 'validated_at' => '2026-06-24 03:00:00',
                ],
            ],
            [
                'event' => $eo + [
                    'nama_event' => 'Gema Nada Pasar Kembang 2026',
                    'deskripsi' => 'Festival musik jalanan selama tiga malam.',
                    'id_kategori' => $kategori['Festival Musik'], 'id_lokasi' => $lokasi['Kawasan Pasar Kembang'],
                    'tanggal_mulai' => '2026-07-17', 'tanggal_selesai' => '2026-07-19', 'waktu_mulai' => '16:00', 'waktu_selesai' => '23:00',
                ],
                // Sebagian indikator sengaja null untuk menguji "Belum Tersedia"
                'evaluasi' => [
                    'pengunjung_domestik' => null, 'pengunjung_mancanegara' => null, 'total_pengunjung' => 18400,
                    'rata_lama_tinggal_hari' => null, 'rata_pengeluaran_rupiah' => null, 'persen_persepsi_positif' => 58,
                    'sumber_data' => 'Hitungan pintu masuk dan jajak pendapat singkat', 'periode_pengumpulan' => '17-19 Juli 2026',
                    'jumlah_responden' => null, 'validated_at' => '2026-08-05 03:00:00',
                ],
            ],
            [
                'event' => $komunitas + [
                    'nama_event' => 'Pekan Kampung Wisata Kreatif 2026',
                    'deskripsi' => 'Lokakarya, pasar kerajinan, dan pertunjukan dari kampung wisata.',
                    'id_kategori' => $kategori['Kampung Wisata'], 'id_lokasi' => $lokasi['Taman Budaya Yogyakarta'],
                    'tanggal_mulai' => '2026-09-21', 'tanggal_selesai' => '2026-09-27', 'waktu_mulai' => '09:00', 'waktu_selesai' => '21:00',
                ],
                'evaluasi' => [
                    'pengunjung_domestik' => 8900, 'pengunjung_mancanegara' => 350, 'total_pengunjung' => 9250,
                    'rata_lama_tinggal_hari' => 1.5, 'rata_pengeluaran_rupiah' => 725000, 'persen_persepsi_positif' => 66.8,
                    'sumber_data' => 'Survei pengunjung', 'periode_pengumpulan' => '21-27 September 2026',
                    'jumlah_responden' => 185, 'validated_at' => '2026-10-12 03:00:00',
                ],
            ],
        ];

        DB::transaction(function () use ($data, $staf): void {
            foreach ($data as ['event' => $event, 'evaluasi' => $evaluasi]) {
                DB::table('events')->updateOrInsert(['nama_event' => $event['nama_event']], $event + ['status_event' => 'terpublikasi']);
                $idEvent = DB::table('events')->where('nama_event', $event['nama_event'])->value('id_event');

                DB::table('event_evaluations')->updateOrInsert(['id_event' => $idEvent], $evaluasi + [
                    'submitted_by' => $event['created_by'], 'validator_id' => $staf, 'status_validasi' => 'tervalidasi', 'catatan_validasi' => null,
                ]);
            }
        });
    }
}
