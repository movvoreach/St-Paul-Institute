<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\CourseCategoryController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\CourseModuleController;
use App\Http\Controllers\ContentLessonController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\FacultyController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\AcademicYearController;
use App\Http\Controllers\Admin\PermissionManagementController;
use App\Http\Controllers\Admin\RoleManagementController;
use App\Http\Controllers\Admin\UserRoleController;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('login', [AuthController::class, 'login'])->name('login.post');
Route::post('logout', [AuthController::class, 'logout'])->name('logout');

/*
 * Web admin (staff only). Every page checks the same permission slugs the API uses,
 * and the sidebar shows a link only when the user holds that permission.
 * Academic structure (years, faculties, departments) is part of system settings.
 */
$crud = fn (string $perm) => [
    'index' => "permission:{$perm}.view",
    'create' => "permission:{$perm}.create",
    'store' => "permission:{$perm}.create",
    'edit' => "permission:{$perm}.update",
    'update' => "permission:{$perm}.update",
    'destroy' => "permission:{$perm}.delete",
];
$resource = function (string $name, string $controller, string $perm) use ($crud) {
    $registration = Route::resource($name, $controller)->except(['show']);
    foreach ($crud($perm) as $action => $middleware) {
        $registration->middlewareFor($action, $middleware);
    }
};
$structure = function (string $name, string $controller) {
    Route::resource($name, $controller)->except(['show'])
        ->middlewareFor('index', 'permission:academics.view')
        ->middlewareFor(['create', 'store', 'edit', 'update', 'destroy'], 'permission:academics.manage');
};

