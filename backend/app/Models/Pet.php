<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pet extends Model
{
    protected $fillable = ['owner_id', 'pet_type_id', 'name', 'breed', 'size', 'age', 'age_months', 'notes', 'photo', 'vaccine_certificate', 'vaccine_uploaded_at'];

    protected $casts = ['vaccine_uploaded_at' => 'datetime'];

    public const VACCINE_RULE = 'file|mimes:jpg,jpeg,png,webp,heic,pdf|max:6144';

    public function owner(): BelongsTo { return $this->belongsTo(User::class, 'owner_id'); }
    public function petType(): BelongsTo { return $this->belongsTo(PetType::class); }

    public function hasActiveBookings(): bool
    {
        return Booking::where('pet_id', $this->id)->whereIn('status', ['pending_payment', 'searching', 'accepted', 'ongoing'])->exists();
    }

    public const AGE_RULES = [
        'age' => 'nullable|integer|min:0|max:30',
        'age_months' => 'nullable|integer|min:0|max:11',
    ];

    /** "8 months", "1 year", "2 years 3 months" (null when no age given). */
    public function ageLabel(): ?string
    {
        $y = (int) ($this->age ?? 0);
        $m = (int) ($this->age_months ?? 0);
        if ($this->age === null && $this->age_months === null) return null;
        if ($y === 0 && $m === 0) return 'Under 1 month';
        $parts = [];
        if ($y) $parts[] = $y.' '.($y === 1 ? 'year' : 'years');
        if ($m) $parts[] = $m.' '.($m === 1 ? 'month' : 'months');
        return implode(' ', $parts);
    }

    public function hasVaccine(): bool { return (bool) $this->vaccine_certificate; }

    /** Stores the certificate on the private disk (never publicly reachable). */
    public function storeVaccine(\Illuminate\Http\UploadedFile $file): void
    {
        if ($this->vaccine_certificate) \Illuminate\Support\Facades\Storage::disk('local')->delete($this->vaccine_certificate);
        $this->forceFill(['vaccine_certificate' => $file->store('vaccines', 'local'), 'vaccine_uploaded_at' => now()])->save();
    }

    public function photoUrl(): ?string { return $this->photo ? asset('storage/'.$this->photo) : null; }
}
