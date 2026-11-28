<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class TeamMember extends Model
{
    protected $fillable = [
        'name', 'role', 'member_type', 'bio', 'specialties', 'image_path', 'image_url', 'sort_order', 'is_active',
    ];

    protected function casts(): array
    {
        return ['specialties' => 'array', 'is_active' => 'boolean'];
    }

    protected function photoUrl(): Attribute
    {
        return Attribute::get(fn () => $this->image_path
            ? url('/storage/'.ltrim($this->image_path, '/'))
            : ($this->image_url ?: asset('images/placeholder/doctor.jpg')));
    }

    public function getImageAttribute(): string
    {
        return $this->photo_url;
    }
}
