<?php

namespace Tests\Feature\Acceptance;

use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Location;
use App\Models\Organizer;
use App\Models\PermitApplication;
use App\Models\PermitDocument;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\AuthTestCase;
use Tests\UploadsRealFiles;

/**
 * Alur pengguna utama di PRD bab 4, seluruhnya lewat halaman aplikasi.
 */
class MainFlowTest extends AuthTestCase
{
    use UploadsRealFiles;

    #[Group('Alur utama')]
    #[TestDox('Dari draf event sampai laporan dampak: izin, revisi, keputusan, promosi, portal, evaluasi')]
    public function test_event_goes_from_draft_to_impact_report(): void
    {
        $this->travelTo('2027-02-01 03:00:00');
        $owner = Organizer::factory()->create()->user;
        [$staff, $head] = [$this->createUser('staf_dinas'), $this->createUser('kepala_dinas')];

        $this->switchTo($owner)->post('/kelola-event', [
            'nama_event' => 'Festival Alur', 'deskripsi' => 'Deskripsi', 'penanggung_jawab' => 'Sari',
            'id_kategori' => EventCategory::factory()->create()->id_kategori, 'id_lokasi' => Location::factory()->create()->id_lokasi,
            'tanggal_mulai' => '2027-05-01', 'tanggal_selesai' => '2027-05-02', 'waktu_mulai' => '09:00', 'waktu_selesai' => '17:00',
        ])->assertSessionHasNoErrors();
        $event = Event::sole();
        $eventUrl = "/kelola-event/{$event->id_event}";
        $this->post('/pengajuan-izin', ['id_event' => $event->id_event, 'dokumen' => [
            'proposal_kegiatan' => $this->upload(), 'surat_pengantar' => $this->upload(), 'denah_lokasi' => $this->upload(),
        ]])->assertSessionHasNoErrors();
        $permit = PermitApplication::sole();
        $permitUrl = "/pengajuan-izin/{$permit->id_izin}";
        $results = fn (?string $rejected) => ['catatan_verifikasi' => 'Periksa.', 'dokumen' => $permit->load('documents')->currentDocuments()
            ->mapWithKeys(fn (PermitDocument $document): array => [$document->id_dokumen => [
                'status' => $document->jenis_dokumen === $rejected ? 'perlu_revisi' : 'valid', 'catatan' => 'Buram.',
            ]])->all()];

        $this->switchTo($staff)->put("{$permitUrl}/verifikasi", $results('denah_lokasi'))->assertSessionHasNoErrors();
        $this->switchTo($owner)->post("{$permitUrl}/perbaikan", ['dokumen' => ['denah_lokasi' => $this->upload()]])->assertSessionHasNoErrors();
        $this->switchTo($staff)->put("{$permitUrl}/verifikasi", $results(null))->assertSessionHasNoErrors();
        $this->switchTo($head)->put("{$permitUrl}/keputusan", ['keputusan' => 'disetujui'])->assertSessionHasNoErrors();

        $this->switchTo($staff)->patch("{$eventUrl}/status", ['status_event' => 'terpublikasi'])->assertSessionHasNoErrors();
        $this->put("{$eventUrl}/promosi", [
            'judul_promosi' => 'Ayo ke Festival Alur', 'deskripsi_publik' => 'Seru', 'info_pelaksanaan' => 'Gratis', 'status_publikasi' => 'tayang',
        ])->assertSessionHasNoErrors();
        $this->post('/logout');
        $this->get("/event/{$event->id_event}")->assertOk()->assertSee('Ayo ke Festival Alur');

        $this->travelTo('2027-05-10 03:00:00');
        $this->switchTo($owner)->put("{$eventUrl}/evaluasi", [
            'total_pengunjung' => '1234', 'sumber_data' => 'Tiket', 'periode_pengumpulan' => 'Mei 2027', 'aksi' => 'kirim',
        ])->assertSessionHasNoErrors();
        $this->switchTo($staff)->put("{$eventUrl}/evaluasi/validasi", ['status_validasi' => 'tervalidasi'])->assertSessionHasNoErrors();
        $this->switchTo($head)->get('/laporan-dampak')->assertOk()->assertSee(['Festival Alur', '1.234 orang', 'Belum Tersedia']);
    }
}
