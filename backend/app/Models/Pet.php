<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pet extends Model
{
    protected $fillable = ['owner_id', 'pet_type_id', 'name', 'breed', 'size', 'age', 'notes', 'photo'];

    public function owner(): BelongsTo { return $this->belongsTo(User::class, 'owner_id'); }
    public function petType(): BelongsTo { return $this->belongsTo(PetType::class); }

    public function hasActiveBookings(): bool
    {
        return Booking::where('pet_id', $this->id)->whereIn('status', ['pending_payment', 'searching', 'accepted', 'ongoing'])->exists();
    }

    public function photoUrl(): ?string { return $this->photo ? asset('storage/'.$this->photo) : null; }
}
