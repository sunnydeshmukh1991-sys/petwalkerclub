<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = ['name', 'phone', 'email', 'password', 'role', 'status', 'ban_reason', 'avatar', 'fcm_token', 'last_login_at'];

    protected $hidden = ['password', 'remember_token', 'fcm_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'rating_avg' => 'float',
        ];
    }

    public function isOwner(): bool { return $this->role === 'owner'; }
    public function isWalker(): bool { return $this->role === 'walker'; }
    public function isAdmin(): bool { return $this->role === 'admin'; }
    public function isBanned(): bool { return $this->status === 'banned'; }

    public function walkerProfile(): HasOne { return $this->hasOne(WalkerProfile::class); }
    public function pets(): HasMany { return $this->hasMany(Pet::class, 'owner_id'); }
    public function ownerBookings(): HasMany { return $this->hasMany(Booking::class, 'owner_id'); }
    public function walkerBookings(): HasMany { return $this->hasMany(Booking::class, 'walker_id'); }
    public function areas(): BelongsToMany { return $this->belongsToMany(Area::class, 'area_walker'); }
    public function petTypes(): BelongsToMany { return $this->belongsToMany(PetType::class, 'pet_type_walker'); }
    public function ratingsReceived(): HasMany { return $this->hasMany(Rating::class, 'to_user_id'); }
    public function appNotifications(): HasMany { return $this->hasMany(AppNotification::class); }

    public function displayName(): string
    {
        return $this->name ?: 'User '.substr((string) $this->phone, -4);
    }

    public function avatarUrl(): ?string
    {
        return $this->avatar ? asset('storage/'.$this->avatar) : null;
    }

    public function initials(): string
    {
        $n = trim($this->name ?? '');
        if ($n === '') return '🐾';
        $parts = preg_split('/\s+/', $n);
        return mb_strtoupper(mb_substr($parts[0], 0, 1).(isset($parts[1]) ? mb_substr($parts[1], 0, 1) : ''));
    }

    public function refreshRating(): void
    {
        $q = $this->ratingsReceived();
        $this->rating_count = $q->count();
        $this->rating_avg = round((float) $q->avg('stars'), 2);
        $this->saveQuietly();
    }

    public function scopeBookableWalkers($q)
    {
        return $q->where('role', 'walker')->where('status', 'active')
            ->whereHas('walkerProfile', fn ($p) => $p->where('kyc_status', 'approved'));
    }
}
