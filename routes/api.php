<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Course\CourseApiController;
use App\Http\Controllers\Api\Course\CourseCategoryApiController;
use App\Http\Controllers\Api\Course\CurriculumApiController;
use App\Http\Controllers\Api\Course\ElearningApiController;
use App\Http\Controllers\Api\Department\DepartmentApiController;
use App\Http\Controllers\Api\Faculty\FacultyApiController;
use App\Http\Controllers\Api\Teacher\TeacherApiController;
use App\Http\Controllers\Api\Student\StudentApiController;
use App\Http\Controllers\Api\User\UserApiController;
use App\Http\Controllers\Api\AcademicYear\AcademicYearApiController;
use App\Http\Controllers\Api\Authorization\PermissionApiController;
use App\Http\Controllers\Api\Authorization\RoleApiController;
use App\Http\Controllers\Api\Authorization\UserRoleApiController;
use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\Auth\PasswordResetController;
use App\Http\Controllers\Api\Course\CertificateApiController;
use App\Http\Controllers\Api\Profile\ProfileApiController;
use App\Http\Controllers\Api\Event\EventApiController;
use App\Http\Controllers\Api\Teacher\TeachingApiController;
use App\Http\Controllers\Api\Media\MediaAssetApiController;
use App\Http\Controllers\Api\Admin\AdminOverviewApiController;
use App\Http\Controllers\Api\Learning\LearningApiController;

// -----------------------------------------------------------------------------
// Public E-Learning & Authentication Routes
// -----------------------------------------------------------------------------
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('/register', fn () => response()->json([
    'message' => 'University accounts are created by an administrator. Please contact your university office.',
], 403))->middleware('throttle:5,1');
Route::post('/forgot-password', [PasswordResetController::class, 'sendTemporaryPassword'])->middleware('throttle:password-reset');
Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:password-reset');

Route::get('lessons/{lesson}', [ElearningApiController::class, 'showLesson'])->middleware('auth:sanctum')->name('api.lessons.show');
Route::get('lessons/{lesson}/files/{slot}', [ElearningApiController::class, 'download'])
    ->middleware(['signed','throttle:90,1'])->name('api.lessons.download');
Route::get('lessons/{lesson}/video', [ElearningApiController::class, 'streamVideo'])
    ->middleware('signed')->name('api.lessons.video');
Route::get('certificates/verify/{code}', [CertificateApiController::class, 'verify'])->middleware('throttle:30,1')->name('api.certificates.verify');
// Course catalogue and university information require a provisioned account.
Route::middleware('auth:sanctum')->group(function () {
    Route::get('courses', [CourseApiController::class, 'index'])->name('api.courses.index');
    Route::get('courses/{course}', [CourseApiController::class, 'show'])->name('api.courses.show');
    Route::get('courses/{course}/lessons', [ElearningApiController::class, 'lessons'])->name('api.courses.lessons');
    Route::get('course-categories', [CourseCategoryApiController::class, 'index'])->name('api.course_categories.index');
    Route::get('events', [EventApiController::class, 'index'])->name('api.events.index');
    Route::get('events/{id}', [EventApiController::class, 'show'])->whereNumber('id')->name('api.events.show');
    Route::get('events/{id}/cover', [EventApiController::class, 'cover'])->whereNumber('id')->name('api.events.cover');
    Route::post('events/{id}/rsvp', [EventApiController::class, 'rsvp'])->whereNumber('id')->name('api.events.rsvp');
});
Route::middleware(['auth:sanctum', 'role:super-admin,admin,instructor,teacher'])->group(function () {
    Route::post('events', [EventApiController::class, 'store'])->name('api.events.store');
    Route::delete('events/{id}', [EventApiController::class, 'destroy'])->whereNumber('id')->name('api.events.destroy');
});

