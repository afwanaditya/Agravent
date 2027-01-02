<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Str;

class Event extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_REVISION = 'revisi';

    public const STATUS_PUBLISHED = 'terpublikasi';

    public const STATUS_CANCELLED = 'dibatalkan';

    public const STATUS_ARCHIVED = 'diarsipkan';

    public const STATUS_LABELS = [
        self::STATUS_DRAFT => 'Draf',
        self::STATUS_REVISION => 'Perlu revisi',
        self::STATUS_PUBLISHED => 'Terpublikasi',
        self::STATUS_CANCELLED => 'Dibatalkan',
        self::STATUS_ARCHIVED => 'Diarsipkan',
    ];

    /**
     * Status yang dapat dipilih staf dinas saat kurasi.
     */
    public const CURATION_STATUSES = [
        self::STATUS_REVISION,
        self::STATUS_PUBLISHED,
        self::STATUS_CANCELLED,
        self::STATUS_ARCHIVED,
    ];

    /**
     * Status yang tampil di portal publik.
     */
    public const PUBLIC_STATUSES = [self::STATUS_PUBLISHED, self::STATUS_CANCELLED];

    private const STATUSES_WITHOUT_CONFLICT = [self::STATUS_CANCELLED, self::STATUS_ARCHIVED];

    protected $table = 'events';

    protected $primaryKey = 'id_event';

    protected $fillable = [
        'id_penyelenggara',
        'id_kategori',
        'id_lokasi',
        'created_by',
        'nama_event',
        'deskripsi',
        'tanggal_mulai',
        'tanggal_selesai',
        'waktu_mulai',
        'waktu_selesai',
        'penanggung_jawab',
        'status_event',
        'catatan_kelengkapan',
        'alasan_perubahan',
    ];

    protected $attributes = ['status_event' => self::STATUS_DRAFT];

    protected function casts(): array
    {
        return [
            'id_penyelenggara' => 'integer',
            'id_kategori' => 'integer',
            'id_lokasi' => 'integer',
            'created_by' => 'integer',
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
        ];
    }

    /**
     * Database mengembalikan waktu sebagai H:i:s; form dan tampilan memakai H:i.
     */
    protected function waktuMulai(): Attribute
    {
        return Attribute::get(fn (?string $value): ?string => $value === null ? null : substr($value, 0, 5));
    }

    protected function waktuSelesai(): Attribute
    {
        return Attribute::get(fn (?string $value): ?string => $value === null ? null : substr($value, 0, 5));
    }

    public function isEditableByOrganizer(): bool
    {
        return in_array($this->status_event, [self::STATUS_DRAFT, self::STATUS_REVISION], true);
    }

    public function isPubliclyVisible(): bool
    {
        return in_array($this->status_event, self::PUBLIC_STATUSES, true);
    }

    public function isCancelled(): bool
    {
        return $this->status_event === self::STATUS_CANCELLED;
    }

    public function hasChangedSchedule(): bool
    {
        return $this->status_event === self::STATUS_PUBLISHED && filled($this->alasan_perubahan);
    }

    /**
     * Status untuk x-badge: status event, atau "jadwal_berubah" bila jadwal
     * event terpublikasi pernah diubah.
     */
    public function displayStatus(): string
    {
        return $this->hasChangedSchedule() ? 'jadwal_berubah' : $this->status_event;
    }

    public function latestPermit(): ?PermitApplication
    {
        return $this->permitApplications->sortByDesc('id_izin')->first();
    }

    /**
     * Rentang tanggal ringkas, misalnya "10–14 Juli 2027".
     */
    public function dateRangeLabel(): string
    {
        $start = $this->tanggal_mulai->locale('id');
        $end = $this->tanggal_selesai->locale('id');
        $endLabel = $end->translatedFormat('j F Y');

        return match (true) {
            $start->isSameDay($end) => $endLabel,
            $start->isSameMonth($end) => "{$start->day}–{$endLabel}",
            $start->isSameYear($end) => "{$start->translatedFormat('j F')} – {$endLabel}",
            default => "{$start->translatedFormat('j F Y')} – {$endLabel}",
        };
    }

    /**
     * Rentang tanggal untuk tabel, misalnya "1 sampai 31 Agu 2027".
     */
    public function shortDateRangeLabel(): string
    {
        return self::shortDateRange($this->tanggal_mulai, $this->tanggal_selesai);
    }

    /**
     * "monthFormat" F menulis nama bulan lengkap.
     */
    public static function shortDateRange(CarbonInterface $start, CarbonInterface $end, string $monthFormat = 'M'): string
    {
        $endLabel = self::shortDate($end, "j {$monthFormat} Y");

        return match (true) {
            $start->isSameDay($end) => $endLabel,
            $start->isSameMonth($end) => "{$start->day} sampai {$endLabel}",
            $start->isSameYear($end) => self::shortDate($start, "j {$monthFormat}")." sampai {$endLabel}",
            default => self::shortDate($start, "j {$monthFormat} Y")." sampai {$endLabel}",
        };
    }

    /**
     * Tanggal berbahasa Indonesia, misalnya "26 Agu 2027". Carbon menyingkat Agustus menjadi "Agt".
     */
    public static function shortDate(CarbonInterface $date, string $format = 'j M Y'): string
    {
        return str_replace('Agt', 'Agu', $date->locale('id')->translatedFormat($format));
    }

    /**
     * Nama event untuk x-title dengan kata terakhir diapit bintang (huruf serif).
     * Bintang dari pengguna diganti agar tidak dianggap penanda.
     */
    public function titleText(): string
    {
        return preg_replace('/\s\K\S+$/u', '*$0*', trim(str_replace('*', '∗', $this->nama_event)));
    }

    /**
     * Event terlaksana jika tanggal selesainya sudah lewat menurut WIB.
     */
    public function isCompleted(): bool
    {
        return $this->tanggal_selesai->toDateString() < now('Asia/Jakarta')->toDateString();
    }

    public function hasApprovedPermit(): bool
    {
        return $this->permitApplications->contains('status_izin', PermitApplication::STATUS_APPROVED);
    }

    /**
     * Syarat yang belum terpenuhi untuk publikasi; kosong berarti boleh.
     *
     * @return array<int, string>
     */
    public function publicationBlockers(): array
    {
        if ($this->hasApprovedPermit()) {
            return [];
        }

        $latestPermit = $this->latestPermit();
        $currentState = $latestPermit === null
            ? 'Penyelenggara belum mengajukan izin untuk event ini.'
            : "Status izin {$latestPermit->nomor_pengajuan} saat ini: ".PermitApplication::STATUS_LABELS[$latestPermit->status_izin].'.';

        return ["Event belum dapat dipublikasikan karena izinnya belum disetujui. {$currentState}"];
    }

    public function scopePubliclyVisible(Builder $query): void
    {
        $query->whereIn('status_event', self::PUBLIC_STATUSES);
    }

    public function scopeCompleted(Builder $query): void
    {
        $query->whereDate('tanggal_selesai', '<', now('Asia/Jakarta')->toDateString());
    }

    /**
     * Yang belum selesai lebih dulu, lalu menurut tanggal mulai.
     */
    public function scopeUpcomingFirst(Builder $query): void
    {
        $query->orderByRaw('CASE WHEN tanggal_selesai >= ? THEN 0 ELSE 1 END', [now('Asia/Jakarta')->toDateString()])
            ->orderBy('tanggal_mulai')
            ->orderBy('id_event');
    }

    /**
     * Event yang rentang tanggalnya beririsan dengan rentang yang diberikan.
     * Batas null berarti tidak dibatasi.
     */
    public function scopeBetweenDates(Builder $query, ?CarbonInterface $from, ?CarbonInterface $until): void
    {
        $query->when($until, fn (Builder $query) => $query->whereDate('tanggal_mulai', '<=', $until->toDateString()))
            ->when($from, fn (Builder $query) => $query->whereDate('tanggal_selesai', '>=', $from->toDateString()));
    }

    /**
     * Setiap kata harus ada di nama atau deskripsi, tanpa membedakan huruf besar.
     * Karakter % dan _ dari pengguna dicari apa adanya.
     */
    public function scopeMatchingKeywords(Builder $query, string $keywords): void
    {
        foreach (array_unique(explode(' ', Str::lower($keywords))) as $word) {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $word).'%';

            $query->whereRaw(
                "(LOWER(nama_event) LIKE ? ESCAPE '!' OR LOWER(deskripsi) LIKE ? ESCAPE '!')",
                [$pattern, $pattern],
            );
        }
    }

    public function conflictsWith(self $other): bool
    {
        return ! $this->is($other)
            && $this->id_lokasi === $other->id_lokasi
            && ! in_array($this->status_event, self::STATUSES_WITHOUT_CONFLICT, true)
            && ! in_array($other->status_event, self::STATUSES_WITHOUT_CONFLICT, true)
            && $this->tanggal_mulai->lte($other->tanggal_selesai)
            && $other->tanggal_mulai->lte($this->tanggal_selesai)
            && $this->overlapsDailyHoursOf($other);
    }

    /**
     * Bentrok yang seluruh tanggal irisannya sudah lewat tidak lagi ditandai di halaman staf.
     */
    public function hasUpcomingConflictWith(self $other): bool
    {
        return $this->tanggal_selesai->min($other->tanggal_selesai)->toDateString() >= now('Asia/Jakarta')->toDateString();
    }

    /**
     * @return Collection<int, self>
     */
    public function conflicts(): Collection
    {
        return self::conflictsFor(new Collection([$this]))->get($this->id_event, new Collection);
    }

    /**
     * ID event dari $events yang bentrok dengan event lain.
     *
     * @param  Collection<int, self>  $events
     * @return array<int, int>
     */
    public static function conflictingIds(Collection $events): array
    {
        return self::conflictsFor($events)->keys()->all();
    }

    /**
     * Event yang bentrok dengan tiap event di $events, dikelompokkan per
     * id_event. Pembandingnya semua event di database, bukan hanya $events.
     * Event tanpa bentrok tidak ada di hasil.
     *
     * @param  SupportCollection<int, self>  $events
     * @return SupportCollection<int, Collection<int, self>>
     */
    public static function conflictsFor(SupportCollection $events): SupportCollection
    {
        if ($events->isEmpty()) {
            return new SupportCollection;
        }

        $candidatesByLocation = self::query()
            ->with('organizer')
            ->whereIn('id_lokasi', $events->pluck('id_lokasi')->unique())
            ->betweenDates($events->min('tanggal_mulai'), $events->max('tanggal_selesai'))
            ->orderBy('tanggal_mulai')
            ->orderBy('id_event')
            ->get()
            ->groupBy('id_lokasi');

        return $events->toBase()
            ->mapWithKeys(fn (self $event): array => [
                $event->id_event => $candidatesByLocation
                    ->get($event->id_lokasi, new Collection)
                    ->filter(fn (self $other): bool => $event->conflictsWith($other))
                    ->values(),
            ])
            ->filter(fn (Collection $conflicts): bool => $conflicts->isNotEmpty());
    }

    /**
     * Pasangan bentrok dari event di $events, masing-masing satu kali, beserta
     * tanggal irisannya. Diurutkan dari irisan paling awal.
     *
     * @param  SupportCollection<int, self>  $events
     * @return SupportCollection<int, array{key: string, events: array<int, self>, location: Location, start: CarbonInterface, end: CarbonInterface}>
     */
    public static function conflictPairs(SupportCollection $events): SupportCollection
    {
        $eventsById = $events->keyBy('id_event');

        return self::conflictsFor($events)
            ->flatMap(fn (Collection $others, int $eventId): array => $others->map(function (self $other) use ($eventsById, $eventId): array {
                $event = $eventsById[$eventId];
                $pair = $event->id_event < $other->id_event ? [$event, $other] : [$other, $event];

                return [
                    'key' => "{$pair[0]->id_event}-{$pair[1]->id_event}",
                    'events' => $pair,
                    'location' => $event->location,
                    'start' => $event->tanggal_mulai->max($other->tanggal_mulai),
                    'end' => $event->tanggal_selesai->min($other->tanggal_selesai),
                ];
            })->all())
            ->unique('key')
            ->sortBy(fn (array $pair): string => $pair['start']->toDateString())
            ->values();
    }

    /**
     * Jam yang hanya bersentuhan (selesai 17:00, mulai 17:00) tidak beririsan.
     * Waktu selesai yang tidak lebih besar dari waktu mulai berarti melewati
     * tengah malam, sehingga dua event seperti itu selalu beririsan.
     */
    private function overlapsDailyHoursOf(self $other): bool
    {
        $startsBeforeOtherEnds = $this->waktu_mulai < $other->waktu_selesai;
        $otherStartsBeforeEnd = $other->waktu_mulai < $this->waktu_selesai;
        $overnightCount = (int) $this->runsPastMidnight() + (int) $other->runsPastMidnight();

        return match ($overnightCount) {
            0 => $startsBeforeOtherEnds && $otherStartsBeforeEnd,
            1 => $startsBeforeOtherEnds || $otherStartsBeforeEnd,
            default => true,
        };
    }

    private function runsPastMidnight(): bool
    {
        return $this->waktu_selesai <= $this->waktu_mulai;
    }

    /**
     * Event milik $user yang masih berjalan dan belum punya pengajuan izin,
     * kecuali pengajuan sebelumnya ditolak.
     */
    public function scopeEligibleForPermit(Builder $query, User $user): void
    {
        $query->whereRelation('organizer', 'id_user', $user->id_user)
            ->whereNotIn('status_event', [self::STATUS_CANCELLED, self::STATUS_ARCHIVED])
            ->whereDoesntHave('permitApplications', fn (Builder $query) => $query
                ->where('status_izin', '!=', PermitApplication::STATUS_REJECTED));
    }

    /**
     * Pengajuan izin yang membuat event ini tidak bisa diedit penyelenggara.
     */
    public function lockingPermit(): ?PermitApplication
    {
        return $this->permitApplications->first(
            fn (PermitApplication $permit): bool => in_array($permit->status_izin, PermitApplication::EVENT_LOCKING_STATUSES, true)
        );
    }

    public function permitApplications(): HasMany
    {
        return $this->hasMany(PermitApplication::class, 'id_event', 'id_event');
    }

    public function promotion(): HasOne
    {
        return $this->hasOne(EventPromotion::class, 'id_event', 'id_event');
    }

    /**
     * Materi promosi yang boleh dilihat publik.
     */
    public function livePromotion(): ?EventPromotion
    {
        return $this->promotion?->isLive() ? $this->promotion : null;
    }

    /**
     * Setiap event hanya memiliki satu data evaluasi.
     */
    public function evaluation(): HasOne
    {
        return $this->hasOne(EventEvaluation::class, 'id_event', 'id_event');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(EventCategory::class, 'id_kategori', 'id_kategori');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'id_lokasi', 'id_lokasi');
    }

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(Organizer::class, 'id_penyelenggara', 'id_penyelenggara');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id_user');
    }
}
