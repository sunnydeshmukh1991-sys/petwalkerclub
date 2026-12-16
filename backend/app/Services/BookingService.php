<?php

namespace App\Services;

use App\Models\Area;
use App\Models\Booking;
use App\Models\Pet;
use App\Models\PetType;
use App\Models\Rating;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class BookingService
{
    /** Walkers that can serve this area + pet type and are free in the time window. */
    public static function availableWalkers(int $areaId, int $petTypeId, Carbon $start, int $hours, bool $instant)
    {
        $end = $start->copy()->addHours($hours);
        $q = User::bookableWalkers()
            ->whereHas('areas', fn ($a) => $a->where('areas.id', $areaId))
            ->whereHas('petTypes', fn ($p) => $p->where('pet_types.id', $petTypeId))
            ->whereDoesntHave('walkerBookings', function ($b) use ($start, $end) {
                $b->whereIn('status', ['accepted', 'ongoing'])
                    ->where('start_at', '<', $end)
                    ->whereRaw(self::endExpr().' > ?', [$start]);
            })
            ->with('walkerProfile');
        if ($instant) {
            $q->whereHas('walkerProfile', fn ($p) => $p->where('is_online', true));
        }
        return $q->orderByDesc('rating_avg')->orderByDesc('rating_count');
    }

    protected static function endExpr(): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "datetime(start_at, '+' || hours || ' hours')"
            : 'DATE_ADD(start_at, INTERVAL hours HOUR)';
    }

    public static function create(User $owner, array $in): Booking
    {
        $pet = Pet::where('owner_id', $owner->id)->findOrFail($in['pet_id']);
        if (! $pet->hasVaccine()) throw new RuntimeException("Please upload {$pet->name}'s vaccination certificate before booking (Pets → Edit).");
        $area = Area::active()->findOrFail($in['area_id']);
        $type = PetType::findOrFail($pet->pet_type_id);
        $instant = $in['type'] === 'instant';
        $hours = (int) $in['hours'];

        $min = (int) Settings::num('min_hours') ?: 1;
        $max = (int) Settings::num('max_hours') ?: 8;
        if ($hours < $min || $hours > $max) throw new RuntimeException("Hours must be between $min and $max.");

        $tz = Settings::get('timezone', 'Asia/Kolkata');
        if ($instant) {
            $start = now()->addMinutes((int) Settings::num('instant_lead_minutes'));
        } else {
            $start = Carbon::parse($in['start_at'], $tz)->setTimezone(config('app.timezone'));
            if ($start->lt(now()->addMinutes(30))) throw new RuntimeException('Scheduled walks must start at least 30 minutes from now.');
            if ($start->gt(now()->addDays((int) Settings::num('schedule_days_ahead')))) throw new RuntimeException('That date is too far ahead.');
        }

        $preferred = null;
        if (! empty($in['walker_id'])) {
            $preferred = self::availableWalkers($area->id, $type->id, $start, $hours, $instant)->find($in['walker_id']);
            if (! $preferred) throw new RuntimeException('That walker is no longer available for this slot. Pick another or let us auto-assign.');
        }

        $q = Pricing::quote($area, $type, $start, $hours, $instant);

        return Booking::create([
            'code' => self::code(),
            'owner_id' => $owner->id,
            'preferred_walker_id' => $preferred?->id,
            'pet_id' => $pet->id,
            'pet_type_id' => $type->id,
            'area_id' => $area->id,
            'type' => $instant ? 'instant' : 'scheduled',
            'start_at' => $start,
            'hours' => $hours,
            'address' => $in['address'],
            'lat' => $in['lat'] ?? null,
            'lng' => $in['lng'] ?? null,
            'instructions' => $in['instructions'] ?? null,
            'hourly_rate' => $q['hourly_rate'],
            'surge_multiplier' => $q['surge_multiplier'],
            'subtotal' => $q['subtotal'],
            'tax' => $q['tax'],
            'total' => $q['total'],
            'platform_fee' => $q['platform_fee'],
            'walker_earning' => $q['walker_earning'],
            'status' => 'pending_payment',
            'payment_status' => 'unpaid',
            'start_otp' => (string) random_int(1000, 9999),
        ]);
    }

    protected static function code(): string
    {
        do { $c = 'PW'.Str::upper(Str::random(6)); } while (Booking::where('code', $c)->exists());
        return $c;
    }

    /** Called after payment is verified. Idempotent. */
    public static function markPaid(Booking $booking): void
    {
        $changed = DB::transaction(function () use ($booking) {
            $b = Booking::lockForUpdate()->find($booking->id);
            if ($b->payment_status === 'paid') return false;
            $b->payment_status = 'paid';
            if ($b->status === 'pending_payment') $b->status = 'searching';
            $b->save();
            $b->payments()->where('status', 'created')->latest()->first()?->update(['status' => 'paid']);
            return true;
        });
        if ($changed) {
            $booking->refresh();
            Notifier::notify($booking->owner, 'Payment received 🎉', "Booking {$booking->code} confirmed. We're finding your walker.", ['booking' => $booking->code, 'url' => route('owner.bookings.show', $booking)]);
            self::broadcast($booking);
        }
    }

    public static function broadcast(Booking $booking): void
    {
        $title = $booking->type === 'instant' ? '⚡ Instant walk request' : '📅 New walk request';
        $body = "{$booking->petType->emoji} {$booking->hours}h in {$booking->area->name}, earn ".Settings::money($booking->walker_earning);
        $data = ['booking' => $booking->code, 'url' => route('walker.requests')];
        if ($booking->preferred_walker_id) {
            Notifier::notify($booking->preferredWalker, $title, $body.' (you were picked!)', $data);
            return;
        }
        $walkers = self::availableWalkers($booking->area_id, $booking->pet_type_id, $booking->start_at, $booking->hours, $booking->type === 'instant')
            ->limit(50)->get()
            ->reject(fn ($w) => $booking->declinedBy()->where('users.id', $w->id)->exists());
        Notifier::many($walkers, $title, $body, $data);
    }

    /** Open requests a walker may accept. */
    public static function openRequestsFor(User $walker)
    {
        $areaIds = $walker->areas()->pluck('areas.id');
        $typeIds = $walker->petTypes()->pluck('pet_types.id');
        return Booking::where('status', 'searching')
            ->where('start_at', '>', now()->subMinutes(30))
            ->whereIn('area_id', $areaIds)
            ->whereIn('pet_type_id', $typeIds)
            ->where(fn ($q) => $q->whereNull('preferred_walker_id')->orWhere('preferred_walker_id', $walker->id))
            ->whereDoesntHave('declinedBy', fn ($q) => $q->where('users.id', $walker->id))
            ->with(['pet', 'petType', 'area'])
            ->orderBy('start_at');
    }

    public static function accept(Booking $booking, User $walker): Booking
    {
        if (! $walker->walkerProfile || $walker->walkerProfile->kyc_status !== 'approved') throw new RuntimeException('Your KYC is not approved yet.');
        if (! self::openRequestsFor($walker)->whereKey($booking->id)->exists()) throw new RuntimeException('This request is no longer available.');

        $clash = $walker->walkerBookings()->whereIn('status', ['accepted', 'ongoing'])
            ->where('start_at', '<', $booking->endAt())
            ->whereRaw(self::endExpr().' > ?', [$booking->start_at])->exists();
        if ($clash) throw new RuntimeException('You already have a walk at this time.');

        $won = Booking::whereKey($booking->id)->where('status', 'searching')->whereNull('walker_id')
            ->update(['walker_id' => $walker->id, 'status' => 'accepted', 'accepted_at' => now()]);
        if (! $won) throw new RuntimeException('Another walker just grabbed this one. Be quicker next time! 🏃');

        $booking->refresh();
        Notifier::notify($booking->owner, 'Walker assigned 🐕', $walker->displayName()." will walk {$booking->pet->name}. Share OTP {$booking->start_otp} at the start.", ['booking' => $booking->code, 'url' => route('owner.bookings.show', $booking)]);
        return $booking;
    }

    public static function decline(Booking $booking, User $walker): void
    {
        $booking->declinedBy()->syncWithoutDetaching([$walker->id]);
        if ($booking->preferred_walker_id === $walker->id && $booking->status === 'searching') {
            $booking->update(['preferred_walker_id' => null]);
            Notifier::notify($booking->owner, 'Finding another walker', "Your chosen walker couldn't make it, so we're asking others nearby.", ['booking' => $booking->code]);
            self::broadcast($booking->fresh());
        }
    }

    public static function start(Booking $booking, User $walker, string $otp): Booking
    {
        if ($booking->walker_id !== $walker->id || $booking->status !== 'accepted') throw new RuntimeException('This walk cannot be started.');
        if ($booking->start_at->copy()->subMinutes(30)->isFuture()) throw new RuntimeException('You can start up to 30 minutes before the scheduled time.');
        if (! hash_equals($booking->start_otp, trim($otp))) throw new RuntimeException('Wrong OTP. Ask the pet parent for the 4-digit code.');
        $booking->update(['status' => 'ongoing', 'started_at' => now()]);
        Notifier::notify($booking->owner, 'Walk started 🦮', "{$booking->pet->name}'s walk has started. Track it live!", ['booking' => $booking->code, 'url' => route('owner.bookings.show', $booking)]);
        return $booking;
    }

    public static function complete(Booking $booking, User $walker): Booking
    {
        if ($booking->walker_id !== $walker->id || $booking->status !== 'ongoing') throw new RuntimeException('This walk is not in progress.');
        $booking->update(['status' => 'completed', 'completed_at' => now()]);
        Notifier::notify($booking->owner, 'Walk complete ✅', "{$booking->pet->name} is back! Rate your walker.", ['booking' => $booking->code, 'url' => route('owner.bookings.show', $booking)]);
        return $booking;
    }

    /** Returns refund amount. */
    public static function cancel(Booking $booking, string $by, ?string $reason = null, ?float $refundOverride = null): float
    {
        if (! $booking->canCancel() && $by !== 'admin') throw new RuntimeException('This booking can no longer be cancelled.');
        if (in_array($booking->status, ['completed', 'cancelled'], true) && $refundOverride === null) throw new RuntimeException('Booking already closed.');

        $refund = 0.0;
        if ($booking->payment_status === 'paid') {
            if ($refundOverride !== null) {
                $refund = min($refundOverride, $booking->total);
            } elseif ($by === 'owner' && $booking->walker_id && now()->diffInHours($booking->start_at, false) < Settings::num('free_cancel_hours')) {
                $refund = round($booking->total * (1 - Settings::num('late_cancel_fee_pct') / 100), 2);
            } else {
                $refund = $booking->total;
            }
        }

        $refundId = null;
        if ($refund > 0) {
            $payment = $booking->payments()->where('status', 'paid')->latest()->first();
            if ($payment) {
                $refundId = Cashfree::refund($payment, $refund, 'Booking '.$booking->code.' cancelled');
                $payment->update(['status' => 'refunded', 'refund_id' => $refundId, 'meta' => array_merge($payment->meta ?? [], ['refund_amount' => $refund])]);
            }
        }

        $booking->update([
            'status' => 'cancelled', 'cancelled_at' => now(), 'cancelled_by' => $by, 'cancel_reason' => $reason,
            'payment_status' => $refund > 0 ? 'refunded' : $booking->payment_status,
        ]);

        $msg = "Booking {$booking->code} was cancelled".($refund > 0 ? '. Refund of '.Settings::money($refund).' started.' : '.');
        if ($by !== 'owner') Notifier::notify($booking->owner, 'Booking cancelled', $msg, ['booking' => $booking->code]);
        if ($booking->walker && $by !== 'walker') Notifier::notify($booking->walker, 'Booking cancelled', "Walk {$booking->code} was cancelled.", ['booking' => $booking->code]);
        return $refund;
    }

    /** Walker backs out of an accepted walk: goes back to the pool. */
    public static function release(Booking $booking, User $walker): void
    {
        if ($booking->walker_id !== $walker->id || $booking->status !== 'accepted') throw new RuntimeException('Cannot release this walk.');
        $booking->update(['walker_id' => null, 'preferred_walker_id' => null, 'status' => 'searching', 'accepted_at' => null]);
        $booking->declinedBy()->syncWithoutDetaching([$walker->id]);
        Notifier::notify($booking->owner, 'Finding a new walker', "Your walker had to cancel. We're finding someone else for {$booking->pet->name}.", ['booking' => $booking->code]);
        self::broadcast($booking->fresh());
    }

    public static function rate(Booking $booking, User $from, int $stars, ?string $comment): Rating
    {
        if (! $booking->canRate($from)) throw new RuntimeException('You cannot rate this booking.');
        $to = $from->id === $booking->owner_id ? $booking->walker : $booking->owner;
        $r = Rating::create(['booking_id' => $booking->id, 'from_user_id' => $from->id, 'to_user_id' => $to->id, 'stars' => max(1, min(5, $stars)), 'comment' => $comment]);
        $to->refreshRating();
        return $r;
    }

    /** Cron: cancel + refund paid bookings nobody accepted. */
    public static function expireStale(): int
    {
        $mins = (int) Settings::num('search_timeout_minutes') ?: 20;
        $n = 0;
        $stale = Booking::where('status', 'searching')->where(function ($q) use ($mins) {
            $q->where(fn ($i) => $i->where('type', 'instant')->where('updated_at', '<', now()->subMinutes($mins)))
              ->orWhere(fn ($s) => $s->where('type', 'scheduled')->where('start_at', '<', now()->addMinutes(15)));
        })->get();
        foreach ($stale as $b) {
            try { self::cancel($b, 'system', 'No walker available'); $n++; } catch (\Throwable $e) { report($e); }
        }
        // Drop unpaid bookings after 1 hour
        Booking::where('status', 'pending_payment')->where('created_at', '<', now()->subHour())
            ->update(['status' => 'cancelled', 'cancelled_at' => now(), 'cancelled_by' => 'system', 'cancel_reason' => 'Payment not completed']);
        return $n;
    }
}
