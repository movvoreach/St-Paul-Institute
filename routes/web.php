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

// Khmer / English switch (top bar and login page).
Route::post('language', function (Illuminate\Http\Request $request) {
    $locale = $request->validate(['locale' => ['required', Illuminate\Validation\Rule::in(array_keys(App\Http\Middleware\SetLocale::LOCALES))]])['locale'];

    return back()->withCookie(cookie()->forever(App\Http\Middleware\SetLocale::COOKIE, $locale));
})->name('language.switch');

Route::get('login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('login', [AuthController::class, 'login'])->name('login.post');
Route::post('logout', [AuthController::class, 'logout'])->name('logout');

// Public certificate check (the QR code on every certificate opens this page).
Route::get('verify/{code}', [App\Http\Controllers\CertificateController::class, 'verify'])
    ->where('code', '[A-Za-z0-9-]{6,40}')->middleware('throttle:30,1')->name('certificates.verify');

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

    Route::middleware('role:teacher,instructor')->controller(\App\Http\Controllers\CollaborationController::class)->group(function () {
        Route::post('collaboration/{course}/announcements', 'announce')->name('collaboration.announce');
        Route::get('collaboration', 'teacher')->name('collaboration');
        Route::post('collaboration/{course}/messages', 'send')->middleware('throttle:30,1')->name('collaboration.send');
        Route::post('collaboration/{course}/meetings', 'schedule')->name('collaboration.schedule');
        Route::delete('collaboration/{course}/meetings/{meeting}', 'cancel')->name('collaboration.cancel');
    });

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard')->middleware('permission:dashboard.view');

    // Academic structure
    $structure('academic-years', AcademicYearController::class);
    $structure('faculties', FacultyController::class);
    $structure('departments', DepartmentController::class);

    // Courses & content
    $resource('course-categories', CourseCategoryController::class, 'categories');
    Route::post('courses/{course}/approve', [CourseController::class, 'approve'])->name('courses.approve')->middleware('permission:courses.publish');
    Route::post('courses/{course}/reject', [CourseController::class, 'reject'])->name('courses.reject')->middleware('permission:courses.publish');
    Route::post('courses/{course}/submit', [CourseController::class, 'submit'])->name('courses.submit')->middleware('permission:courses.update');
    Route::post('courses/assign-teacher', [CourseController::class, 'assignTeacher'])->name('courses.assign_teacher')->middleware('permission:courses.update');
    Route::get('courses/{course}/modules', [CourseModuleController::class, 'index'])->name('courses.modules.index')->middleware('permission:chapters.view');
    Route::post('courses/{course}/modules', [CourseModuleController::class, 'store'])->name('courses.modules.store')->middleware('permission:chapters.create');
    Route::get('lessons/create', [ContentLessonController::class, 'create'])->name('lessons.create')->middleware('permission:contents.create');
    Route::post('lessons', [ContentLessonController::class, 'storeContent'])->name('lessons.store')->middleware('permission:contents.create');
    Route::get('lessons/{lesson}/videos', [ContentLessonController::class, 'videos'])->name('lessons.videos.edit')->middleware('permission:contents.update');
    Route::put('lessons/{lesson}/videos', [ContentLessonController::class, 'updateVideos'])->name('lessons.videos.update')->middleware('permission:contents.update');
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
    // Enrollments not linked to a year/semester: admin review, never auto-filled.
    Route::get('enrollments/terms', [App\Http\Controllers\EnrollmentTermController::class, 'index'])->name('enrollments.terms')->middleware('permission:enrollments.update');
    Route::post('enrollments/terms', [App\Http\Controllers\EnrollmentTermController::class, 'assign'])->name('enrollments.terms.assign')->middleware('permission:enrollments.update');
    // Enroll a whole department + year level into one course.
    Route::post('enrollments/class', [App\Http\Controllers\EnrollmentController::class, 'storeClass'])->name('enrollments.class')->middleware('permission:enrollments.create');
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

    // Reports: preview (reports.view); Excel / CSV / print-to-PDF (reports.export)
    Route::get('reports', [App\Http\Controllers\ReportController::class, 'index'])->name('reports.index')->middleware('permission:reports.view');
    Route::get('reports/{type}', [App\Http\Controllers\ReportController::class, 'show'])->whereIn('type', ['students', 'enrollments', 'grades'])->name('reports.show')->middleware('permission:reports.view');
    Route::get('reports/{type}/export', [App\Http\Controllers\ReportController::class, 'export'])->whereIn('type', ['students', 'enrollments', 'grades'])->name('reports.export')->middleware(['permission:reports.export', 'throttle:20,1']);
    Route::get('reports/{type}/print', [App\Http\Controllers\ReportController::class, 'print'])->whereIn('type', ['students', 'enrollments', 'grades'])->name('reports.print')->middleware(['permission:reports.export', 'throttle:20,1']);

    // Attendance (roll call) and scores (gradebook + homework grading)
    Route::get('scores', [App\Http\Controllers\ScoreController::class, 'index'])->name('scores.index')->middleware('permission:grades.view');
    Route::post('scores/{submission}', [App\Http\Controllers\ScoreController::class, 'grade'])->name('scores.grade')->middleware('permission:grades.update');
    Route::post('scores/courses/{course}/finalize', [App\Http\Controllers\ScoreController::class, 'finalize'])->name('scores.finalize')->middleware('permission:grades.finalize');
    Route::post('scores/results/{enrollment}/reopen', [App\Http\Controllers\ScoreController::class, 'reopen'])->name('scores.reopen')->middleware('permission:grades.finalize');

    // Online learning: assignments, quizzes/exams, progress, discussion forum
    Route::get('assignments', [App\Http\Controllers\AssignmentController::class, 'index'])->name('assignments.index')->middleware('permission:assignments.view');
    Route::post('assignments', [App\Http\Controllers\AssignmentController::class, 'store'])->name('assignments.store')->middleware('permission:assignments.create');
    Route::delete('assignments/{homework}', [App\Http\Controllers\AssignmentController::class, 'destroy'])->name('assignments.destroy')->middleware('permission:assignments.delete');
    Route::get('exams', [App\Http\Controllers\ExamController::class, 'index'])->name('exams.index')->middleware('permission:quizzes.view');
    Route::get('exams/{quiz}', [App\Http\Controllers\ExamController::class, 'show'])->name('exams.show')->middleware('permission:quizzes.view');
    Route::delete('exams/{quiz}', [App\Http\Controllers\ExamController::class, 'destroy'])->name('exams.destroy')->middleware('permission:quizzes.delete');
    Route::get('progress', [App\Http\Controllers\ProgressController::class, 'index'])->name('progress.index')->middleware('permission:progress.view');
    // Discussion forum: every action is also checked by DiscussionPostPolicy / DiscussionCommentPolicy.
    Route::middleware('permission:discussions.view')->controller(App\Http\Controllers\DiscussionController::class)->group(function () {
        Route::get('discussions', 'index')->name('discussions.index');
        Route::post('discussions', 'store')->name('discussions.store')->middleware('permission:discussions.create');
        Route::get('discussions/reports', 'reports')->name('discussions.reports');
        Route::post('discussions/reports/{report}', 'handleReport')->name('discussions.reports.handle');
        Route::get('discussions/{discussion}', 'show')->whereNumber('discussion')->name('discussions.show');
        Route::post('discussions/{discussion}/reply', 'reply')->whereNumber('discussion')->name('discussions.reply');
        Route::post('discussions/{discussion}/resolve', 'resolve')->whereNumber('discussion')->name('discussions.resolve');
        Route::post('discussions/{discussion}/report', 'report')->whereNumber('discussion')->name('discussions.report');
        Route::patch('discussions/{discussion}', 'update')->whereNumber('discussion')->name('discussions.update');
        Route::delete('discussions/{discussion}', 'destroy')->whereNumber('discussion')->name('discussions.destroy');
        Route::patch('discussion-comments/{comment}', 'updateComment')->name('discussions.comments.update');
        Route::delete('discussion-comments/{comment}', 'destroyComment')->name('discussions.comments.destroy');
    });

    // Sections not built yet in the web admin (they live in the app / API) — gated like the real pages would be.
    Route::get('lessons', fn () => redirect()->route('lessons.create'))->name('lessons.index')->middleware('permission:contents.view');
    Route::get('subjects', fn () => redirect()->route('courses.index'))->name('subjects.index')->middleware('permission:courses.view');

    // Academic calendar (events, exams, holidays + live assignment/quiz deadlines and semester periods)
    Route::controller(App\Http\Controllers\CalendarController::class)->middleware('permission:calendar.view')->group(function () {
        Route::get('calendar', 'index')->name('calendar.index');
        Route::get('calendar/feed', 'feed')->name('calendar.feed');
        Route::get('calendar/events/create', 'create')->name('calendar.events.create')->middleware('permission:calendar.manage');
        Route::post('calendar/events', 'store')->name('calendar.events.store')->middleware('permission:calendar.manage');
        Route::get('calendar/events/{event}', 'show')->name('calendar.events.show');
        Route::get('calendar/events/{event}/edit', 'edit')->name('calendar.events.edit')->middleware('permission:calendar.manage');
        Route::put('calendar/events/{event}', 'update')->name('calendar.events.update')->middleware('permission:calendar.manage');
        Route::delete('calendar/events/{event}', 'destroy')->name('calendar.events.destroy')->middleware('permission:calendar.manage');
    });

    // Semesters inside academic years
    Route::controller(App\Http\Controllers\SemesterController::class)->group(function () {
        Route::get('semesters', 'index')->name('semesters.index')->middleware('permission:academics.view');
        Route::post('semesters', 'store')->name('semesters.store')->middleware('permission:academics.manage');
        Route::put('semesters/{semester}', 'update')->name('semesters.update')->middleware('permission:academics.manage');
        Route::post('semesters/{semester}/activate', 'activate')->name('semesters.activate')->middleware('permission:academics.manage');
        Route::delete('semesters/{semester}', 'destroy')->name('semesters.destroy')->middleware('permission:academics.manage');
    });

    Route::get('notifications', [App\Http\Controllers\NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read-all', [App\Http\Controllers\NotificationController::class, 'readAll'])->name('notifications.read_all');
    Route::get('notifications/{id}', [App\Http\Controllers\NotificationController::class, 'open'])->name('notifications.open');

    Route::get('settings', [App\Http\Controllers\SettingsController::class, 'index'])->name('settings.index')->middleware('permission:settings.view');
    Route::put('settings', [App\Http\Controllers\SettingsController::class, 'update'])->name('settings.update')->middleware('permission:settings.update');

    Route::controller(App\Http\Controllers\CertificateController::class)->group(function () {
        Route::get('certificates', 'index')->name('certificates.index')->middleware('permission:certificates.view');
        Route::get('certificates/{certificate}', 'show')->name('certificates.show')->middleware('permission:certificates.view');
        Route::post('certificates/issue', 'issue')->name('certificates.issue')->middleware('permission:certificates.create');
        Route::post('certificates/{certificate}/revoke', 'revoke')->name('certificates.revoke')->middleware('permission:certificates.create');
        Route::post('certificates/{certificate}/reinstate', 'reinstate')->name('certificates.reinstate')->middleware('permission:certificates.create');
    });

    Route::get('audit-logs', [App\Http\Controllers\AuditLogController::class, 'index'])->name('audit-logs.index')->middleware('permission:audit.view');
});
