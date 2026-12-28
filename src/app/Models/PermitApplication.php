<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PermitApplication extends Model
{
    use HasFactory;

    public const STATUS_SUBMITTED = 'diajukan';

    public const STATUS_VERIFYING = 'verifikasi';

    public const STATUS_NEEDS_REVISION = 'perlu_revisi';

    public const STATUS_AWAITING_DECISION = 'menunggu_keputusan';

    public const STATUS_APPROVED = 'disetujui';

    public const STATUS_REJECTED = 'ditolak';

    public const STATUS_LABELS = [
        self::STATUS_SUBMITTED => 'Diajukan',
        self::STATUS_VERIFYING => 'Sedang diverifikasi',
        self::STATUS_NEEDS_REVISION => 'Perlu revisi',
        self::STATUS_AWAITING_DECISION => 'Menunggu keputusan',
        self::STATUS_APPROVED => 'Disetujui',
        self::STATUS_REJECTED => 'Ditolak',
    ];

    /**
     * Status yang masuk antrean verifikasi staf dinas.
     */
    public const VERIFIABLE_STATUSES = [self::STATUS_SUBMITTED, self::STATUS_VERIFYING];

    public const DECISION_STATUSES = [self::STATUS_APPROVED, self::STATUS_REJECTED];

    /**
     * Status yang mengunci event dari pengeditan oleh penyelenggara.
     */
    public const EVENT_LOCKING_STATUSES = [
        self::STATUS_SUBMITTED,
        self::STATUS_VERIFYING,
        self::STATUS_AWAITING_DECISION,
        self::STATUS_APPROVED,
    ];

    public $timestamps = false;

    protected $table = 'permit_applications';

    protected $primaryKey = 'id_izin';

    protected $fillable = [
        'id_event',
        'submitted_by',
        'nomor_pengajuan',
        'tanggal_pengajuan',
        'status_izin',
        'verifikator_id',
        'catatan_verifikasi',
        'tanggal_verifikasi',
        'pengambil_keputusan_id',
        'alasan_keputusan',
        'tanggal_keputusan',
        'versi_pengajuan',
    ];

    protected $attributes = [
        'status_izin' => self::STATUS_SUBMITTED,
        'versi_pengajuan' => 1,
    ];

    protected function casts(): array
    {
        return [
            'id_event' => 'integer',
            'submitted_by' => 'integer',
            'verifikator_id' => 'integer',
            'pengambil_keputusan_id' => 'integer',
            'versi_pengajuan' => 'integer',
            'tanggal_pengajuan' => 'datetime',
            'tanggal_verifikasi' => 'datetime',
            'tanggal_keputusan' => 'datetime',
        ];
    }

    /**
     * Nomor berikutnya dengan format IZN-TAHUN-0001. Dua pengajuan bersamaan
     * bisa memperoleh nomor yang sama; unique constraint menolak salah satunya
     * sehingga pemanggil harus mencoba lagi.
     */
    public static function nextNumber(): string
    {
        $prefix = 'IZN-'.now('Asia/Jakarta')->year.'-';
        $lastNumber = self::query()
            ->whereLike('nomor_pengajuan', $prefix.'%')
            ->orderByDesc('id_izin')
            ->value('nomor_pengajuan');
        $sequence = $lastNumber === null ? 0 : (int) substr($lastNumber, strlen($prefix));

        return $prefix.str_pad((string) ($sequence + 1), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Mengubah status, mencatat riwayatnya, dan mengirim notifikasi. Panggil di dalam transaksi.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function transitionTo(string $status, User $changedBy, ?string $note = null, array $attributes = []): void
    {
        $previousStatus = $this->exists ? $this->status_izin : null;

        $this->fill([...$attributes, 'status_izin' => $status])->save();

        $this->histories()->create([
            'changed_by' => $changedBy->id_user,
            'status_sebelum' => $previousStatus,
            'status_sesudah' => $status,
            'catatan' => $note,
            'changed_at' => now(),
        ]);

        Notification::sendForPermit($this, $note);
    }

    public function isVerifiable(): bool
    {
        return in_array($this->status_izin, self::VERIFIABLE_STATUSES, true);
    }

    public function needsRevision(): bool
    {
        return $this->status_izin === self::STATUS_NEEDS_REVISION;
    }

    public function isAwaitingDecision(): bool
    {
        return $this->status_izin === self::STATUS_AWAITING_DECISION;
    }

    /**
     * Versi terbaru dari setiap jenis dokumen, dengan urutan PermitDocument::TYPES.
     *
     * @return Collection<int, PermitDocument>
     */
    public function currentDocuments(): Collection
    {
        $typeOrder = array_keys(PermitDocument::TYPES);

        return $this->documents
            ->sortByDesc('versi_unggah')
            ->unique('jenis_dokumen')
            ->sortBy(fn (PermitDocument $document): int|false => array_search($document->jenis_dokumen, $typeOrder, true))
            ->values();
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'id_event', 'id_event');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by', 'id_user');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verifikator_id', 'id_user');
    }

    public function decisionMaker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengambil_keputusan_id', 'id_user');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(PermitDocument::class, 'id_izin', 'id_izin');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(PermitStatusHistory::class, 'id_izin', 'id_izin')->orderBy('id_riwayat');
    }
}
