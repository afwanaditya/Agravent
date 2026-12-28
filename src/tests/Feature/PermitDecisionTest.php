<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\PermitApplication;
use App\Models\PermitDocument;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\AuthTestCase;

#[Group('KF-11')]
class PermitDecisionTest extends AuthTestCase
{
    private User $departmentHead;

    protected function setUp(): void
    {
        parent::setUp();

        $this->departmentHead = $this->createUser('kepala_dinas');
    }

    private function awaitingPermit(): PermitApplication
    {
        $permit = PermitApplication::factory()->create([
            'status_izin' => 'menunggu_keputusan',
            'verifikator_id' => $this->createUser('staf_dinas')->id_user,
            'tanggal_verifikasi' => now(),
            'catatan_verifikasi' => 'Dokumen lengkap.',
        ]);
        PermitDocument::factory()->create(['id_izin' => $permit->id_izin, 'status_dokumen' => 'valid']);

        return $permit;
    }

    #[DataProvider('decisionProvider')]
    public function test_department_head_decides_permit(string $decision, ?string $reason, string $auditAction): void
    {
        $this->freezeSecond();
        $permit = $this->awaitingPermit();
        $url = "/pengajuan-izin/{$permit->id_izin}";

        $this->actingAs($this->departmentHead)->get('/persetujuan-izin')->assertOk()->assertSee($permit->nomor_pengajuan);
        $this->get($url)->assertSee(['Setujui', 'Tolak', 'Dokumen lengkap.', 'proposal.pdf', $permit->event->nama_event, 'Linimasa status']);
        $this->put("{$url}/keputusan", ['keputusan' => $decision, 'alasan_keputusan' => $reason, 'tanggal_keputusan' => '2000-01-01'])
            ->assertSessionHasNoErrors()->assertRedirect('/persetujuan-izin');

        $permit->refresh();
        $this->assertSame([$decision, $reason, $this->departmentHead->id_user], [$permit->status_izin, $permit->alasan_keputusan, $permit->pengambil_keputusan_id]);
        $this->assertTrue(now()->equalTo($permit->tanggal_keputusan));
        $this->assertDatabaseHas('permit_status_histories', [
            'id_izin' => $permit->id_izin, 'status_sebelum' => 'menunggu_keputusan', 'status_sesudah' => $decision,
            'changed_by' => $this->departmentHead->id_user, 'catatan' => $reason,
        ]);

        $log = AuditLog::sole();
        $this->assertSame([$auditAction, 'permit_applications', (string) $permit->id_izin], [$log->aksi, $log->nama_tabel, $log->record_id]);
        $this->assertSame(['menunggu_keputusan', $decision], [$log->data_sebelum['status_izin'], $log->data_sesudah['status_izin']]);

        $this->get('/persetujuan-izin?tampilan=diputus')->assertSee($permit->nomor_pengajuan);
        $this->get($url)->assertSee('Keputusan: ')->assertDontSee('Beri keputusan');
        $this->put("{$url}/keputusan", ['keputusan' => 'disetujui'])->assertForbidden();
    }

    /**
     * @return array<string, array{string, ?string, string}>
     */
    public static function decisionProvider(): array
    {
        return [
            'setuju tanpa alasan' => ['disetujui', null, 'APPROVE_PERMIT'],
            'setuju dengan alasan' => ['disetujui', 'Sesuai agenda kota.', 'APPROVE_PERMIT'],
            'tolak' => ['ditolak', 'Lokasi sedang direnovasi.', 'REJECT_PERMIT'],
        ];
    }

    public function test_rejection_requires_a_reason_and_decision_must_be_valid(): void
    {
        $permit = $this->awaitingPermit();
        $url = "/pengajuan-izin/{$permit->id_izin}/keputusan";
        $this->actingAs($this->departmentHead);

        $this->put($url, ['keputusan' => 'ditolak'])
            ->assertSessionHasErrors(['alasan_keputusan' => 'Alasan keputusan wajib diisi untuk menolak pengajuan.']);
        $this->put($url, ['keputusan' => 'diajukan'])->assertSessionHasErrors('keputusan');
        $this->assertSame('menunggu_keputusan', $permit->refresh()->status_izin);
    }

    #[DataProvider('undecidableStatusProvider')]
    public function test_only_permits_awaiting_decision_can_be_decided(string $status): void
    {
        $permit = $this->awaitingPermit();
        $permit->update(['status_izin' => $status]);

        $this->actingAs($this->departmentHead)
            ->put("/pengajuan-izin/{$permit->id_izin}/keputusan", ['keputusan' => 'disetujui'])->assertForbidden();
        $this->get('/persetujuan-izin')->assertDontSee($permit->nomor_pengajuan);
        $this->assertSame($status, $permit->refresh()->status_izin);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function undecidableStatusProvider(): array
    {
        return array_combine(
            $statuses = ['diajukan', 'verifikasi', 'perlu_revisi', 'disetujui', 'ditolak'],
            array_map(fn (string $status): array => [$status], $statuses),
        );
    }

    public function test_other_roles_cannot_decide(): void
    {
        $permit = $this->awaitingPermit();
        $users = [$permit->event->organizer->user, $this->createUser('staf_dinas'), $this->createUser('admin')];

        foreach ($users as $user) {
            $this->switchTo($user)->put("/pengajuan-izin/{$permit->id_izin}/keputusan", ['keputusan' => 'disetujui'])->assertForbidden();
            $this->get('/persetujuan-izin')->assertForbidden();
        }
    }
}
