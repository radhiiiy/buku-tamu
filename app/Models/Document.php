<?php

namespace App\Models;

use Database\Factories\DocumentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Document extends Model
{
    use BelongsToBranch;

    /** @use HasFactory<DocumentFactory> */
    use HasFactory;

    public const DIRECTIONS = ['masuk' => 'Dokumen masuk', 'keluar' => 'Dokumen keluar'];

    public const STATUSES = [
        'diterima' => 'Diterima resepsionis',
        'diserahkan' => 'Sudah diserahkan',
        'diproses' => 'Menunggu dikirim',
        'terkirim' => 'Sudah dikirim',
    ];

    /** Status awal dan status selesai untuk tiap arah. */
    public const FLOW = [
        'masuk' => ['diterima', 'diserahkan'],
        'keluar' => ['diproses', 'terkirim'],
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'logged_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(Host::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getCodeAttribute(): string
    {
        return sprintf('%s-%04d', $this->direction === 'masuk' ? 'DM' : 'DK', $this->id);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function isCompleted(): bool
    {
        return $this->status === self::FLOW[$this->direction][1];
    }

    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $q;
        }

        return $q->where(function (Builder $w) use ($term) {
            $like = '%'.$term.'%';
            $w->where('subject', 'like', $like)->orWhere('number', 'like', $like)
                ->orWhere('sender', 'like', $like)->orWhere('recipient', 'like', $like);
            if (preg_match('/^D[MK]-0*(\d+)$/i', $term, $m)) {
                $w->orWhere('id', (int) $m[1]);
            }
        });
    }
}