// University media requires a provisioned account; staff upload and manage it.
Route::middleware('auth:sanctum')->group(function () {
    Route::get('media', [MediaAssetApiController::class, 'index'])->name('api.media.index');
    Route::get('media/{id}', [MediaAssetApiController::class, 'show'])->whereNumber('id')->name('api.media.show');
    Route::get('media/{id}/file', [MediaAssetApiController::class, 'file'])->whereNumber('id')->name('api.media.file');
    Route::get('media/{id}/thumbnail', [MediaAssetApiController::class, 'thumbnail'])->whereNumber('id')->name('api.media.thumbnail');
    Route::post('media', [MediaAssetApiController::class, 'store'])->middleware('permission:videos.create')->name('api.media.store');
    Route::delete('media/{id}', [MediaAssetApiController::class, 'destroy'])->whereNumber('id')->name('api.media.destroy');
});

// Curriculum editing (chapters & lessons): staff who manage the course.
Route::middleware(['auth:sanctum', 'role:super-admin,admin,instructor,teacher,course-manager'])->group(function () {
    Route::put('courses/{course}/curriculum', [CurriculumApiController::class, 'reorder'])->middleware('throttle:30,1');
    Route::put('courses/{course}/prerequisites', [CurriculumApiController::class, 'prerequisites'])->middleware('throttle:20,1');
    Route::get('courses/{course}/curriculum', [CurriculumApiController::class, 'index'])->name('api.curriculum.index');
    Route::post('courses/{course}/modules', [CurriculumApiController::class, 'storeModule'])->name('api.curriculum.modules.store');
    Route::post('courses/{course}/lessons', [CurriculumApiController::class, 'storeLesson'])->name('api.curriculum.lessons.store');
    Route::patch('lessons/{lesson}/access', [CurriculumApiController::class, 'access'])->middleware('throttle:30,1');
    Route::delete('lessons/{lesson}', [CurriculumApiController::class, 'destroyLesson'])->name('api.curriculum.lessons.destroy');
});

// Teaching & classroom management: signed-in staff only, scoped to their own classes.
Route::middleware(['auth:sanctum', 'role:super-admin,admin,instructor,teacher,course-manager'])->prefix('teacher')->group(function () {
    Route::get('classes', [TeachingApiController::class, 'getClasses'])->name('api.teacher.classes');
    Route::get('assignments', [TeachingApiController::class, 'getAssignments'])->name('api.teacher.assignments');
    Route::post('grade', [TeachingApiController::class, 'gradeSubmission'])->middleware('permission:assignments.grade')->name('api.teacher.grade');
});

// Admin dashboard (school-wide stats & people directory)
Route::middleware(['auth:sanctum', 'role:super-admin,admin'])->prefix('admin')->group(function () {
    Route::get('overview', [AdminOverviewApiController::class, 'overview'])->name('api.admin.overview');
    Route::get('users', [AdminOverviewApiController::class, 'users'])->name('api.admin.users');
});

// -----------------------------------------------------------------------------
// Learning: homework, quizzes & progress (role-aware inside the controller)
// -----------------------------------------------------------------------------
// File downloads use short-lived signed URLs so they can be opened in a browser.
Route::get('homework/{id}/attachment', [LearningApiController::class, 'homeworkAttachment'])
    ->middleware('signed')->whereNumber('id')->name('api.homework.attachment');
