<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class EventEvaluation extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PENDING = 'menunggu_validasi';

    public const STATUS_REVISION = 'revisi';

    public const STATUS_VALIDATED = 'tervalidasi';

    public const STATUS_LABELS = [
        self::STATUS_DRAFT => 'Draf',
        self::STATUS_PENDING => 'Menunggu validasi',
        self::STATUS_REVISION => 'Perlu revisi',
        self::STATUS_VALIDATED => 'Tervalidasi',
    ];

    /**
     * Kolom indikator: label, satuan, jumlah desimal, serta batas nilainya.
     * Indikator yang dikosongkan disimpan sebagai null, bukan 0.
     */
    public const INDICATORS = [
        'pengunjung_domestik' => ['label' => 'Pengunjung domestik', 'unit' => 'orang', 'decimals' => 0, 'min' => 0, 'max' => 1000000000],
        'pengunjung_mancanegara' => ['label' => 'Pengunjung mancanegara', 'unit' => 'orang', 'decimals' => 0, 'min' => 0, 'max' => 1000000000],
        'total_pengunjung' => ['label' => 'Total pengunjung', 'unit' => 'orang', 'decimals' => 0, 'min' => 0, 'max' => 2000000000],
        'rata_lama_tinggal_hari' => ['label' => 'Rata-rata lama tinggal', 'unit' => 'hari', 'decimals' => 2, 'min' => 0, 'max' => 999.99],
        'rata_pengeluaran_rupiah' => ['label' => 'Rata-rata pengeluaran', 'unit' => 'Rupiah', 'decimals' => 2, 'min' => 0, 'max' => 999999999999],
        'persen_persepsi_positif' => ['label' => 'Persepsi manfaat positif', 'unit' => '%', 'decimals' => 2, 'min' => 0, 'max' => 100],
        'jumlah_responden' => ['label' => 'Jumlah responden', 'unit' => 'orang', 'decimals' => 0, 'min' => 1, 'max' => 1000000000],
    ];

    /**
     * Indikator yang diringkas dan dibandingkan antar-event di laporan dampak.
     */
    public const COMPARED_INDICATORS = [
        'total_pengunjung',
        'rata_lama_tinggal_hari',
        'rata_pengeluaran_rupiah',
        'persen_persepsi_positif',
    ];

    public const UNAVAILABLE_LABEL = 'Belum Tersedia';

    public $timestamps = false;

    protected $table = 'event_evaluations';

    protected $primaryKey = 'id_evaluasi';

    protected $fillable = [
        'id_event',
        'submitted_by',
        'validator_id',
        'pengunjung_domestik',
        'pengunjung_mancanegara',
        'total_pengunjung',
        'rata_lama_tinggal_hari',
        'rata_pengeluaran_rupiah',
        'persen_persepsi_positif',
        'sumber_data',
        'periode_pengumpulan',
        'jumlah_responden',
        'status_validasi',
        'catatan_validasi',
        'validated_at',
    ];

    protected $attributes = ['status_validasi' => self::STATUS_DRAFT];

    protected function casts(): array
    {
        return [
            'id_event' => 'integer',
            'submitted_by' => 'integer',
            'validator_id' => 'integer',
            'pengunjung_domestik' => 'integer',
            'pengunjung_mancanegara' => 'integer',
            'total_pengunjung' => 'integer',
            'rata_lama_tinggal_hari' => 'decimal:2',
            'rata_pengeluaran_rupiah' => 'decimal:2',
            'persen_persepsi_positif' => 'decimal:2',
            'jumlah_responden' => 'integer',
            'validated_at' => 'datetime',
        ];
    }

    public function isEditable(): bool
    {
        return in_array($this->status_validasi, [self::STATUS_DRAFT, self::STATUS_REVISION], true);
    }

    public function isPending(): bool
    {
        return $this->status_validasi === self::STATUS_PENDING;
    }

    /**
     * Nilai indikator untuk ditampilkan, misalnya "1.250 orang" atau "Belum Tersedia".
     */
    public function formattedIndicator(string $name): string
    {
        return self::formatIndicator($name, $this->{$name});
    }

    public static function formatIndicator(string $name, int|float|string|null $value): string
    {
        if ($value === null) {
            return self::UNAVAILABLE_LABEL;
        }

        $number = self::formatNumber($name, $value);

        return match (self::INDICATORS[$name]['unit']) {
            'Rupiah' => "Rp {$number}",
            '%' => "{$number}%",
            default => $number.' '.self::INDICATORS[$name]['unit'],
        };
    }

    /**
     * Angka tanpa satuan dengan koma desimal, misalnya "2,5".
     */
    public static function formatNumber(string $name, int|float|string $value, string $thousandsSeparator = '.'): string
    {
        $decimals = self::INDICATORS[$name]['decimals'];
        $number = number_format((float) $value, $decimals, ',', $thousandsSeparator);

        return $decimals > 0 ? rtrim(rtrim($number, '0'), ',') : $number;
    }

    /**
     * Ringkasan indikator pembanding. Nilai null tidak ikut dijumlahkan maupun
     * dihitung sebagai pembagi rata-rata.
     *
     * @param  Collection<int, self>  $evaluations
     * @return array<string, array{value: int|float|null, missing: int}>
     */
    public static function summarize(Collection $evaluations): array
    {
        $summary = [];

        foreach (self::COMPARED_INDICATORS as $name) {
            $available = $evaluations->pluck($name)->reject(fn (mixed $value): bool => $value === null);

            $summary[$name] = [
                'value' => match (true) {
                    $available->isEmpty() => null,
                    $name === 'total_pengunjung' => $available->sum(),
                    $name === 'rata_pengeluaran_rupiah' => round($available->avg()),
                    default => round($available->avg(), 2),
                },
                'missing' => $evaluations->count() - $available->count(),
            ];
        }

        return $summary;
    }

    public static function summaryLabel(string $name): string
    {
        return $name === 'persen_persepsi_positif' ? 'Rata-rata persepsi positif' : self::INDICATORS[$name]['label'];
    }

    public function scopeValidated(Builder $query): void
    {
        $query->where('status_validasi', self::STATUS_VALIDATED);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'id_event', 'id_event');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by', 'id_user');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validator_id', 'id_user');
    }
}
