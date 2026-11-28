<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Event extends Model
{
    protected $fillable = [
        'event_code', 'title', 'title_kh', 'category', 'starts_at', 'ends_at', 'location', 'speaker',
        'description', 'agenda', 'cover_url', 'cover_path', 'capacity', 'base_attendees', 'is_featured', 'created_by',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'agenda' => 'array',
        'is_featured' => 'boolean',
    ];

    public function rsvps(): HasMany
    {
        return $this->hasMany(EventRsvp::class);
    }

    public function attendees(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'event_rsvps')->withTimestamps();
    }

    public function media(): HasMany
    {
        return $this->hasMany(MediaAsset::class)->latest();
    }

    /** Uploaded cover served through the API (works for emulator hosts); else external URL. */
    public function coverImageUrl(): ?string
    {
        return $this->cover_path ? url("/api/events/{$this->id}/cover") : $this->cover_url;
    }

    protected static function booted(): void
    {
        static::deleted(function (Event $e) {
            if ($e->cover_path) {
                Storage::disk('public')->delete($e->cover_path);
            }
        });
    }
}
