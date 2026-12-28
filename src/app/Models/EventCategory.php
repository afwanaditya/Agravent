<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventCategory extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $table = 'event_categories';

    protected $primaryKey = 'id_kategori';

    protected $fillable = ['nama_kategori', 'deskripsi', 'status_aktif'];

    protected $attributes = ['status_aktif' => true];

    protected function casts(): array
    {
        return ['status_aktif' => 'boolean'];
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('status_aktif', true);
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class, 'id_kategori', 'id_kategori');
    }
}
