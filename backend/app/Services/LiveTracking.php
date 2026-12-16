<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingLocation;
use App\Models\User;
use Illuminate\Support\Carbon;

/** Live walker tracking: plain HTTP polling, so it works on shared cPanel hosting. */
class LiveTracking
{
    /** Seconds the owner screen waits between polls. */
    public const POLL_SECONDS = 5;

    public static function rules(): array
    {
        return [
            'lat' => 'required_without:points|numeric|between:-90,90',
            'lng' => 'required_without:points|numeric|between:-180,180',
            'accuracy' => 'nullable|numeric|min:0',
            'points' => 'nullable|array|max:200',
            'points.*.lat' => 'required|numeric|between:-90,90',
            'points.*.lng' => 'required|numeric|between:-180,180',
            'points.*.accuracy' => 'nullable|numeric|min:0',
            'points.*.at' => 'nullable|integer',
        ];
    }

    /** Saves one or more GPS fixes from a walker. Returns how many route points were stored. */
    public static function record(User $walker, array $d): int
    {
        $points = $d['points'] ?? [['lat' => $d['lat'], 'lng' => $d['lng'], 'accuracy' => $d['accuracy'] ?? null]];
        $last = end($points);
        $walker->walkerProfile?->update(['lat' => $last['lat'], 'lng' => $last['lng'], 'location_at' => now()]);

        $booking = $walker->walkerBookings()->where('status', 'ongoing')->latest('started_at')->first();
        if (! $booking) return 0;

        $prev = BookingLocation::where('booking_id', $booking->id)->latest('id')->first();
        $added = 0;
        $dist = 0;
        foreach ($points as $p) {
            $acc = isset($p['accuracy']) ? (int) round($p['accuracy']) : null;
            if ($acc !== null && $acc > 80) continue; // too fuzzy for the route line
            $at = isset($p['at']) ? Carbon::createFromTimestampMs($p['at']) : now();
            if ($at->gt(now()->addMinute()) || ($booking->started_at && $at->lt($booking->started_at))) $at = now();
            if ($prev) {
                $m = self::meters($prev->lat, $prev->lng, (float) $p['lat'], (float) $p['lng']);
                $secs = abs($at->diffInSeconds($prev->recorded_at));
                if ($m < 8 && $secs < 30) continue;               // standing still: skip
                if ($secs > 0 && $m / $secs > 15) continue;       // > 54 km/h: GPS jump, skip
                $dist += $m;
            }
            $prev = BookingLocation::create(['booking_id' => $booking->id, 'lat' => $p['lat'], 'lng' => $p['lng'], 'accuracy' => $acc, 'recorded_at' => $at]);
            $added++;
        }
        if ($dist > 0) $booking->increment('distance_m', (int) round($dist));
        return $added;
    }

    /** What the owner's live map needs. Pass the last point id you have to get only new points. */
    public static function payload(Booking $booking, int $after = 0): array
    {
        $p = $booking->walker?->walkerProfile;
        $sharing = in_array($booking->status, ['accepted', 'ongoing'], true);
        $trail = in_array($booking->status, ['ongoing', 'completed'], true)
            ? BookingLocation::where('booking_id', $booking->id)->where('id', '>', $after)->orderBy('id')->limit(2000)->get(['id', 'lat', 'lng'])
            : collect();

        return [
            'status' => $booking->status,
            'label' => $booking->statusLabel(),
            'poll_seconds' => self::POLL_SECONDS,
            'walker' => $booking->walker ? [
                'name' => $booking->walker->displayName(),
                'lat' => $sharing ? $p?->lat : null,
                'lng' => $sharing ? $p?->lng : null,
                'at' => $sharing ? $p?->location_at?->diffForHumans() : null,
                'seconds_ago' => $sharing && $p?->location_at ? (int) abs(now()->diffInSeconds($p->location_at)) : null,
            ] : null,
            'distance_km' => round($booking->distance_m / 1000, 2),
            'points' => $trail->map(fn ($l) => ['id' => $l->id, 'lat' => $l->lat, 'lng' => $l->lng])->values(),
            'last_id' => $trail->last()?->id ?? $after,
        ];
    }

    public static function meters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        return 2 * $r * asin(min(1, sqrt($a)));
    }

    /** Old route points are not needed forever. */
    public static function prune(int $days = 90): int
    {
        return BookingLocation::where('recorded_at', '<', now()->subDays($days))->delete();
    }
}
