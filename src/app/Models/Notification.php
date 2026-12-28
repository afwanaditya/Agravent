<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/**
 * Notifikasi dalam aplikasi, bukan sistem notifikasi bawaan Laravel.
 */
class Notification extends Model
{
    public const UPDATED_AT = null;

    /**
     * Peran yang memiliki halaman notifikasi dan ikon lonceng.
     */
    public const ROLES = ['kepala_dinas', 'staf_dinas', 'penyelenggara'];

    protected $table = 'notifications';

    protected $primaryKey = 'id_notifikasi';

    protected $fillable = ['id_user', 'id_izin', 'id_event', 'judul', 'pesan', 'sudah_dibaca'];

    protected function casts(): array
    {
        return [
            'id_user' => 'integer',
            'sudah_dibaca' => 'boolean',
        ];
    }

    /**
     * Memberi tahu pihak terkait tentang status terbaru pengajuan izin.
     */
    public static function sendForPermit(PermitApplication $permit, ?string $note): void
    {
        $subject = "{$permit->nomor_pengajuan} untuk event \"{$permit->event->nama_event}\"";
        $noteSuffix = $note === null ? '' : " Catatan: {$note}";
        $ownerId = $permit->event->organizer->id_user;

        [$recipientIds, $title, $message] = match ($permit->status_izin) {
            PermitApplication::STATUS_SUBMITTED => [
                self::activeUserIds('staf_dinas'),
                $permit->versi_pengajuan > 1 ? 'Perbaikan izin dikirim ulang' : 'Pengajuan izin baru',
                "{$subject} menunggu verifikasi.",
            ],
            PermitApplication::STATUS_NEEDS_REVISION => [
                collect([$ownerId]),
                'Pengajuan izin perlu revisi',
                "{$subject} perlu diperbaiki.{$noteSuffix}",
            ],
            PermitApplication::STATUS_AWAITING_DECISION => [
                self::activeUserIds('kepala_dinas'),
                'Pengajuan izin menunggu keputusan',
                "{$subject} sudah diverifikasi dan menunggu keputusan Anda.",
            ],
            PermitApplication::STATUS_APPROVED => [
                collect([$ownerId, $permit->verifikator_id]),
                'Pengajuan izin disetujui',
                "{$subject} disetujui Kepala Dinas.{$noteSuffix}",
            ],
            PermitApplication::STATUS_REJECTED => [
                collect([$ownerId, $permit->verifikator_id]),
                'Pengajuan izin ditolak',
                "{$subject} ditolak Kepala Dinas.{$noteSuffix}",
            ],
            default => [collect(), '', ''],
        };

        self::sendTo($recipientIds, $title, $message, $permit->id_event, $permit->id_izin);
    }

    /**
     * Memberi tahu staf dinas tentang evaluasi yang masuk, atau pengirimnya
     * tentang hasil validasi.
     */
    public static function sendForEvaluation(EventEvaluation $evaluation): void
    {
        $subject = "Data evaluasi event \"{$evaluation->event->nama_event}\"";

        [$recipientIds, $title, $message] = match ($evaluation->status_validasi) {
            EventEvaluation::STATUS_PENDING => [
                self::activeUserIds('staf_dinas'),
                'Evaluasi event menunggu validasi',
                "{$subject} dikirim oleh {$evaluation->submitter->nama_lengkap} dan menunggu validasi.",
            ],
            EventEvaluation::STATUS_REVISION => [
                collect([$evaluation->submitted_by]),
                'Evaluasi event perlu revisi',
                "{$subject} perlu diperbaiki. Catatan: {$evaluation->catatan_validasi}",
            ],
            EventEvaluation::STATUS_VALIDATED => [
                collect([$evaluation->submitted_by]),
                'Evaluasi event tervalidasi',
                "{$subject} sudah divalidasi dan tidak dapat diedit lagi.",
            ],
            default => [collect(), '', ''],
        };

        self::sendTo($recipientIds, $title, $message, $evaluation->id_event);
    }

    /**
     * @param  Collection<int, int|null>  $recipientIds
     */
    private static function sendTo(Collection $recipientIds, string $title, string $message, int $eventId, ?int $permitId = null): void
    {
        foreach ($recipientIds->filter()->unique() as $recipientId) {
            self::create([
                'id_user' => $recipientId,
                'id_izin' => $permitId,
                'id_event' => $eventId,
                'judul' => $title,
                'pesan' => $message,
            ]);
        }
    }

    /**
     * @return Collection<int, int>
     */
    private static function activeUserIds(string $roleName): Collection
    {
        return User::whereRelation('role', 'nama_role', $roleName)->where('status_aktif', true)->pluck('id_user');
    }

    public function scopeUnread(Builder $query): void
    {
        $query->where('sudah_dibaca', false);
    }

    /**
     * Tabel ini tidak memiliki kolom id evaluasi; notifikasi yang hanya
     * terhubung ke event selalu berasal dari evaluasi.
     */
    public function targetUrl(): string
    {
        return match (true) {
            $this->id_izin !== null => route('izin.show', $this->id_izin),
            $this->id_event !== null => route('evaluasi.show', $this->id_event),
            default => route('notifikasi.index'),
        };
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
}
