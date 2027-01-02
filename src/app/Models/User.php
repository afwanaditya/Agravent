<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'users';

    protected $primaryKey = 'id_user';

    // Tabel ERD tidak memiliki kolom remember_token
    protected $rememberTokenName = '';

    protected $fillable = [
        'id_role',
        'nama_lengkap',
        'email',
        'password_hash',
        'no_telepon',
        'instansi',
        'status_aktif',
        'terakhir_login',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected function casts(): array
    {
        return [
            'id_role' => 'integer',
            'password_hash' => 'hashed',
            'status_aktif' => 'boolean',
            'terakhir_login' => 'datetime',
        ];
    }

    // Laravel membaca password dari kolom password_hash (bukan "password")
    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'id_role', 'id_role');
    }

    public function organizer(): HasOne
    {
        return $this->hasOne(Organizer::class, 'id_user', 'id_user');
    }

    /**
     * Notifikasi dalam aplikasi. Nama notifications() sudah dipakai trait Notifiable.
     */
    public function inboxNotifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'id_user', 'id_user');
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role->nama_role, $roles, true);
    }

    /**
     * Huruf depan dua kata pertama nama, misalnya "SB".
     */
    public function initials(): string
    {
        return Str::of($this->nama_lengkap)->squish()->explode(' ')->take(2)
            ->map(fn (string $word): string => Str::upper(Str::substr($word, 0, 1)))->implode('');
    }

    public function dashboardRoute(): string
    {
        return config("peran.{$this->role->nama_role}.dashboard");
    }
}
