<?php

namespace App\Models;

use App\Enums\AssetType;
use App\Enums\UserRole;
use Database\Factories\AssetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'type', 'code', 'name', 'location', 'capacity', 'quantity', 'description', 'manager_id',
    'requires_approval', 'buffer_minutes', 'max_duration_hours', 'is_active',
])]
class Asset extends Model
{
    /** @use HasFactory<AssetFactory> */
    use HasFactory;

    protected $attributes = [
        'quantity' => 1,
        'requires_approval' => true,
        'buffer_minutes' => 0,
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'type' => AssetType::class,
            'capacity' => 'integer',
            'quantity' => 'integer',
            'manager_id' => 'integer',
            'requires_approval' => 'boolean',
            'buffer_minutes' => 'integer',
            'max_duration_hours' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** Aset yang keputusannya boleh diambil pengguna ini. Harus sejalan dengan User::manages(). */
    public function scopeManagedBy(Builder $query, User $user): void
    {
        match ($user->role) {
            UserRole::Admin => null,
            UserRole::Approver => $query->where(
                fn (Builder $q) => $q->whereNull('manager_id')->orWhere('manager_id', $user->id)
            ),
            UserRole::Employee => $query->whereRaw('1 = 0'),
        };
    }
}
