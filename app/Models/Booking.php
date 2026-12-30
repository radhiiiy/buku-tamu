<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    use BelongsToBranch;

    public const STATUSES = [
        'menunggu' => 'Menunggu',
        'terkonfirmasi' => 'Terkonfirmasi',
        'hadir' => 'Sudah hadir',
        'ditolak' => 'Ditolak',
        'dibatalkan' => 'Dibatalkan',
    ];

    /** Status yang masih memegang jadwal penanggung jawab. */
    public const ACTIVE = ['menunggu', 'terkonfirmasi'];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'consented_at' => 'datetime',
        ];
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(Host::class);
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function getCodeAttribute(): string
    {
        return sprintf('BKG-%04d', $this->id);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    /** "09.00–10.00 WIB" */
    public function getTimeRangeAttribute(): string
    {
        return $this->starts_at->format('H.i').'–'.$this->ends_at->format('H.i').' WIB';
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->whereIn('status', self::ACTIVE);
    }

    /** Jadwal dari awal hari ini ke depan yang masih aktif. */
    public function scopeUpcoming(Builder $q): Builder
    {
        return $q->active()->where('starts_at', '>=', today()->startOfDay());
    }

    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $q;
        }

        return $q->where(function (Builder $w) use ($term) {
            $like = '%'.$term.'%';
            $w->where('guest_name', 'like', $like)->orWhere('guest_company', 'like', $like);
            if (preg_match('/^#?(?:BKG-)?0*(\d+)$/i', $term, $m)) {
                $w->orWhere('id', (int) $m[1]);
            }
        });
    }
}
