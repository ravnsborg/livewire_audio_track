<?php

namespace App\Models;

use Database\Factories\DispatchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use LogicException;

#[Fillable(['driver_id', 'client_location_id', 'kit_id', 'status', 'queue_position', 'delivery_datetime'])]
#[Hidden(['token'])]
class Dispatch extends Model
{
    public const STATUSES = [
        'staged' => 'Staged',
        'in_transit' => 'In Transit',
        'delivered' => 'Delivered',
        'completed' => 'Completed',
    ];

    /** @use HasFactory<DispatchFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(static function (Dispatch $dispatch): void {
            if (blank($dispatch->token)) {
                $dispatch->token = Str::random(64);
            }
        });

        static::updated(static function (Dispatch $dispatch): void {
            if (! $dispatch->wasChanged('status')) {
                return;
            }

            $previousStatus = $dispatch->getPrevious()['status'] ?? null;

            if (! is_string($previousStatus)) {
                throw new LogicException('A dispatch status change must have a previous status.');
            }

            $dispatch->statusHistories()->create([
                'previous_status' => $previousStatus,
                'new_status' => $dispatch->status,
                'changed_by_user_id' => Auth::id(),
                'changed_at' => now(),
            ]);
        });
    }

    /** @return HasMany<DispatchStatusHistory, $this> */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(DispatchStatusHistory::class);
    }

    /** @return BelongsTo<Driver, $this> */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    /** @return BelongsTo<ClientLocation, $this> */
    public function clientLocation(): BelongsTo
    {
        return $this->belongsTo(ClientLocation::class);
    }

    /** @return BelongsTo<Kit, $this> */
    public function kit(): BelongsTo
    {
        return $this->belongsTo(Kit::class);
    }

    protected function casts(): array
    {
        return [
            'queue_position' => 'integer',
            'delivery_datetime' => 'datetime',
        ];
    }
}
