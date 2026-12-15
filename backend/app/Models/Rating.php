<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Rating extends Model
{
    protected $fillable = ['booking_id', 'from_user_id', 'to_user_id', 'stars', 'comment'];

    public function booking(): BelongsTo { return $this->belongsTo(Booking::class); }
    public function from(): BelongsTo { return $this->belongsTo(User::class, 'from_user_id'); }
    public function to(): BelongsTo { return $this->belongsTo(User::class, 'to_user_id'); }
}
