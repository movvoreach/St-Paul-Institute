<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class MediaAsset extends Model
{
    use HasFactory;

    protected $table = 'media_assets';

    protected $fillable = [
        'title',
        'title_kh',
        'type',
        'file_url',
        'file_path',
        'thumbnail_url',
        'thumbnail_path',
        'duration_seconds',
        'file_size_bytes',
        'mime_type',
        'course_id',
        'event_id',
        'category',
        'description',
        'author_name',
        'uploaded_by',
        'views_count',
        'likes_count',
        'is_featured',
    ];

    protected $casts = [
        'is_featured' => 'boolean',
        'duration_seconds' => 'integer',
        'file_size_bytes' => 'integer',
        'views_count' => 'integer',
        'likes_count' => 'integer',
    ];

    protected $hidden = ['file_path', 'thumbnail_path'];

    protected $appends = ['is_uploaded'];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id', 'course_id');
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * Uploaded files are served through the API stream route (supports HTTP Range,
     * which iOS/macOS video players require). The URL is built from the current
     * request host so it works for 127.0.0.1, 10.0.2.2 (Android emulator) or a LAN IP.
     */
    public function getFileUrlAttribute(?string $value): string
    {
        if ($this->file_path) {
            return url("/api/media/{$this->id}/file");
        }

        return (string) $value;
    }

    public function getThumbnailUrlAttribute(?string $value): ?string
    {
        if ($this->thumbnail_path) {
            return url("/api/media/{$this->id}/thumbnail");
        }
        if ($value) {
            return $value;
        }

        // Photos can use themselves as a thumbnail; videos without a cover return null.
        return $this->type === 'photo' ? $this->file_url : null;
    }

    public function getIsUploadedAttribute(): bool
    {
        return (bool) $this->file_path;
    }

    protected static function booted(): void
    {
        // Remove stored files from disk when the record is deleted.
        static::deleted(function (MediaAsset $asset) {
            $disk = Storage::disk('public');
            foreach ([$asset->file_path, $asset->thumbnail_path] as $path) {
                if ($path && $disk->exists($path)) {
                    $disk->delete($path);
                }
            }
        });
    }
}
