<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\PermitApplication;
use App\Models\User;
use PHPUnit\Framework\Attributes\Group;
use Tests\AuthTestCase;

#[Group('KF-12')]
class NotificationTest extends AuthTestCase
{
    /**
     * @param  array<int, User>  $recipients
     */
    private function assertLatestNotification(array $recipients, string $title): void
    {
        $this->assertEqualsCanonicalizing(
            array_map(fn (User $user): int => $user->id_user, $recipients),
            Notification::pluck('id_user')->all(),
        );
        $this->assertSame([$title], Notification::distinct()->pluck('judul')->all());
        Notification::query()->delete();
    }

    public function test_each_transition_notifies_the_right_recipients(): void
    {
        [$verifier, $otherStaff] = [$this->createUser('staf_dinas'), $this->createUser('staf_dinas')];
        [$head, $otherHead] = [$this->createUser('kepala_dinas'), $this->createUser('kepala_dinas')];
        $this->createUser('staf_dinas', ['status_aktif' => false]);
        $this->createUser('admin');
        $permit = PermitApplication::factory()->create();
        PermitApplication::factory()->create();
        $owner = $permit->event->organizer->user;

        $permit->transitionTo('diajukan', $owner);
        $this->assertLatestNotification([$verifier, $otherStaff], 'Pengajuan izin baru');

        $permit->transitionTo('perlu_revisi', $verifier, 'Perbaiki.', ['verifikator_id' => $verifier->id_user]);
        $this->assertStringContainsString('Catatan: Perbaiki.', Notification::sole()->pesan);
        $this->assertLatestNotification([$owner], 'Pengajuan izin perlu revisi');

        $permit->transitionTo('diajukan', $owner, attributes: ['versi_pengajuan' => 2]);
        $this->assertLatestNotification([$verifier, $otherStaff], 'Perbaikan izin dikirim ulang');

        $permit->transitionTo('menunggu_keputusan', $verifier);
        $this->assertLatestNotification([$head, $otherHead], 'Pengajuan izin menunggu keputusan');

        $permit->transitionTo('disetujui', $head);
        $this->assertLatestNotification([$owner, $verifier], 'Pengajuan izin disetujui');

        $permit->transitionTo('ditolak', $head, 'Alasan.');
        $this->assertLatestNotification([$owner, $verifier], 'Pengajuan izin ditolak');
    }

    public function test_user_sees_and_opens_only_own_notifications(): void
    {
        $permit = PermitApplication::factory()->create();
        $owner = $permit->event->organizer->user;
        $otherOwner = PermitApplication::factory()->create()->event->organizer->user;
        $permit->transitionTo('perlu_revisi', $this->createUser('staf_dinas'), 'Perbaiki.');
        $notification = Notification::sole();

        $this->switchTo($otherOwner)->get('/notifikasi')->assertSee('Belum ada notifikasi.')->assertSee('Notifikasi, 0 belum dibaca');
        $this->patch("/notifikasi/{$notification->id_notifikasi}/buka")->assertForbidden();
        $this->patch('/notifikasi/baca-semua');
        $this->assertFalse($notification->refresh()->sudah_dibaca);

        $this->switchTo($owner)->get('/notifikasi')->assertSee('Pengajuan izin perlu revisi')->assertSee('Notifikasi, 1 belum dibaca');
        $this->patch("/notifikasi/{$notification->id_notifikasi}/buka")->assertRedirect("/pengajuan-izin/{$permit->id_izin}");
        $this->assertTrue($notification->refresh()->sudah_dibaca);
        $this->get('/notifikasi')->assertSee('Notifikasi, 0 belum dibaca')->assertDontSee('Tandai semua sudah dibaca');
    }

    public function test_user_can_mark_all_as_read(): void
    {
        $permit = PermitApplication::factory()->create();
        $staff = $this->createUser('staf_dinas');
        $permit->transitionTo('perlu_revisi', $staff, 'Satu.');
        $permit->transitionTo('perlu_revisi', $staff, 'Dua.');

        $this->actingAs($permit->event->organizer->user)->get('/notifikasi')->assertSee('Tandai semua sudah dibaca');
        $this->patch('/notifikasi/baca-semua')->assertRedirect('/notifikasi');
        $this->assertSame(0, Notification::unread()->count());
    }

    public function test_roles_without_notifications_get_403_and_no_bell(): void
    {
        $this->actingAs($this->createUser('admin'))->get('/notifikasi')->assertForbidden();
        $this->get('/admin/dashboard')->assertOk()->assertDontSee('belum dibaca');
    }
}