Route::get('homework-submissions/{id}/file', [LearningApiController::class, 'submissionFile'])
    ->middleware('signed')->whereNumber('id')->name('api.homework.submission.file');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('learning/summary', [LearningApiController::class, 'summary'])->name('api.learning.summary');
    Route::get('learning/courses', [LearningApiController::class, 'myCourses'])->name('api.learning.courses');

    Route::get('homework', [LearningApiController::class, 'homeworkIndex'])->name('api.homework.index');
    Route::get('homework/{id}', [LearningApiController::class, 'homeworkShow'])->whereNumber('id')->name('api.homework.show');
    Route::post('homework/{id}/submit', [LearningApiController::class, 'homeworkSubmit'])->whereNumber('id')->middleware('throttle:10,1')->name('api.homework.submit');

    Route::get('quizzes', [LearningApiController::class, 'quizIndex'])->name('api.quizzes.index');
    Route::get('quizzes/{id}', [LearningApiController::class, 'quizShow'])->whereNumber('id')->name('api.quizzes.show');
    Route::post('quizzes/{id}/start', [LearningApiController::class, 'quizShow'])->whereNumber('id')->middleware('throttle:12,1');
    Route::post('quizzes/{id}/attempts', [LearningApiController::class, 'quizAttempt'])->whereNumber('id')->middleware('throttle:10,1')->name('api.quizzes.attempt');

    Route::middleware('role:super-admin,admin,instructor,teacher,course-manager')->group(function () {
        Route::post('homework', [LearningApiController::class, 'homeworkStore'])->name('api.homework.store');
        Route::delete('homework/{id}', [LearningApiController::class, 'homeworkDestroy'])->whereNumber('id')->name('api.homework.destroy');
        Route::post('homework-submissions/{id}/grade', [LearningApiController::class, 'submissionGrade'])->whereNumber('id')->name('api.homework.grade');

        Route::get('courses/{course}/question-bank', [LearningApiController::class, 'bank']);
        Route::post('quizzes', [LearningApiController::class, 'quizStore'])->name('api.quizzes.store');
        Route::delete('quizzes/{id}', [LearningApiController::class, 'quizDestroy'])->whereNumber('id')->name('api.quizzes.destroy');
        Route::get('quizzes/{id}/results', [LearningApiController::class, 'quizResults'])->whereNumber('id')->name('api.quizzes.results');
    });
});

// -----------------------------------------------------------------------------
// Authenticated Learner & User Routes
// -----------------------------------------------------------------------------
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    // Own profile (every role): view, edit names, change password, upload/remove photo.
    Route::get('/me', [ProfileApiController::class, 'show']);
    Route::put('/me', [ProfileApiController::class, 'update']);
    Route::put('/me/education/{section}', [ProfileApiController::class, 'education']);
    Route::put('/me/password', [ProfileApiController::class, 'password'])->middleware('throttle:6,1');
    Route::post('/me/avatar', [ProfileApiController::class, 'uploadAvatar']);
    Route::delete('/me/avatar', [ProfileApiController::class, 'deleteAvatar']);

    Route::get('courses/{course}/study', [\App\Http\Controllers\CollaborationController::class, 'study']);
    Route::post('courses/{course}/review', [\App\Http\Controllers\CollaborationController::class, 'review']);
    Route::match(['get','put'],'lessons/{lesson}/journal', [ElearningApiController::class, 'journal']);
    Route::get('courses/{course}/collaboration', [\App\Http\Controllers\CollaborationController::class, 'student']);
    Route::post('courses/{course}/messages', [\App\Http\Controllers\CollaborationController::class, 'send'])->middleware('throttle:30,1');

    // Student E-Learning progress & enrollment
    Route::get('enrollments', [ElearningApiController::class, 'enrollments'])->name('api.enrollments.index');
    Route::post('courses/{course}/enroll', [ElearningApiController::class, 'enroll'])->name('api.courses.enroll');
    Route::get('courses/{course}/progress', [ElearningApiController::class, 'progress'])->name('api.courses.progress');
    Route::post('lessons/{lesson}/activity', [ElearningApiController::class, 'activity'])->middleware('throttle:12,1');
    Route::post('lessons/{lesson}/start', [ElearningApiController::class, 'startLesson'])->name('api.lessons.start');
    Route::post('lessons/{lesson}/complete', [ElearningApiController::class, 'completeLesson'])->name('api.lessons.complete');

    Route::get('my/results', [App\Http\Controllers\Api\Student\MyResultsApiController::class, 'index'])->name('api.my.results');

    // Course completion records (web portal certificates)
    Route::get('certificates', [CertificateApiController::class, 'index'])->name('api.certificates.index');
    Route::get('certificates/{id}', [CertificateApiController::class, 'show'])->whereNumber('id')->name('api.certificates.show');
});

