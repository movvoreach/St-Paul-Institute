<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Quiz;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CourseService
{
    public function getAll(): Collection
    {
        return Course::with(['category', 'department', 'teachers', 'lessons'])->latest('course_id')->get();
    }

    /**
     * Academic records that tie a course to students. A course that has any of
     * them is never deleted (only archived), so no history is lost.
     *
     * @return array<string,int> label => count, only the non-zero ones
     */
    public function historyCounts(Course $course): array
    {
        $id = $course->course_id;
        $counts = [
            'enrollments' => DB::table('enrollments')->where('course_id', $id)->count(),
            'attendance records' => DB::table('attendances')->where('course_id', $id)->count(),
            'homework' => DB::table('homeworks')->where('course_id', $id)->count(),
            'quizzes' => DB::table('quizzes')->where('course_id', $id)->count(),
            'lesson progress records' => DB::table('lesson_progress')->where('course_id', $id)->count(),
            'discussion posts' => DB::table('discussion_posts')->where('course_id', $id)->count(),
        ];

        return array_filter($counts);
    }

    public function archive(Course $course, ?\App\Models\User $by = null): void
    {
        if ($course->isArchived()) {
            return;
        }
        $course->forceFill(['archived_at' => now()])->save();
        \App\Models\AuditLog::record('course.archived', $course, "Archived {$course->course_code} {$course->course_name}", by: $by);
    }

    public function restore(Course $course, ?\App\Models\User $by = null): void
    {
        if (! $course->isArchived()) {
            return;
        }
        $course->forceFill(['archived_at' => null])->save();
        \App\Models\AuditLog::record('course.restored', $course, "Restored {$course->course_code} {$course->course_name}", by: $by);
    }

    /** Optional settings columns; only written when the caller sends them. */
    private const SETTINGS = [
        'course_type', 'requirements', 'outcomes', 'price', 'is_sequential', 'in_app_purchase',
        'visibility', 'access_days', 'drip_content', 'meta_keywords', 'meta_description',
    ];

    /** @param int|null $userId author of the quiz when $data['quiz'] is present */
    public function create(array $data, ?int $userId = null): Course
    {
        $thumbnailPath = $this->storeThumbnail($data['thumbnail'] ?? null);

        try {
            return DB::transaction(function () use ($data, $thumbnailPath, $userId) {
                $course = Course::create([
                    'course_category_id' => $data['course_category_id'],
                    'department_id' => $data['department_id'] ?? null,
                    'course_code' => $this->generateCode(),
                    'course_name' => $data['course_name'],
                    'description' => $data['description'] ?? null,
                    ...$this->settings($data),
                    ...($thumbnailPath ? ['thumbnail_url' => 'storage/'.$thumbnailPath] : []),
                ]);

                if (! empty($data['teacher_id'])) {
                    $course->teachers()->syncWithoutDetaching([$data['teacher_id']]);
                }

                if (! empty($data['quiz']['questions'])) {
                    $this->createQuiz($course, $data['quiz'], $userId);
                }

                return $course->refresh(); // pick up column defaults (course_type, price, ...)
            });
        } catch (\Throwable $e) {
            if ($thumbnailPath) {
                Storage::disk('public')->delete($thumbnailPath);
            }
            throw $e;
        }
    }

    public function update(Course $course, array $data): bool
    {
        $attributes = [
            'course_category_id' => $data['course_category_id'],
            'department_id' => $data['department_id'] ?? null,
            'course_name' => $data['course_name'],
            'description' => $data['description'] ?? null,
            ...$this->settings($data),
        ];

        $oldThumbnail = null;
        if ($newPath = $this->storeThumbnail($data['thumbnail'] ?? null)) {
            $oldThumbnail = $this->localThumbnailPath($course->getRawOriginal('thumbnail_url'));
            $attributes['thumbnail_url'] = 'storage/'.$newPath;
        }

        $updated = $course->update($attributes);

        if (! empty($data['teacher_id'])) {
            $course->teachers()->syncWithoutDetaching([$data['teacher_id']]);
        }
        if ($oldThumbnail) {
            Storage::disk('public')->delete($oldThumbnail);
        }

        return $updated;
    }

    public function delete(Course $course): bool
    {
        $thumbnail = $this->localThumbnailPath($course->getRawOriginal('thumbnail_url'));
        $deleted = $course->delete();
        if ($deleted && $thumbnail) {
            Storage::disk('public')->delete($thumbnail);
        }

        return $deleted;
    }

    private function createQuiz(Course $course, array $quiz, ?int $userId): Quiz
    {
        $model = Quiz::create([
            'course_id' => $course->course_id,
            'created_by' => $userId,
            'title' => $course->course_name,
            'description' => $course->description,
            'time_limit_minutes' => $quiz['time_limit_minutes'] ?? 10,
            'pass_percent' => $quiz['pass_percent'] ?? 60,
            'due_at' => $quiz['due_at'] ?? null,
        ]);

        foreach (array_values($quiz['questions']) as $i => $q) {
            $model->questions()->create([
                'question' => $q['question'],
                'options' => array_values($q['options']),
                'correct_index' => (int) $q['correct_index'],
                'explanation' => $q['explanation'] ?? null,
                'points' => $q['points'] ?? 1,
                'position' => $i,
            ]);
        }

        return $model;
    }

    private function settings(array $data): array
    {
        $settings = array_intersect_key($data, array_flip(self::SETTINGS));

        // Nullable form fields that map onto non-null columns fall back to the column default.
        foreach (['course_type' => 'course', 'price' => 0, 'visibility' => 'public'] as $key => $default) {
            if (array_key_exists($key, $settings) && $settings[$key] === null) {
                $settings[$key] = $default;
            }
        }

        return $settings;
    }

    private function storeThumbnail(?UploadedFile $file): ?string
    {
        return $file ? $file->store('courses/thumbnails', 'public') : null;
    }

    /** Only thumbnails we stored ourselves (under /storage/courses/thumbnails) are ever deleted. */
    private function localThumbnailPath(?string $url): ?string
    {
        if (! $url || ! preg_match('#(?:^|/)storage/(courses/thumbnails/[^?]+)#', $url, $m)) {
            return null;
        }

        return $m[1];
    }

    public function generateCode(): string
    {
        $nextId = (int) Course::max('course_id') + 1;

        do {
            $code = 'CRS-' . str_pad((string) $nextId, 4, '0', STR_PAD_LEFT);
            $nextId++;
        } while (Course::where('course_code', $code)->exists());

        return $code;
    }
}
