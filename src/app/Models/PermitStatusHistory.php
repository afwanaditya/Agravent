<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PermitStatusHistory extends Model
{
    public $timestamps = false;

    protected $table = 'permit_status_histories';

    protected $primaryKey = 'id_riwayat';

    protected $fillable = ['id_izin', 'changed_by', 'status_sebelum', 'status_sesudah', 'catatan', 'changed_at'];

    protected function casts(): array
    {
        return ['changed_at' => 'datetime'];
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by', 'id_user');
    }
}
