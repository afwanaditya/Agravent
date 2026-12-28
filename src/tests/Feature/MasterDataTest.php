<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Location;
use App\Models\Organizer;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\AuthTestCase;

#[Group('KF-04')]
class MasterDataTest extends AuthTestCase
{
    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->staff = $this->createUser('staf_dinas');
    }

    /**
     * @return array<string, array{string, class-string<Model>}>
     */
    public static function resourceProvider(): array
    {
        return [
            'kategori' => ['kategori', EventCategory::class],
            'lokasi' => ['lokasi', Location::class],
            'penyelenggara' => ['penyelenggara', Organizer::class],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validInput(string $resource): array
    {
        return match ($resource) {
            'kategori' => ['nama_kategori' => 'Tari', 'deskripsi' => 'Pertunjukan tari.'],
            'lokasi' => ['nama_lokasi' => 'Alun-Alun Kidul', 'alamat' => 'Jl. Alun-Alun', 'kecamatan' => 'Kraton', 'kapasitas' => 4000],
            'penyelenggara' => [
                'nama_organisasi' => 'Sanggar Baru',
                'jenis_penyelenggara' => 'Sanggar',
                'nama_pic' => 'Rina',
                'kontak_pic' => '0812',
                'alamat' => 'Jl. Baru',
                'status_verifikasi' => 'terverifikasi',
                'id_user' => $this->createUser()->id_user,
            ],
        };
    }

    /**
     * @param  class-string<Model>  $model
     */
    #[DataProvider('resourceProvider')]
    public function test_staff_can_create_update_and_delete_unused_data(string $resource, string $model): void
    {
        $url = "/staf-dinas/{$resource}";
        $input = $this->validInput($resource);
        $nameField = array_key_first($input);
        $this->actingAs($this->staff);

        $this->get("{$url}/tambah")->assertOk();
        $this->post($url, $input)->assertSessionHasNoErrors()->assertRedirect($url);
        $this->assertDatabaseHas((new $model)->getTable(), $input);

        $item = $model::sole();
        $this->get("{$url}/{$item->getKey()}/edit")->assertOk()->assertSee($input[$nameField]);
        $this->put("{$url}/{$item->getKey()}", [...$input, $nameField => 'Nama Baru'])->assertSessionHasNoErrors()->assertRedirect($url);
        $this->get($url)->assertOk()->assertSee('Nama Baru')->assertSee('Hapus');

        $this->delete("{$url}/{$item->getKey()}")->assertSessionHas('status');
        $this->assertModelMissing($item);
    }

    /**
     * @param  class-string<Model>  $model
     */
    #[DataProvider('resourceProvider')]
    public function test_used_data_can_only_be_deactivated(string $resource, string $model): void
    {
        $item = $model::find(Event::factory()->create()->{(new $model)->getKeyName()});
        $url = "/staf-dinas/{$resource}/{$item->getKey()}";
        $this->actingAs($this->staff);

        $this->delete($url)->assertSessionHas('error');
        $this->assertModelExists($item);

        $this->patch("{$url}/nonaktifkan")->assertSessionHas('status');
        $this->assertFalse($model::active()->whereKey($item->getKey())->exists());

        $this->patch("{$url}/aktifkan")->assertSessionHas('status');
        $this->assertTrue($model::active()->whereKey($item->getKey())->exists());
    }

    /**
     * @param  class-string<Model>  $model
     */
    #[DataProvider('resourceProvider')]
    public function test_other_roles_get_403(string $resource, string $model): void
    {
        $item = $model::factory()->create();
        $url = "/staf-dinas/{$resource}";

        foreach (['admin', 'kepala_dinas', 'penyelenggara', 'masyarakat'] as $role) {
            $this->switchTo($this->createUser($role));

            $this->get($url)->assertForbidden();
            $this->post($url)->assertForbidden();
            $this->put("{$url}/{$item->getKey()}")->assertForbidden();
            $this->patch("{$url}/{$item->getKey()}/nonaktifkan")->assertForbidden();
            $this->delete("{$url}/{$item->getKey()}")->assertForbidden();
        }

        $this->assertModelExists($item);
    }

    public function test_validation_messages_are_in_indonesian(): void
    {
        EventCategory::factory()->create(['nama_kategori' => 'Kuliner']);
        $this->actingAs($this->staff);

        $this->post('/staf-dinas/kategori', ['nama_kategori' => 'Kuliner'])
            ->assertSessionHasErrors(['nama_kategori' => 'Nama kategori sudah digunakan.']);
        $this->post('/staf-dinas/lokasi', ['nama_lokasi' => str_repeat('a', 151), 'kapasitas' => 0])->assertSessionHasErrors([
            'nama_lokasi' => 'Nama lokasi maksimal 150 karakter.',
            'alamat' => 'Alamat wajib diisi.',
            'kecamatan' => 'Kecamatan wajib diisi.',
            'kapasitas' => 'Kapasitas minimal 1.',
        ]);
    }

    public function test_organizer_owner_must_be_an_unassigned_organizer_account(): void
    {
        $existing = Organizer::factory()->create();
        $input = $this->validInput('penyelenggara');
        $this->actingAs($this->staff);

        $this->post('/staf-dinas/penyelenggara', [...$input, 'id_user' => $this->staff->id_user])
            ->assertSessionHasErrors(['id_user' => 'Akun pemilik yang dipilih tidak tersedia.']);
        $this->post('/staf-dinas/penyelenggara', [...$input, 'id_user' => $existing->id_user])
            ->assertSessionHasErrors(['id_user' => 'Akun ini sudah menjadi pemilik penyelenggara lain.']);
    }
}
