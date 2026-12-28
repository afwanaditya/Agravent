<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tabel organizers tidak memiliki kolom status_aktif, sehingga status
 * nonaktif disimpan di status_verifikasi. Hanya penyelenggara
 * terverifikasi yang dianggap aktif.
 */
class Organizer extends Model
{
    use HasFactory;

    public const STATUS_VERIFIED = 'terverifikasi';

    public const STATUS_UNVERIFIED = 'belum_terverifikasi';

    public const STATUS_INACTIVE = 'nonaktif';

    public const STATUS_LABELS = [
        self::STATUS_VERIFIED => 'Terverifikasi',
        self::STATUS_UNVERIFIED => 'Belum terverifikasi',
        self::STATUS_INACTIVE => 'Nonaktif',
    ];

    public $timestamps = false;

    protected $table = 'organizers';

    protected $primaryKey = 'id_penyelenggara';

    protected $fillable = [
        'id_user',
        'nama_organisasi',
        'jenis_penyelenggara',
        'nama_pic',
        'kontak_pic',
        'alamat',
        'status_verifikasi',
    ];

    protected $attributes = ['status_verifikasi' => self::STATUS_VERIFIED];

    protected function casts(): array
    {
        return ['id_user' => 'integer'];
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('status_verifikasi', self::STATUS_VERIFIED);
    }

    public function isActive(): bool
    {
        return $this->status_verifikasi === self::STATUS_VERIFIED;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class, 'id_penyelenggara', 'id_penyelenggara');
    }
}
