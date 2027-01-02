<?php

namespace App\Models;

use GdImage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class EventPromotion extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draf';

    public const STATUS_LIVE = 'tayang';

    public const STATUS_INACTIVE = 'nonaktif';

    public const STATUS_LABELS = [
        self::STATUS_DRAFT => 'Draf',
        self::STATUS_LIVE => 'Tayang',
        self::STATUS_INACTIVE => 'Nonaktif',
    ];

    public const POSTER_DISK = 'supabase_public';

    public const POSTER_MAX_KILOBYTES = 5120;

    /**
     * Batas dimensi asli, agar gambar hasil dekode muat di memori PHP.
     */
    public const POSTER_MAX_SOURCE_PIXELS = 6000;

    public const POSTER_MAX_WIDTH = 1200;

    private const POSTER_QUALITY = 82;

    public $timestamps = false;

    protected $table = 'event_promotions';

    protected $primaryKey = 'id_promosi';

    protected $fillable = [
        'id_event',
        'updated_by',
        'judul_promosi',
        'deskripsi_publik',
        'poster_path',
        'info_pelaksanaan',
        'status_publikasi',
        'tanggal_publikasi',
    ];

    protected $attributes = ['status_publikasi' => self::STATUS_DRAFT];

    protected function casts(): array
    {
        return [
            'id_event' => 'integer',
            'updated_by' => 'integer',
            'tanggal_publikasi' => 'datetime',
        ];
    }

    /**
     * Aturan unggah. mimetypes memeriksa isi berkas, extensions memeriksa namanya.
     *
     * @return array<int, string>
     */
    public static function posterRules(): array
    {
        $maxPixels = self::POSTER_MAX_SOURCE_PIXELS;

        return [
            'file',
            'mimetypes:image/jpeg,image/png,image/webp',
            'extensions:jpg,jpeg,png,webp',
            'max:'.self::POSTER_MAX_KILOBYTES,
            "dimensions:max_width={$maxPixels},max_height={$maxPixels}",
        ];
    }

    /**
     * Memperkecil poster, menyimpannya sebagai WebP dengan nama acak di bucket
     * publik, dan mengembalikan path-nya. Null jika gambar tidak dapat dibaca.
     */
    public static function storePoster(UploadedFile $file): ?string
    {
        $contents = $file->getContent();
        $source = @imagecreatefromstring($contents);

        if ($source === false) {
            return null;
        }

        $poster = self::resizedPoster($source, self::jpegOrientation($contents));

        ob_start();
        $isEncoded = imagewebp($poster, null, self::POSTER_QUALITY);
        $encoded = (string) ob_get_clean();
        $path = 'poster/'.Str::random(40).'.webp';

        if (! $isEncoded || ! Storage::disk(self::POSTER_DISK)->put($path, $encoded)) {
            throw new RuntimeException('Poster gagal disimpan.');
        }

        return $path;
    }

    /**
     * Kegagalan menghapus hanya dilaporkan, karena data sudah tersimpan.
     */
    public static function deletePoster(?string $path): void
    {
        if ($path !== null) {
            rescue(fn () => Storage::disk(self::POSTER_DISK)->delete($path));
        }
    }

    /**
     * Promosi yang posternya boleh dilihat publik.
     */
    public function scopeWithLivePoster(Builder $query): void
    {
        $query->where('status_publikasi', self::STATUS_LIVE)->whereNotNull('poster_path');
    }

    public function posterUrl(): ?string
    {
        return $this->poster_path === null ? null : Storage::disk(self::POSTER_DISK)->url($this->poster_path);
    }

    public function isLive(): bool
    {
        return $this->status_publikasi === self::STATUS_LIVE;
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'id_event', 'id_event');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by', 'id_user');
    }

    /**
     * Orientasi 5 sampai 8 menukar lebar dan tinggi, sehingga batas lebar
     * dihitung dari sisi yang nantinya menjadi lebar.
     */
    private static function resizedPoster(GdImage $source, int $orientation): GdImage
    {
        $width = imagesx($source);
        $height = imagesy($source);
        $displayWidth = $orientation >= 5 ? $height : $width;
        $scale = min(1, self::POSTER_MAX_WIDTH / $displayWidth);
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $poster = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($poster, false);
        imagesavealpha($poster, true);
        imagecopyresampled($poster, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        $angle = match ($orientation) {
            3 => 180,
            5, 6 => 270,
            7, 8 => 90,
            default => 0,
        };

        if ($angle !== 0) {
            $poster = imagerotate($poster, $angle, 0);
            imagesavealpha($poster, true);
        }

        if (in_array($orientation, [2, 5, 7], true)) {
            imageflip($poster, IMG_FLIP_HORIZONTAL);
        } elseif ($orientation === 4) {
            imageflip($poster, IMG_FLIP_VERTICAL);
        }

        return $poster;
    }

    /**
     * Orientasi EXIF (1 sampai 8) dari foto JPEG. GD membuang data ini saat
     * menyimpan ulang, dan ekstensi exif tidak terpasang di container.
     */
    private static function jpegOrientation(string $contents): int
    {
        $isJpeg = str_starts_with($contents, "\xFF\xD8");
        $exifStart = $isJpeg ? strpos(substr($contents, 0, 65536), "Exif\0\0") : false;

        if ($exifStart === false) {
            return 1;
        }

        $tiff = substr($contents, $exifStart + 6, 65536);
        [$short, $long] = str_starts_with($tiff, 'II') ? ['v', 'V'] : ['n', 'N'];
        $read = function (string $format, int $offset) use ($tiff): int {
            $length = in_array($format, ['v', 'n'], true) ? 2 : 4;
            $bytes = substr($tiff, $offset, $length);

            return strlen($bytes) === $length ? unpack($format, $bytes)[1] : 0;
        };

        $directory = $read($long, 4);
        $entryCount = min($read($short, $directory), 100);

        for ($index = 0; $index < $entryCount; $index++) {
            $entry = $directory + 2 + $index * 12;

            if ($read($short, $entry) === 0x0112) {
                $orientation = $read($short, $entry + 8);

                return $orientation >= 1 && $orientation <= 8 ? $orientation : 1;
            }
        }

        return 1;
    }
}
