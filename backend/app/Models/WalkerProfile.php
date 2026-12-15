<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WalkerProfile extends Model
{
    protected $fillable = ['user_id', 'bio', 'experience_years', 'gender', 'dob', 'address', 'id_type', 'id_number', 'id_front', 'id_back', 'selfie', 'upi_id', 'kyc_status', 'kyc_note', 'kyc_submitted_at', 'kyc_reviewed_at', 'is_online', 'lat', 'lng', 'location_at'];

    protected $casts = ['dob' => 'date', 'is_online' => 'boolean', 'kyc_submitted_at' => 'datetime', 'kyc_reviewed_at' => 'datetime', 'location_at' => 'datetime', 'lat' => 'float', 'lng' => 'float'];

    protected $hidden = ['id_number', 'id_front', 'id_back'];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    public function maskedId(): string
    {
        $n = (string) $this->id_number;
        return $n === '' ? '-' : str_repeat('•', max(0, strlen($n) - 4)).substr($n, -4);
    }
}
