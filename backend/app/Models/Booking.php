<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    protected $guarded = ['id'];

    public function locations(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(BookingLocation::class); }

    protected $hidden = ['start_otp'];

    protected $casts = [
        'start_at' => 'datetime', 'accepted_at' => 'datetime', 'started_at' => 'datetime',
        'completed_at' => 'datetime', 'cancelled_at' => 'datetime', 'walker_paid_out' => 'boolean',
        'hourly_rate' => 'float', 'surge_multiplier' => 'float', 'subtotal' => 'float', 'tax' => 'float',
        'total' => 'float', 'platform_fee' => 'float', 'walker_earning' => 'float', 'lat' => 'float', 'lng' => 'float',
    ];

    public const STATUS_LABELS = [
        'pending_payment' => 'Awaiting payment',
        'searching' => 'Finding a walker',
        'accepted' => 'Walker assigned',
        'ongoing' => 'Walk in progress',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];

    public function owner(): BelongsTo { return $this->belongsTo(User::class, 'owner_id'); }
    public function walker(): BelongsTo { return $this->belongsTo(User::class, 'walker_id'); }
    public function preferredWalker(): BelongsTo { return $this->belongsTo(User::class, 'preferred_walker_id'); }
    public function pet(): BelongsTo { return $this->belongsTo(Pet::class); }
    public function petType(): BelongsTo { return $this->belongsTo(PetType::class); }
    public function area(): BelongsTo { return $this->belongsTo(Area::class); }
    public function payments(): HasMany { return $this->hasMany(Payment::class); }
    public function ratings(): HasMany { return $this->hasMany(Rating::class); }
    public function declinedBy(): BelongsToMany { return $this->belongsToMany(User::class, 'booking_declines'); }

    public function endAt() { return $this->start_at->copy()->addHours($this->hours); }

    public function statusLabel(): string { return self::STATUS_LABELS[$this->status] ?? $this->status; }

    public function isActive(): bool { return in_array($this->status, ['searching', 'accepted', 'ongoing'], true); }

    public function canCancel(): bool { return in_array($this->status, ['pending_payment', 'searching', 'accepted'], true); }

    public function canRate(User $u): bool
    {
        if ($this->status !== 'completed') return false;
        if (! in_array($u->id, [$this->owner_id, $this->walker_id], true)) return false;
        return ! $this->ratings()->where('from_user_id', $u->id)->exists();
    }
}
