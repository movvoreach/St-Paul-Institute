<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * School-wide statistics for the admin dashboard in the mobile app.
 * All numbers come from the database (no hard-coded mock values).
 */
class AdminOverviewApiController extends Controller
{
    public function overview(): JsonResponse
    {
        $usersByRole = DB::table('user_roles')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->select('roles.slug', DB::raw('count(*) as total'))
            ->groupBy('roles.slug')
            ->pluck('total', 'slug');

        $media = DB::table('media_assets')
            ->select('type', DB::raw('count(*) as total'), DB::raw('coalesce(sum(file_size_bytes),0) as bytes'))
            ->groupBy('type')
            ->get()
            ->keyBy('type');

        $topCourses = DB::table('courses')
            ->leftJoin('enrollments', 'enrollments.course_id', '=', 'courses.course_id')
            ->select('courses.course_id', 'courses.course_code', 'courses.course_name', 'courses.thumbnail_url',
                DB::raw('count(enrollments.enrollment_id) as enrollments_count'))
            ->groupBy('courses.course_id', 'courses.course_code', 'courses.course_name', 'courses.thumbnail_url')
            ->orderByDesc('enrollments_count')
            ->limit(5)
            ->get()
            ->map(function ($c) {
                $c->thumbnail_url = \App\Models\Course::absoluteThumbnail($c->thumbnail_url);

                return $c;
            });

        $enrollmentStatus = DB::table('enrollments')
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $recentUsers = User::with('roles:id,slug,name')
            ->latest()
            ->limit(6)
            ->get()
            ->map(fn (User $u) => $this->userRow($u));

        $recentMedia = DB::table('media_assets')
            ->select('id', 'title', 'type', 'category', 'author_name', 'created_at')
            ->latest()
            ->limit(5)
            ->get();

        return response()->json([
            'data' => [
                'totals' => [
                    'users' => DB::table('users')->count(),
                    'students' => DB::table('students')->count(),
                    'teachers' => DB::table('teachers')->count(),
                    'courses' => DB::table('courses')->count(),
                    'enrollments' => DB::table('enrollments')->count(),
                    'class_rooms' => DB::table('class_rooms')->count(),
                    'lessons' => DB::table('content_lessons')->whereNull('deleted_at')->count(),
                    'departments' => DB::table('departments')->count(),
                ],
                'users_by_role' => $usersByRole,
                'media' => [
                    'videos' => (int) ($media['video']->total ?? 0),
                    'photos' => (int) ($media['photo']->total ?? 0),
                    'storage_bytes' => (int) $media->sum('bytes'),
                ],
                'enrollment_status' => $enrollmentStatus,
                'top_courses' => $topCourses,
                'recent_users' => $recentUsers,
                'recent_media' => $recentMedia,
            ],
        ]);
    }

    /**
     * Lightweight user directory for the admin "People" tab, filterable by role.
     */
    public function users(Request $request): JsonResponse
    {
        $query = User::with('roles:id,slug,name')->orderBy('name');

        if ($request->filled('role') && $request->role !== 'all') {
            $roles = $request->role === 'admin' ? ['admin', 'super-admin'] : [$request->role];
            $query->whereHas('roles', fn ($q) => $q->whereIn('slug', $roles));
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(fn ($q) => $q
                ->where('name', 'like', "%{$s}%")
                ->orWhere('email', 'like', "%{$s}%")
                ->orWhere('first_name_latin', 'like', "%{$s}%")
                ->orWhere('last_name_latin', 'like', "%{$s}%"));
        }

        $users = $query->get()->map(fn (User $u) => $this->userRow($u));

        return response()->json(['count' => $users->count(), 'data' => $users]);
    }

    private function userRow(User $u): array
    {
        $latin = trim(($u->first_name_latin ?? '').' '.($u->last_name_latin ?? ''));

        return [
            'id' => $u->id,
            'name' => $u->name,
            'avatar_url' => $u->avatar_url,
            'name_latin' => $latin ?: $u->name,
            'email' => $u->email,
            'role' => $u->roles->pluck('slug')->first() ?? 'student',
            'created_at' => optional($u->created_at)->toIso8601String(),
        ];
    }
}
