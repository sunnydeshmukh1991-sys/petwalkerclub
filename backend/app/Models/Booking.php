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

    /** Typical minutes from payment to a walker accepting (last 30 walks), cached. */
    public static function typicalAcceptMinutes(): int
    {
        return (int) \Illuminate\Support\Facades\Cache::remember('pwc_accept_eta', 600, function () {
            $mins = static::whereNotNull('accepted_at')->latest('accepted_at')->limit(30)->with(['payments' => fn ($q) => $q->where('status', 'paid')])->get()
                ->map(function ($b) {
                    $paid = $b->payments->max('updated_at') ?? $b->created_at;
                    return max(0, $paid->diffInSeconds($b->accepted_at, false)) / 60;
                })->filter(fn ($m) => $m < 24 * 60)->sort()->values();
            if ($mins->count() < 3) return 5;
            return (int) max(1, ceil($mins[intdiv($mins->count(), 2)])); // median
        });
    }

    /** Estimated wait shown on the "Finding your walker" screen. */
    public function searchEstimate(): ?array
    {
        if ($this->status !== 'searching') return null;
        $timeout = (int) \App\Services\Settings::num('search_timeout_minutes') ?: 20;
        $deadline = $this->type === 'instant' ? $this->updated_at->copy()->addMinutes($timeout) : $this->start_at->copy()->subMinutes(15);
        $eta = min(static::typicalAcceptMinutes(), $this->type === 'instant' ? $timeout : 24 * 60);
        $arrive = (int) \App\Services\Settings::num('instant_lead_minutes') ?: 30;
        return [
            'eta_minutes' => $eta,
            'eta_label' => $eta >= 60 ? 'about '.round($eta / 60).' hour'.(round($eta / 60) > 1 ? 's' : '') : '~'.$eta.' min',
            'deadline' => $deadline->toIso8601String(),
            'deadline_label' => local_time($deadline, $deadline->isToday() ? 'h:i A' : 'd M, h:i A'),
            'seconds_left' => max(0, (int) now()->diffInSeconds($deadline, false)),
            'total_seconds' => max(60, (int) $this->updated_at->diffInSeconds($deadline, false)),
            'arrive_minutes' => $this->type === 'instant' ? $arrive : null,
        ];
    }

    public function canCancel(): bool { return in_array($this->status, ['pending_payment', 'searching', 'accepted'], true); }

    public function canRate(User $u): bool
    {
        if ($this->status !== 'completed') return false;
        if (! in_array($u->id, [$this->owner_id, $this->walker_id], true)) return false;
        return ! $this->ratings()->where('from_user_id', $u->id)->exists();
    }
}
