<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Location extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $table = 'locations';

    protected $primaryKey = 'id_lokasi';

    protected $fillable = ['nama_lokasi', 'alamat', 'kecamatan', 'kapasitas', 'status_aktif'];

    protected $attributes = ['status_aktif' => true];

    protected function casts(): array
    {
        return [
            'kapasitas' => 'integer',
            'status_aktif' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('status_aktif', true);
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class, 'id_lokasi', 'id_lokasi');
    }
}
