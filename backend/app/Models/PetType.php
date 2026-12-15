<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PetType extends Model
{
    protected $fillable = ['name', 'emoji', 'extra_per_hour', 'is_active', 'sort'];

    protected $casts = ['is_active' => 'boolean', 'extra_per_hour' => 'float'];

    public function scopeActive($q) { return $q->where('is_active', true)->orderBy('sort')->orderBy('name'); }
}
