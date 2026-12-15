<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Area extends Model
{
    protected $fillable = ['name', 'city', 'pincode', 'lat', 'lng', 'radius_km', 'hourly_rate', 'is_active'];

    protected $casts = ['is_active' => 'boolean', 'lat' => 'float', 'lng' => 'float', 'radius_km' => 'float', 'hourly_rate' => 'float'];

    public function walkers(): BelongsToMany { return $this->belongsToMany(User::class, 'area_walker'); }

    public function bookings(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(Booking::class); }

    public function label(): string { return $this->name.', '.$this->city; }

    public function scopeActive($q) { return $q->where('is_active', true); }
}
