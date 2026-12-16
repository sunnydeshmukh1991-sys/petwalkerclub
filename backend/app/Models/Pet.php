<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pet extends Model
{
    protected $fillable = ['owner_id', 'pet_type_id', 'name', 'breed', 'size', 'age', 'notes', 'photo', 'vaccine_certificate', 'vaccine_uploaded_at'];

    protected $casts = ['vaccine_uploaded_at' => 'datetime'];

    public const VACCINE_RULE = 'file|mimes:jpg,jpeg,png,webp,heic,pdf|max:6144';

    public function owner(): BelongsTo { return $this->belongsTo(User::class, 'owner_id'); }
    public function petType(): BelongsTo { return $this->belongsTo(PetType::class); }

    public function hasActiveBookings(): bool
    {
        return Booking::where('pet_id', $this->id)->whereIn('status', ['pending_payment', 'searching', 'accepted', 'ongoing'])->exists();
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
