<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookingLocation extends Model
{
    public $timestamps = false;
    protected $guarded = ['id'];
    protected $casts = ['lat' => 'float', 'lng' => 'float', 'recorded_at' => 'datetime'];
}
