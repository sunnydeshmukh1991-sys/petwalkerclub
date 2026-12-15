<?php

namespace App\Services;

use App\Models\Area;
use App\Models\PetType;
use App\Models\SurgeRule;
use Carbon\CarbonInterface;

class Pricing
{
    /**
     * @return array{hourly_rate: float, surge_multiplier: float, surge_names: array, subtotal: float, tax: float, total: float, platform_fee: float, walker_earning: float, hours: int}
     */
    public static function quote(Area $area, PetType $type, CarbonInterface $startAt, int $hours, bool $instant): array
    {
        $base = $area->hourly_rate ?: Settings::num('default_hourly_rate');
        $rate = round($base + $type->extra_per_hour, 2);

        $localStart = $startAt->copy()->setTimezone(Settings::get('timezone', 'Asia/Kolkata'));
        $multiplier = 1.0;
        $names = [];
        foreach (SurgeRule::where('is_active', true)->get() as $rule) {
            if ($rule->matches($localStart, $area->id, $instant) && $rule->multiplier > $multiplier) {
                $multiplier = $rule->multiplier; // highest matching rule wins (no stacking)
                $names = [$rule->name];
            }
        }

        $subtotal = round($rate * $hours * $multiplier, 2);
        $tax = round($subtotal * Settings::num('tax_pct') / 100, 2);
        $total = round($subtotal + $tax, 2);
        $fee = round($subtotal * Settings::num('platform_commission_pct') / 100, 2);

        return [
            'hours' => $hours,
            'hourly_rate' => $rate,
            'surge_multiplier' => $multiplier,
            'surge_names' => $names,
            'subtotal' => $subtotal,
            'tax' => $tax,
            'total' => $total,
            'platform_fee' => $fee,
            'walker_earning' => round($subtotal - $fee, 2),
        ];
    }
}
