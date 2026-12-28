<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use App\Models\UserGuide;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\AuthTestCase;

#[Group('KF-22')]
class UserGuideTest extends AuthTestCase
{
    private const PDF = "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF";

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('supabase_private');
        Storage::fake('supabase_public');
        $this->admin = $this->createUser('admin');
    }

    public function test_admin_manages_guides_and_every_change_is_logged(): void
    {
        $this->switchTo($this->admin)->post(route('admin.panduan.store'), $this->input(['sasaran' => (string) $this->roleId('staf_dinas')]))
            ->assertRedirect(route('admin.panduan.index'));
        $guide = UserGuide::sole();
        $this->assertSame([$this->roleId('staf_dinas'), $this->admin->id_user], [$guide->id_role, $guide->updated_by]);
        Storage::disk('supabase_private')->assertExists($guide->konten_file);
        $this->assertSame([], Storage::disk('supabase_public')->allFiles());

        $otherAdmin = $this->createUser('admin');
        $this->switchTo($otherAdmin)->put(route('admin.panduan.update', $guide), $this->input(['sasaran' => (string) $guide->id_role, 'berkas' => null]))
            ->assertSessionHas('status', 'Tidak ada data yang diubah.');
        $this->assertSame($this->admin->id_user, $guide->refresh()->updated_by);

        $oldPath = $guide->konten_file;
        $this->put(route('admin.panduan.update', $guide), $this->input(['versi' => '2.0']))->assertSessionHasNoErrors();
        $guide->refresh();
        $this->assertSame([null, '2.0', $otherAdmin->id_user], [$guide->id_role, $guide->versi, $guide->updated_by]);
        Storage::disk('supabase_private')->assertMissing($oldPath);
        Storage::disk('supabase_private')->assertExists($guide->konten_file);

        $this->get(route('admin.panduan.index'))->assertOk()->assertSee('Publik');
        $this->get(route('admin.panduan.edit', $guide))->assertOk();
        $this->delete(route('admin.panduan.destroy', $guide))->assertRedirect(route('admin.panduan.index'));
        $this->assertSame([], Storage::disk('supabase_private')->allFiles());

        $logs = AuditLog::orderBy('id_log')->get();
        $this->assertSame(['tambah_panduan', 'edit_panduan', 'hapus_panduan'], $logs->pluck('aksi')->all());
        $this->assertSame([null, '1.0', '2.0'], $logs->pluck('data_sebelum.versi')->all());
        $this->assertSame(['1.0', '2.0', null], $logs->pluck('data_sesudah.versi')->all());
        $this->get(route('admin.log.show', $logs[1]))->assertOk()->assertSee('Staf Dinas (ID')->assertSee('Publik');
    }

    public function test_only_admin_can_manage_guides(): void
    {
        $guide = $this->guide(null);

        foreach (['staf_dinas', 'kepala_dinas', 'penyelenggara', 'masyarakat'] as $role) {
            $this->switchTo($this->createUser($role))->get(route('admin.panduan.index'))->assertForbidden();
            $this->post(route('admin.panduan.store'), $this->input())->assertForbidden();
            $this->put(route('admin.panduan.update', $guide), $this->input())->assertForbidden();
            $this->delete(route('admin.panduan.destroy', $guide))->assertForbidden();
        }

        $this->assertSame(1, UserGuide::count());
    }

    /**
     * @param  array{string, string, int}|null  $file
     * @param  array<string, string>  $values
     */
    #[DataProvider('invalidInputs')]
    public function test_invalid_input_is_rejected(string $field, string $message, array $values, ?array $file = null): void
    {
        if ($file !== null) {
            [$name, $content, $size] = $file;
            $values['berkas'] = $this->upload($name, str_pad($content, $size));
        }

        $this->switchTo($this->admin)->post(route('admin.panduan.store'), $this->input($values))->assertSessionHasErrors([$field => $message]);
        $this->assertSame(0, UserGuide::count());
        $this->assertSame([], Storage::disk('supabase_private')->allFiles());
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function invalidInputs(): array
    {
        return [
            'tanpa berkas' => ['berkas', 'Berkas PDF wajib diunggah.', ['berkas' => null]],
            'isi bukan pdf' => ['berkas', 'Berkas panduan harus berupa berkas PDF.', [], ['palsu.pdf', '<html><script>alert(1)</script></html>', 0]],
            'ekstensi salah' => ['berkas', 'Berkas panduan harus berekstensi .pdf.', [], ['panduan.html', self::PDF, 0]],
            'lebih dari 10 MB' => ['berkas', 'Ukuran berkas panduan maksimal 10 MB.', [], ['besar.pdf', self::PDF, 10 * 1024 * 1024 + 1]],
            'sasaran kosong' => ['sasaran', 'Peran sasaran wajib diisi.', ['sasaran' => '']],
            'sasaran asing' => ['sasaran', 'Peran sasaran yang dipilih tidak valid.', ['sasaran' => '999']],
            'judul kosong' => ['judul_panduan', 'Judul panduan wajib diisi.', ['judul_panduan' => '']],
        ];
    }

    public function test_only_admin_can_open_guides_of_other_roles(): void
    {
        $guides = ['publik' => $this->guide(null)];

        foreach (Role::pluck('nama_role') as $role) {
            $guides[$role] = $this->guide($role);
        }

        foreach (Role::pluck('nama_role') as $role) {
            $this->switchTo($this->createUser($role));
            $listed = $this->get(route('panduan.index'))->assertOk()->viewData('guides');
            $this->assertEqualsCanonicalizing([$guides['publik']->id_panduan, $guides[$role]->id_panduan], $listed->modelKeys());

            foreach ($guides as $audience => $guide) {
                $status = $role === 'admin' || in_array($audience, ['publik', $role], true) ? 200 : 403;
                $this->get(route('panduan.show', $guide))->assertStatus($status);
                $this->get(route('panduan.file', $guide))->assertStatus($status);
                $this->get(route('panduan.download', $guide))->assertStatus($status);
            }
        }
    }

    public function test_public_option_replaces_masyarakat_role(): void
    {
        $masyarakat = (string) $this->roleId('masyarakat');
        $guide = $this->guide('masyarakat');

        $this->switchTo($this->admin);

        foreach ([route('admin.panduan.create'), route('admin.panduan.edit', $guide)] as $url) {
            $options = $this->get($url)->assertOk()->viewData('audienceOptions');
            $this->assertSame(['Publik (tanpa login)', 'Admin', 'Kepala Dinas', 'Staf Dinas', 'Penyelenggara'], array_values($options));
        }

        $this->post(route('admin.panduan.store'), $this->input(['sasaran' => $masyarakat]))->assertSessionHasErrors('sasaran');
        $this->put(route('admin.panduan.update', $guide), $this->input(['sasaran' => $masyarakat]))->assertSessionHasErrors('sasaran');
        $this->put(route('admin.panduan.update', $guide), $this->input(['berkas' => null]))->assertSessionHasNoErrors();
        $this->assertNull($guide->refresh()->id_role);
        $this->post(route('admin.panduan.store'), $this->input())->assertSessionHasNoErrors();
        $this->assertNull(UserGuide::latest('id_panduan')->first()->id_role);

        $this->switchTo($this->createUser('penyelenggara'))->get(route('panduan.index'))->assertSee('Panduan Aplikasi');
    }

    public function test_admin_can_open_role_guide_from_management_page(): void
    {
        $guide = $this->guide('staf_dinas');

        $this->switchTo($this->admin)->get(route('admin.panduan.index'))->assertOk()->assertSee(route('panduan.show', $guide));
        $this->get(route('panduan.download', $guide))->assertOk()->assertDownload($guide->downloadName());
    }

    public function test_guest_can_read_only_public_guides(): void
    {
        $public = $this->guide(null);
        $staff = $this->guide('staf_dinas');

        $this->get(route('portal.panduan.index'))->assertOk()->assertSee($public->judul_panduan)->assertDontSee($staff->judul_panduan);
        $this->get(route('portal.panduan.show', $public))->assertOk()->assertSee(route('panduan.file', $public));
        $this->get(route('panduan.file', $public))->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get(route('panduan.download', $public))->assertOk()->assertDownload($public->downloadName());
        $this->assertStringEndsWith('-versi-1-0.pdf', $public->downloadName());

        foreach (['portal.panduan.show', 'panduan.file', 'panduan.download'] as $route) {
            $this->get(route($route, $staff))->assertForbidden();
        }

        $this->get(route('panduan.index'))->assertRedirect(route('login'));
    }

    public function test_deactivated_account_cannot_read_role_guide(): void
    {
        $staff = $this->createUser('staf_dinas');
        $guide = $this->guide('staf_dinas');
        $this->switchTo($staff)->get(route('panduan.file', $guide))->assertOk();
        $staff->update(['status_aktif' => false]);

        $this->get(route('panduan.file', $guide))->assertRedirect(route('login'));
    }

    private function roleId(string $role): int
    {
        return (int) Role::where('nama_role', $role)->value('id_role');
    }

    private function guide(?string $role): UserGuide
    {
        $guide = UserGuide::factory()->create(['id_role' => $role === null ? null : $this->roleId($role)]);
        Storage::disk('supabase_private')->put($guide->konten_file, self::PDF);

        return $guide;
    }

    private function upload(string $name = 'panduan.pdf', string $content = self::PDF): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'panduan');
        file_put_contents($path, $content);
        $this->beforeApplicationDestroyed(fn () => @unlink($path));

        return new UploadedFile($path, $name, test: true);
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function input(array $values = []): array
    {
        return ['judul_panduan' => 'Panduan Aplikasi', 'sasaran' => 'publik', 'versi' => '1.0', 'berkas' => $this->upload(), ...$values];
    }
}
