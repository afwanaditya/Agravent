<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BackupLog extends Model
{
    public const CREATED_AT = 'executed_at';

    public const UPDATED_AT = null;

    public const OPERATION_BACKUP = 'backup';

    public const OPERATION_RESTORE = 'restore';

    public const OPERATION_LABELS = [
        self::OPERATION_BACKUP => 'Backup',
        self::OPERATION_RESTORE => 'Simulasi restore',
    ];

    public const TYPE_AUTOMATIC = 'otomatis';

    public const TYPE_MANUAL = 'manual';

    public const STATUS_SUCCESS = 'berhasil';

    public const STATUS_FAILED = 'gagal';

    protected $table = 'backup_logs';

    protected $primaryKey = 'id_backup';

    protected $fillable = [
        'executed_by',
        'jenis_operasi',
        'tipe_backup',
        'lokasi_penyimpanan',
        'ukuran_byte',
        'status_operasi',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'executed_by' => 'integer',
            'ukuran_byte' => 'integer',
        ];
    }

    public function isSuccessful(): bool
    {
        return $this->status_operasi === self::STATUS_SUCCESS;
    }

    public function executor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'executed_by', 'id_user');
    }
}
