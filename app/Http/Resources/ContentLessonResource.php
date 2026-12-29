<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class ContentLessonResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $data = $this->fullArray();

        // Catalogue outline for people who may not study the course: no content.
        if ($this->resource->getAttribute('outline_only')) {
            foreach (['body', 'content', 'videoUrl', 'video_url', 'file_url', 'external_url', 'metadata', 'max_score', 'passing_score'] as $key) {
                $data[$key] = null;
            }
            $data['isLocked'] = true;
        }

        return $data;
    }

    private function fullArray(): array
    {
        $metadata = $this->metadata ?? [];
        unset($metadata['quiz']);
        $signed = fn ($slot) => URL::temporarySignedRoute('api.lessons.download', now()->addMinutes(15), [
            'lesson' => $this->content_lesson_id, 'slot' => $slot,
        ]);
        foreach ($metadata['attachments'] ?? [] as $index => $attachment) {
            if (!empty($attachment['path']) && ($attachment['downloadable'] ?? true)) {
                $metadata['attachments'][$index]['url'] = $signed($index);
            }
        }
        foreach (array_keys($metadata['attachments'] ?? []) as $index) unset($metadata['attachments'][$index]['path']);
        $uploadPath = data_get($metadata, 'video.upload_path');
        if ($uploadPath) {
            data_forget($metadata, 'video.upload_path');
            data_set($metadata, 'video.stream_url', URL::temporarySignedRoute(
                'api.lessons.video', now()->addHours(2), ['lesson' => $this->content_lesson_id]
            ));
        }
        $videoUrl = $uploadPath
            ? data_get($metadata, 'video.stream_url')
            : $this->absoluteUrl($this->video_url);
        $documentPath = data_get($metadata, 'document.path') ?: $this->file_path;
        $documentUrl = $documentPath
            ? $signed('document')
            : null;

        data_forget($metadata, 'document.path');
        return [
            'id' => $this->content_lesson_id,
            'content_lesson_id' => $this->content_lesson_id,
            'course_id' => $this->course_id,
            'course_module_id' => $this->course_module_id,
            'module_number' => $this->module_number,
            'moduleTitle' => $this->module_title ?: ('Module ' . $this->module_number),
            'module_title' => $this->module_title,
            'title' => $this->title,
            'slug' => $this->slug,
            'contentType' => $this->content_type,
            'content_type' => $this->content_type,
            'summary' => $this->summary,
            'body' => $this->body,
            'content' => $this->body,
            'videoUrl' => $videoUrl,
            'video_url' => $videoUrl,
            'file_url' => $documentUrl,
            'external_url' => $this->absoluteUrl($this->external_url),
            'duration' => $this->duration_minutes ? ($this->duration_minutes . 'm') : null,
            'duration_minutes' => $this->duration_minutes,
            'position' => $this->position,
            'isCompleted' => false,
            'isLocked' => false,
            'visibility' => $this->visibility,
            'is_published' => (bool) $this->is_published,
            'max_score' => $this->max_score,
            'passing_score' => $this->passing_score,
            'metadata' => $metadata,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }

    /** Videos stored on this server are saved as "/api/media/{id}/file"; make them absolute for the app. */
    private function absoluteUrl(?string $value): ?string
    {
        return $value && str_starts_with($value, '/') ? url($value) : $value;
    }
}