// -----------------------------------------------------------------------------
// Role-Protected Administrative Management Routes
// -----------------------------------------------------------------------------
Route::middleware('auth:sanctum')->name('api.')->group(function () {
    Route::get('roles', [RoleApiController::class, 'index'])->middleware('permission:roles.view')->name('roles.index');
    Route::post('roles', [RoleApiController::class, 'store'])->middleware('permission:roles.create')->name('roles.store');
    Route::get('roles/{role}', [RoleApiController::class, 'show'])->middleware('permission:roles.view')->name('roles.show');
    Route::put('roles/{role}', [RoleApiController::class, 'update'])->middleware('permission:roles.update')->name('roles.update');
    Route::patch('roles/{role}', [RoleApiController::class, 'update'])->middleware('permission:roles.update');
    Route::delete('roles/{role}', [RoleApiController::class, 'destroy'])->middleware('permission:roles.delete')->name('roles.destroy');
    Route::get('permissions', [PermissionApiController::class, 'index'])->middleware('permission:permissions.view');
    Route::get('roles/{role}/permissions', [PermissionApiController::class, 'rolePermissions'])->middleware('permission:permissions.view');
    Route::put('roles/{role}/permissions', [PermissionApiController::class, 'syncRolePermissions'])->middleware('permission:permissions.assign');
    Route::get('users/{user}/roles', [UserRoleApiController::class, 'index'])->middleware('permission:roles.view');
    Route::post('users/{user}/roles', [UserRoleApiController::class, 'store'])->middleware('permission:roles.update');
    Route::delete('users/{user}/roles/{role}', [UserRoleApiController::class, 'destroy'])->middleware('permission:roles.update');

    // School structure: any signed-in user may read it; only admins change it.
    Route::apiResource('faculties', FacultyApiController::class)->only(['index', 'show']);
    Route::apiResource('departments', DepartmentApiController::class)->only(['index', 'show']);
    Route::apiResource('academic-years', AcademicYearApiController::class)->only(['index', 'show']);
    Route::middleware('role:super-admin,admin')->group(function () {
        Route::apiResource('faculties', FacultyApiController::class)->except(['index', 'show']);
        Route::apiResource('departments', DepartmentApiController::class)->except(['index', 'show']);
        Route::apiResource('academic-years', AcademicYearApiController::class)->except(['index', 'show']);
    });
    Route::post('course-categories', [CourseCategoryApiController::class, 'store'])->middleware('permission:categories.create');
    Route::get('course-categories/{courseCategory}', [CourseCategoryApiController::class, 'show']);
    Route::put('course-categories/{courseCategory}', [CourseCategoryApiController::class, 'update'])->middleware('permission:categories.update');
    Route::delete('course-categories/{courseCategory}', [CourseCategoryApiController::class, 'destroy'])->middleware('permission:categories.delete');

    Route::post('courses/{course}/workflow', [CourseApiController::class, 'workflow'])->middleware('throttle:30,1');
    Route::post('courses', [CourseApiController::class, 'store'])->middleware('permission:courses.create')->name('courses.store');
    Route::put('courses/{course}', [CourseApiController::class, 'update'])->middleware('permission:courses.update')->name('courses.update');
    Route::patch('courses/{course}', [CourseApiController::class, 'update'])->middleware('permission:courses.update')->name('courses.update');
    Route::delete('courses/{course}', [CourseApiController::class, 'destroy'])->middleware('permission:courses.delete')->name('courses.destroy');

    // People: each action needs the matching permission.
    Route::get('teachers', [TeacherApiController::class, 'index'])->middleware('permission:instructors.view,courses.create')->name('teachers.index');
    Route::get('teachers/{teacher}', [TeacherApiController::class, 'show'])->middleware('permission:instructors.view')->name('teachers.show');
    Route::post('teachers', [TeacherApiController::class, 'store'])->middleware('permission:instructors.create')->name('teachers.store');
    Route::match(['put', 'patch'], 'teachers/{teacher}', [TeacherApiController::class, 'update'])->middleware('permission:instructors.update')->name('teachers.update');
    Route::delete('teachers/{teacher}', [TeacherApiController::class, 'destroy'])->middleware('permission:instructors.delete')->name('teachers.destroy');
    Route::get('students', [StudentApiController::class, 'index'])->middleware('permission:students.view')->name('students.index');
    Route::get('students/{student}', [StudentApiController::class, 'show'])->middleware('permission:students.view')->name('students.show');
    Route::post('students', [StudentApiController::class, 'store'])->middleware('permission:students.create')->name('students.store');
    Route::match(['put', 'patch'], 'students/{student}', [StudentApiController::class, 'update'])->middleware('permission:students.update')->name('students.update');
    Route::delete('students/{student}', [StudentApiController::class, 'destroy'])->middleware('permission:students.delete')->name('students.destroy');
    Route::get('users', [UserApiController::class, 'index'])->middleware('permission:users.view')->name('users.index');
    Route::get('users/{user}', [UserApiController::class, 'show'])->middleware('permission:users.view')->name('users.show');
    Route::post('users', [UserApiController::class, 'store'])->middleware('permission:users.create')->name('users.store');
    Route::match(['put', 'patch'], 'users/{user}', [UserApiController::class, 'update'])->middleware('permission:users.update')->name('users.update');
    Route::delete('users/{user}', [UserApiController::class, 'destroy'])->middleware('permission:users.delete')->name('users.destroy');
});

