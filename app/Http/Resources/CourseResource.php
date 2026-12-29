<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CourseResource extends JsonResource
{
    public function jsonOptions(): int
    {
        return JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->course_id,
            'course_id' => $this->course_id,
            'course_category_id' => $this->course_category_id,
            'course_code' => $this->course_code,
            'course_name' => $this->course_name,
            'prerequisite_ids' => $this->prerequisites->pluck('course_id'),
            'level' => $this->level,
            'approval_status' => $this->approval_status,
            'archived' => $this->isArchived(),
            'title' => $this->course_name,
            'description' => $this->description,
            'thumbnail_url' => $this->thumbnail_url ?: $this->defaultThumbnail(),
            'image_url' => $this->thumbnail_url ?: $this->defaultThumbnail(),
            'visibility' => $this->visibility,
            'course_type' => $this->course_type,
            'requirements' => $this->requirements,
            'outcomes' => $this->outcomes,
            'price' => (float) $this->price,
            'is_sequential' => (bool) $this->is_sequential,
            'in_app_purchase' => (bool) $this->in_app_purchase,
            'access_days' => $this->access_days,
            'drip_content' => (bool) $this->drip_content,
            'meta_keywords' => $this->meta_keywords,
            'meta_description' => $this->meta_description,
            'category' => new CourseCategoryResource($this->whenLoaded('category')),
            'teacher' => $this->teacherName(),
            'teacher_kh' => $this->teacherName(khmer: true),
            'lessonsCount' => $this->relationLoaded('lessons') ? $this->lessons->where('visibility','visible')->count() : $this->lessons()->where('visibility','visible')->count(),
            'duration' => ($this->relationLoaded('lessons') ? $this->lessons->where('visibility','visible')->sum('duration_minutes') : $this->lessons()->where('visibility','visible')->sum('duration_minutes')) * 60,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }

    /** First assigned teacher (Latin name preferred), or null when none is assigned. */
    private function teacherName(bool $khmer = false): ?string
    {
        $t = $this->relationLoaded('teachers') ? $this->teachers->first() : $this->teachers()->first();
        if (! $t) {
            return null;
        }
        $kh = trim(($t->first_name ?? '').' '.($t->last_name ?? ''));
        $latin = trim(($t->first_name_latin ?? '').' '.($t->last_name_latin ?? ''));

        return $khmer ? ($kh ?: $latin) : ($latin ?: $kh);
    }

    private function defaultThumbnail(): string
    {
        $code = strtolower($this->course_code ?? '');
        $name = strtolower($this->course_name ?? '');

        if (str_contains($name, 'flutter') || str_contains($name, 'mobile') || str_contains($code, '102')) {
            return 'https://images.unsplash.com/photo-1551650975-87deedd944c3?w=800';
        }
        if (str_contains($name, 'cloud') || str_contains($name, 'devops') || str_contains($name, 'docker') || str_contains($code, '107')) {
            return 'https://images.unsplash.com/photo-1607799279861-4dd421887fb3?w=800';
        }
        if (str_contains($name, 'ai') || str_contains($name, 'data') || str_contains($name, 'machine') || str_contains($code, '104')) {
            return 'https://images.unsplash.com/photo-1555949963-aa79dcee981c?w=800';
        }
        if (str_contains($name, 'web') || str_contains($name, 'laravel') || str_contains($name, 'vue') || str_contains($code, '101')) {
            return 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?w=800';
        }
        return 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=800';
    }
}
