<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class PermitDocument extends Model
{
    use HasFactory;

    public const DISK = 'supabase_private';

    public const TYPES = [
        'proposal_kegiatan' => 'Proposal Kegiatan',
        'surat_pengantar' => 'Surat Pengantar',
        'denah_lokasi' => 'Denah Lokasi',
        'dokumen_lain' => 'Dokumen Lain',
    ];

    public const OPTIONAL_TYPES = ['dokumen_lain'];

    /**
     * MIME yang diterima beserta ekstensi yang dipakai pada nama_file.
     */
    public const EXTENSIONS_BY_MIME = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    public const MAX_KILOBYTES = 5120;

    public const STATUS_PENDING = 'menunggu';

    public const STATUS_VALID = 'valid';

    public const STATUS_NEEDS_REVISION = 'perlu_revisi';

    public const STATUS_LABELS = [
        self::STATUS_PENDING => 'Menunggu',
        self::STATUS_VALID => 'Valid',
        self::STATUS_NEEDS_REVISION => 'Perlu revisi',
    ];

    public $timestamps = false;

    protected $table = 'permit_documents';

    protected $primaryKey = 'id_dokumen';

    protected $fillable = [
        'id_izin',
        'jenis_dokumen',
        'nama_file',
        'path_file',
        'mime_type',
        'ukuran_byte',
        'versi_unggah',
        'status_dokumen',
        'catatan_revisi',
        'uploaded_at',
    ];

    protected $attributes = [
        'versi_unggah' => 1,
        'status_dokumen' => self::STATUS_PENDING,
    ];

    protected function casts(): array
    {
        return [
            'id_izin' => 'integer',
            'ukuran_byte' => 'integer',
            'versi_unggah' => 'integer',
            'uploaded_at' => 'datetime',
        ];
    }

    /**
     * Aturan unggah. mimetypes memeriksa isi berkas, extensions memeriksa namanya.
     *
     * @return array<int, string>
     */
    public static function fileRules(): array
    {
        return [
            'file',
            'mimetypes:'.implode(',', array_keys(self::EXTENSIONS_BY_MIME)),
            'extensions:pdf,jpg,jpeg,png',
            'max:'.self::MAX_KILOBYTES,
        ];
    }

    /**
     * Menyimpan berkas dengan nama acak di disk private dan mengembalikan
     * atribut kolomnya. Baris database dibuat oleh pemanggil.
     *
     * @return array<string, mixed>
     */
    public static function storeUpload(string $type, UploadedFile $file): array
    {
        return [
            'jenis_dokumen' => $type,
            'nama_file' => self::sanitizedName($file),
            'path_file' => $file->store('dokumen-izin', self::DISK),
            'mime_type' => $file->getMimeType(),
            'ukuran_byte' => $file->getSize(),
            'uploaded_at' => now(),
        ];
    }

    public static function sanitizedName(UploadedFile $file): string
    {
        $name = Str::beforeLast(mb_scrub($file->getClientOriginalName()), '.');
        $name = preg_replace('/[^\pL\pN ._()-]+/u', '_', $name);
        $name = trim(Str::substr(Str::squish($name), 0, 150), ' .');

        return ($name === '' ? 'dokumen' : $name).'.'.self::EXTENSIONS_BY_MIME[$file->getMimeType()];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(PermitApplication::class, 'id_izin', 'id_izin');
    }
}