// Discussion forum (student website / app). Each action is also checked by the forum policies.
Route::middleware(['auth:sanctum', 'permission:discussions.view'])->controller(App\Http\Controllers\Api\Discussion\DiscussionApiController::class)->group(function () {
    Route::get('discussions/courses', 'courses')->name('api.discussions.courses');
    Route::get('discussions', 'index')->name('api.discussions.index');
    Route::post('discussions', 'store')->middleware(['permission:discussions.create', 'throttle:10,1'])->name('api.discussions.store');
    Route::get('discussions/{discussion}', 'show')->whereNumber('discussion')->name('api.discussions.show');
    Route::put('discussions/{discussion}', 'update')->whereNumber('discussion')->name('api.discussions.update');
    Route::delete('discussions/{discussion}', 'destroy')->whereNumber('discussion')->name('api.discussions.destroy');
    Route::post('discussions/{discussion}/comments', 'reply')->whereNumber('discussion')->middleware('throttle:20,1')->name('api.discussions.reply');
    Route::post('discussions/{discussion}/resolve', 'resolve')->whereNumber('discussion')->name('api.discussions.resolve');
    Route::post('discussions/{discussion}/moderate', 'moderate')->whereNumber('discussion')->name('api.discussions.moderate');
    Route::match(['put','delete'], 'discussions/{discussion}/like/{comment?}', 'like')->middleware('throttle:40,1');
    Route::post('discussions/{discussion}/report', 'report')->whereNumber('discussion')->middleware('throttle:10,1')->name('api.discussions.report');
    Route::put('discussion-comments/{comment}', 'updateComment')->name('api.discussions.comments.update');
    Route::delete('discussion-comments/{comment}', 'destroyComment')->name('api.discussions.comments.destroy');
    Route::post('discussion-comments/{comment}/report', 'reportComment')->middleware('throttle:10,1')->name('api.discussions.comments.report');
});

// The signed-in user's own notifications.
Route::middleware('auth:sanctum')->controller(App\Http\Controllers\Api\Notification\NotificationApiController::class)->group(function () {
    Route::get('notifications', 'index')->name('api.notifications.index');
    Route::post('notifications/read-all', 'readAll')->name('api.notifications.read_all');
    Route::post('notifications/{id}/read', 'read')->name('api.notifications.read');
});

// Personal academic calendar (events + own courses' deadlines + semester periods).
Route::middleware('auth:sanctum')->controller(App\Http\Controllers\Api\Event\CalendarApiController::class)->group(function () {
    Route::get('calendar', 'index')->name('api.calendar.index');
    Route::get('calendar/upcoming', 'upcoming')->name('api.calendar.upcoming');
    Route::get('calendar/filters', 'filters')->name('api.calendar.filters');
});
