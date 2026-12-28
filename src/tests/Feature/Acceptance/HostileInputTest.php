<?php

namespace Tests\Feature\Acceptance;

use App\Models\Event;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\AuthTestCase;
use Tests\UploadsRealFiles;

/**
 * Masukan yang ditolak PostgreSQL (byte nol, UTF-8 rusak, angka di luar rentang)
 * harus ditangani aplikasi, bukan menjadi galat 500 (KNF-02).
 */
class HostileInputTest extends AuthTestCase
{
    use UploadsRealFiles;

    #[DataProvider('queries')]
    #[TestDox('Parameter URL yang rusak tidak menyebabkan galat server')]
    public function test_malformed_query_does_not_crash(string $role, string $url): void
    {
        $this->assertLessThan(500, $this->actingAs($this->createUser($role))->get($url)->status());
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function queries(): array
    {
        return [
            'KF-02 cari akun, byte nol' => ['admin', '/admin/akun?cari=a%00b'],
            'KF-02 cari akun, UTF-8 rusak' => ['admin', '/admin/akun?cari=%FF'],
            'KF-02 filter peran, UTF-8 rusak' => ['admin', '/admin/akun?peran=%FF'],
            'KF-02 filter peran, byte nol' => ['admin', '/admin/akun?peran=%00'],
            'KF-05 halaman event terlalu besar' => ['staf_dinas', '/kelola-event?page=9223372036854775807'],
            'KF-06 filter kalender terlalu besar' => ['staf_dinas', '/kalender?kategori=99999999999&lokasi=99999999999&bulan=99999-99'],
            'KF-15 pencarian publik, byte nol' => ['masyarakat', '/event?q=a%00b%FF&kategori=99999999999&page=9223372036854775807'],
            'KF-18 filter laporan' => ['staf_dinas', '/laporan-dampak?kategori=99999999999&event[]=99999999999&dari=%00'],
            'KF-20 filter log' => ['admin', '/admin/log-audit?pelaku=99999999999&aksi=%00&dari=%FF'],
        ];
    }

    /**
     * @param  array<string, string>  $input
     */
    #[DataProvider('inputs')]
    #[TestDox('Isian formulir yang rusak ditolak sebagai data tidak valid, bukan galat server')]
    public function test_malformed_input_is_a_validation_error(string $role, string $url, array $input): void
    {
        $response = $this->actingAs($this->createUser($role))->post($url, $input);

        $this->assertLessThan(500, $response->status());
        $response->assertSessionHasErrors(array_key_first($input));
    }

    /**
     * @return array<string, array{string, string, array<string, string>}>
     */
    public static function inputs(): array
    {
        $tooLarge = '99999999999';

        return [
            'KF-02 peran akun nol' => ['admin', '/admin/akun', ['id_role' => '0']],
            'KF-02 peran akun di luar rentang' => ['admin', '/admin/akun', ['id_role' => $tooLarge]],
            'KF-04 akun pemilik penyelenggara di luar rentang' => ['staf_dinas', '/staf-dinas/penyelenggara', ['id_user' => $tooLarge]],
            'KF-04 nama kategori, UTF-8 rusak' => ['staf_dinas', '/staf-dinas/kategori', ['nama_kategori' => "Seni\xFF"]],
            'KF-04 nama lokasi, UTF-8 rusak' => ['staf_dinas', '/staf-dinas/lokasi', ['nama_lokasi' => "Alun\xFF", 'alamat' => 'Jl. Uji', 'kecamatan' => 'Kraton']],
            'KF-05 kategori event di luar rentang' => ['staf_dinas', '/kelola-event', ['id_kategori' => $tooLarge]],
            'KF-05 lokasi event di luar rentang' => ['staf_dinas', '/kelola-event', ['id_lokasi' => $tooLarge]],
            'KF-05 penyelenggara event di luar rentang' => ['staf_dinas', '/kelola-event', ['id_penyelenggara' => $tooLarge]],
        ];
    }

    #[Group('KF-05')]
    #[TestDox('Teks berisi byte nol ditolak, bukan dipotong diam-diam')]
    public function test_kf05_null_byte_in_text_is_rejected(): void
    {
        $this->actingAs($this->createUser('staf_dinas'))->post('/kelola-event', ['nama_event' => "Festival\0Uji"])
            ->assertSessionHasErrors(['nama_event' => 'Nama event berisi karakter yang tidak valid.']);
    }

    #[Group('KF-08')]
    #[TestDox('Nama berkas dengan UTF-8 rusak tidak menyebabkan galat server')]
    public function test_kf08_malformed_file_name_does_not_crash(): void
    {
        $event = Event::factory()->create();
        $file = fn (): UploadedFile => $this->upload("surat\xFF.pdf");

        $this->actingAs($event->organizer->user)->post('/pengajuan-izin', ['id_event' => $event->id_event, 'dokumen' => [
            'proposal_kegiatan' => $file(), 'surat_pengantar' => $file(), 'denah_lokasi' => $file(),
        ]])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('permit_documents', 3);
    }

    #[Group('KF-01')]
    #[TestDox('Login dengan karakter rusak ditolak tanpa galat server')]
    public function test_kf01_malformed_login_is_rejected(): void
    {
        $this->post('/login', ['email' => "a\xFF@contoh.test", 'password' => "x\xFF"])->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest();
        $this->get('/login')->assertOk();
    }
}
