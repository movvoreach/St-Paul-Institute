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

    // Approval workflow --------------------------------------------------------------

    /** Teacher sends a draft / rejected course for review; reviewers are notified. */
    public function submitForReview(Course $course, \App\Models\User $by): void
    {
        abort_unless($course->canBeSubmitted(), 422, 'Only a draft or rejected course can be submitted.');
        $old = $course->approval_status;
        $course->forceFill(['approval_status' => 'pending', 'submitted_at' => now(), 'submitted_by' => $by->id])->save();
        \App\Models\AuditLog::record('course.submitted', $course, "Submitted {$course->course_code} for review", ['approval_status' => $old], ['approval_status' => 'pending'], $by);

        $reviewers = \App\Models\User::query()
            ->whereKeyNot($by->id)
            ->where(fn ($q) => $q->whereNull('account_status')->orWhere('account_status', \App\Models\User::ACCOUNT_ACTIVE))
            ->get()->filter(fn ($u) => $u->hasPermission('courses.publish'));
        \Illuminate\Support\Facades\Notification::send($reviewers, new \App\Notifications\CourseReviewNotification('submitted', $course, $by));
    }

    /** Reviewer approves: students can now see / be enrolled, with the chosen visibility. */
    public function approve(Course $course, \App\Models\User $by, string $visibility, ?string $note = null): void
    {
        $old = $course->only(['approval_status', 'visibility']);
        DB::transaction(fn () => $course->forceFill([
            'approval_status' => 'approved', 'visibility' => $visibility,
            'reviewed_at' => now(), 'reviewed_by' => $by->id, 'review_note' => $note,
        ])->save());
        \App\Models\AuditLog::record('course.approved', $course, "Approved {$course->course_code}", $old, $course->only(['approval_status', 'visibility']), $by);
        $this->notifySubmitter($course, 'approved', $by);
    }

    /** Reviewer sends it back with a reason; the teacher can fix it and submit again. */
    public function reject(Course $course, \App\Models\User $by, string $note): void
    {
        $old = $course->only(['approval_status', 'visibility']);
        $course->forceFill([
            'approval_status' => 'rejected', 'visibility' => 'private',
            'reviewed_at' => now(), 'reviewed_by' => $by->id, 'review_note' => $note,
        ])->save();
        \App\Models\AuditLog::record('course.rejected', $course, "Rejected {$course->course_code}: {$note}", $old, $course->only(['approval_status', 'visibility']), $by);
        $this->notifySubmitter($course, 'rejected', $by);
    }

    private function notifySubmitter(Course $course, string $kind, \App\Models\User $by): void
    {
        $user = $course->submitted_by ? \App\Models\User::find($course->submitted_by) : null;
        if ($user && $user->id !== $by->id && $user->isActiveAccount()) {
            $user->notify(new \App\Notifications\CourseReviewNotification($kind, $course, $by));
        }
    }

    /** Optional settings columns; only written when the caller sends them. */
    private const SETTINGS = [
        'level', 'course_type', 'requirements', 'outcomes', 'price', 'is_sequential', 'in_app_purchase',
        'visibility', 'access_days', 'drip_content', 'meta_keywords', 'meta_description', 'credits',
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
                    'approval_status' => $data['approval_status'] ?? 'approved',
                    'submitted_by' => $userId,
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
            'department_id' => array_key_exists('department_id', $data) ? $data['department_id'] : $course->department_id,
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
