<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SurgeRule extends Model
{
    protected $fillable = ['name', 'area_id', 'days', 'start_time', 'end_time', 'date_from', 'date_to', 'instant_only', 'multiplier', 'is_active'];

    protected $casts = ['days' => 'array', 'instant_only' => 'boolean', 'is_active' => 'boolean', 'multiplier' => 'float', 'date_from' => 'date', 'date_to' => 'date'];

    public function area(): BelongsTo { return $this->belongsTo(Area::class); }

    public function matches(CarbonInterface $at, int $areaId, bool $instant): bool
    {
        if (! $this->is_active) return false;
        if ($this->area_id && $this->area_id !== $areaId) return false;
        if ($this->instant_only && ! $instant) return false;
        if ($this->date_from && $at->toDateString() < $this->date_from->toDateString()) return false;
        if ($this->date_to && $at->toDateString() > $this->date_to->toDateString()) return false;
        if (! empty($this->days) && ! in_array($at->dayOfWeek, array_map('intval', $this->days), true)) return false;
        if ($this->start_time && $this->end_time) {
            $t = $at->format('H:i:s');
            $s = strlen($this->start_time) === 5 ? $this->start_time.':00' : $this->start_time;
            $e = strlen($this->end_time) === 5 ? $this->end_time.':00' : $this->end_time;
            $in = $s <= $e ? ($t >= $s && $t < $e) : ($t >= $s || $t < $e); // overnight windows
            if (! $in) return false;
        }
        return true;
    }

    public function describeDays(): string
    {
        if (empty($this->days)) return 'Every day';
        $names = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
        return collect($this->days)->sort()->map(fn ($d) => $names[(int) $d] ?? '')->implode(', ');
    }
}
