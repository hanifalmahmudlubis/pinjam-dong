<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'asset_id', 'user_id', 'purpose', 'notes', 'destination', 'attendees', 'quantity', 'starts_at', 'ends_at',
    'status', 'decided_by', 'decided_at', 'decision_note', 'checked_out_at', 'returned_at', 'overdue_notified_at',
])]
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    protected $attributes = ['quantity' => 1];

    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'asset_id' => 'integer',
            'user_id' => 'integer',
            'attendees' => 'integer',
            'quantity' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'decided_at' => 'datetime',
            'checked_out_at' => 'datetime',
            'returned_at' => 'datetime',
            'overdue_notified_at' => 'datetime',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(BookingLog::class)->orderBy('id');
    }

    public function scopeBlocking(Builder $query): void
    {
        $query->whereIn('status', BookingStatus::blocking());
    }

    /** Beririsan dengan rentang waktu, tanpa memperhitungkan jeda. */
    public function scopeBetween(Builder $query, \DateTimeInterface $from, \DateTimeInterface $to): void
    {
        $query->where('starts_at', '<', $to)->where('ends_at', '>', $from);
    }

    public function isOverdue(): bool
    {
        return $this->status === BookingStatus::CheckedOut && $this->ends_at->isPast();
    }

    /** Misalnya "5 Jan pukul 09.00–11.00". */
    public function slotLabel(): string
    {
        [$from, $to] = [$this->starts_at, $this->ends_at];

        return $from->isSameDay($to)
            ? $from->translatedFormat('j M').' pukul '.$from->format('H.i').'–'.$to->format('H.i')
            : $from->translatedFormat('j M H.i').' sampai '.$to->translatedFormat('j M H.i');
    }
}