Route::middleware(['auth', 'role:'.implode(',', App\Models\User::STAFF_ROLES)])->group(function () use ($resource, $structure) {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password')->middleware('throttle:6,1');
    Route::post('/profile/avatar', [ProfileController::class, 'avatar'])->name('profile.avatar')->middleware('throttle:10,1');
    Route::delete('/profile/avatar', [ProfileController::class, 'destroyAvatar'])->name('profile.avatar.destroy');
    Route::delete('/profile/sessions', [ProfileController::class, 'destroySessions'])->name('profile.sessions.destroy')->middleware('throttle:6,1');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard')->middleware('permission:dashboard.view');

    // Academic structure
    $structure('academic-years', AcademicYearController::class);
    $structure('faculties', FacultyController::class);
    $structure('departments', DepartmentController::class);

    // Courses & content
    $resource('course-categories', CourseCategoryController::class, 'categories');
    Route::post('courses/{course}/approve', [CourseController::class, 'approve'])->name('courses.approve')->middleware('permission:courses.publish');
    Route::post('courses/{course}/reject', [CourseController::class, 'reject'])->name('courses.reject')->middleware('permission:courses.publish');
    Route::post('courses/assign-teacher', [CourseController::class, 'assignTeacher'])->name('courses.assign_teacher')->middleware('permission:courses.update');
    Route::get('courses/{course}/modules', [CourseModuleController::class, 'index'])->name('courses.modules.index')->middleware('permission:chapters.view');
    Route::post('courses/{course}/modules', [CourseModuleController::class, 'store'])->name('courses.modules.store')->middleware('permission:chapters.create');
    Route::get('lessons/create', [ContentLessonController::class, 'create'])->name('lessons.create')->middleware('permission:contents.create');
    Route::post('lessons', [ContentLessonController::class, 'storeContent'])->name('lessons.store')->middleware('permission:contents.create');
    Route::post('modules/{module}/lessons', [ContentLessonController::class, 'store'])->name('modules.lessons.store')->middleware('permission:contents.create');
    // Admin course management is staff-only; the public catalogue is the student website (/api/courses).
    Route::get('courses', [CourseController::class, 'index'])->name('courses.index')->middleware('permission:courses.view');
    Route::post('courses/{course}/archive', [CourseController::class, 'archive'])->name('courses.archive')->middleware('permission:courses.archive');
    Route::post('courses/{course}/restore', [CourseController::class, 'restore'])->name('courses.restore')->middleware('permission:courses.archive');
    Route::resource('courses', CourseController::class)->except(['index', 'show'])
        ->middlewareFor(['create', 'store'], 'permission:courses.create')
        ->middlewareFor(['edit', 'update'], 'permission:courses.update')
        ->middlewareFor('destroy', 'permission:courses.delete');

    // People
    $resource('teachers', TeacherController::class, 'instructors');
    $resource('students', StudentController::class, 'students');
    Route::post('students/{student}/restore', [StudentController::class, 'restore'])->whereNumber('student')->name('students.restore')->middleware('permission:students.delete');
    Route::get('students/{student}', [StudentController::class, 'show'])->whereNumber('student')->name('students.show')->middleware('permission:students.view');
    // Official academic transcripts (single, selected, or everyone matching the Students filters).
    Route::get('students/{student}/transcript', [App\Http\Controllers\TranscriptController::class, 'show'])->whereNumber('student')->name('students.transcript')->middleware('permission:transcripts.print');
    Route::match(['get', 'post'], 'students/transcripts', [App\Http\Controllers\TranscriptController::class, 'bulk'])->name('students.transcripts')->middleware('permission:transcripts.print');
    Route::post('enrollments/class', [App\Http\Controllers\EnrollmentController::class, 'storeClass'])->name('enrollments.store_class')->middleware('permission:enrollments.create');
    $resource('enrollments', App\Http\Controllers\EnrollmentController::class, 'enrollments');
    $resource('users', UserController::class, 'users');
    Route::post('users/{user}/restore', [UserController::class, 'restore'])->name('users.restore')->middleware('permission:users.restore,users.delete');
    Route::post('users/{user}/approve', [UserController::class, 'approve'])->name('users.approve')->middleware('permission:users.update');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('roles', [RoleManagementController::class, 'index'])->name('roles.index')->middleware('permission:roles.view');
        Route::get('roles/create', [RoleManagementController::class, 'create'])->name('roles.create')->middleware('permission:roles.create');
        Route::post('roles', [RoleManagementController::class, 'store'])->name('roles.store')->middleware('permission:roles.create');
        Route::get('roles/{role}/edit', [RoleManagementController::class, 'edit'])->name('roles.edit')->middleware('permission:roles.update');
        Route::put('roles/{role}', [RoleManagementController::class, 'update'])->name('roles.update')->middleware('permission:roles.update');
        Route::delete('roles/{role}', [RoleManagementController::class, 'destroy'])->name('roles.destroy')->middleware('permission:roles.delete');
        Route::get('permissions', [PermissionManagementController::class, 'index'])->name('permissions.index')->middleware('permission:permissions.view');
        Route::get('users/{user}/roles', [UserRoleController::class, 'edit'])->name('users.roles.edit')->middleware('permission:roles.view');
        Route::post('users/{user}/roles', [UserRoleController::class, 'update'])->name('users.roles.update')->middleware('permission:roles.update');
    });

    // Attendance (roll call) and scores (gradebook + homework grading)
    Route::get('attendances', [App\Http\Controllers\AttendanceController::class, 'index'])->name('attendances.index')->middleware('permission:attendance.view');
    Route::post('attendances', [App\Http\Controllers\AttendanceController::class, 'store'])->name('attendances.store')->middleware('permission:attendance.manage');
    Route::get('scores', [App\Http\Controllers\ScoreController::class, 'index'])->name('scores.index')->middleware('permission:grades.view');
    Route::post('scores/{submission}', [App\Http\Controllers\ScoreController::class, 'grade'])->name('scores.grade')->middleware('permission:grades.update');

    // Online learning: assignments, quizzes/exams, progress, discussion forum
    Route::get('assignments', [App\Http\Controllers\AssignmentController::class, 'index'])->name('assignments.index')->middleware('permission:assignments.view');
    Route::post('assignments', [App\Http\Controllers\AssignmentController::class, 'store'])->name('assignments.store')->middleware('permission:assignments.create');
    Route::delete('assignments/{homework}', [App\Http\Controllers\AssignmentController::class, 'destroy'])->name('assignments.destroy')->middleware('permission:assignments.delete');
    Route::get('exams', [App\Http\Controllers\ExamController::class, 'index'])->name('exams.index')->middleware('permission:quizzes.view');
    Route::get('exams/{quiz}', [App\Http\Controllers\ExamController::class, 'show'])->name('exams.show')->middleware('permission:quizzes.view');
    Route::delete('exams/{quiz}', [App\Http\Controllers\ExamController::class, 'destroy'])->name('exams.destroy')->middleware('permission:quizzes.delete');
    Route::get('progress', [App\Http\Controllers\ProgressController::class, 'index'])->name('progress.index')->middleware('permission:progress.view');
    Route::get('discussions', [App\Http\Controllers\DiscussionController::class, 'index'])->name('discussions.index')->middleware('permission:contents.view');
    Route::get('discussions/{discussion}', [App\Http\Controllers\DiscussionController::class, 'show'])->name('discussions.show')->middleware('permission:contents.view');
    Route::post('discussions/{discussion}/reply', [App\Http\Controllers\DiscussionController::class, 'reply'])->name('discussions.reply')->middleware('permission:contents.view');
    Route::patch('discussions/{discussion}', [App\Http\Controllers\DiscussionController::class, 'update'])->name('discussions.update')->middleware('permission:contents.update');
    Route::delete('discussions/{discussion}', [App\Http\Controllers\DiscussionController::class, 'destroy'])->name('discussions.destroy')->middleware('permission:contents.delete');
    Route::delete('discussion-comments/{comment}', [App\Http\Controllers\DiscussionController::class, 'destroyComment'])->name('discussions.comments.destroy')->middleware('permission:contents.delete');

    // Sections not built yet in the web admin (they live in the app / API) — gated like the real pages would be.
    Route::get('lessons', fn () => redirect()->route('lessons.create'))->name('lessons.index')->middleware('permission:contents.view');
    Route::get('subjects', fn () => redirect()->route('courses.index'))->name('subjects.index')->middleware('permission:courses.view');

    Route::get('notifications', fn () => redirect()->route('dashboard'))->name('notifications.index');
    Route::get('settings', fn () => redirect()->route('dashboard'))->name('settings.index')->middleware('permission:settings.view');
});
