<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesPersonLogin;
use App\Http\Controllers\Concerns\ScopesCourseAccess;
use App\Http\Requests\StoreStudentRequest;
use App\Http\Requests\UpdateStudentRequest;
use App\Models\Student;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\Department;
use App\Models\Faculty;
use App\Services\StudentAcademicRecordService;
use App\Support\StudentFilters;
use Illuminate\Support\Facades\DB;
use App\Services\StudentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentController extends Controller
{
    use ManagesPersonLogin, ScopesCourseAccess;

    public function __construct(private readonly StudentService $studentService) {}

    /**
     * Admins (and support) see every student; teachers and course managers
     * see only the students enrolled in the courses they teach.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $scope = $this->scopedCourseIds($user);
        $filters = StudentFilters::from($request);

        $students = StudentFilters::query($filters, $scope)
            ->withCount(['enrollments' => fn ($q) => $scope === null ? $q : $q->whereIn('course_id', $scope)])
            ->orderByDesc('student_id')
            ->paginate(25)
            ->withQueryString();

        // Header totals: everyone this user may see, whatever the filters.
        $visible = StudentFilters::query([], $scope);
        $stats = [
            'total' => (clone $visible)->count(),
            'active' => $visible->where('status', 'active')->count(),
            'archived' => StudentFilters::query(['status' => 'archived'], $scope)->count(),
        ];

        // Filter options, all from the database (teachers only see their own courses).
        $options = [
            'years' => AcademicYear::orderByDesc('start_date')->get(['academic_year_id', 'year_name']),
            'semesters' => DB::table('semesters')
                ->leftJoin('academic_years', 'academic_years.academic_year_id', '=', 'semesters.academic_year_id')
                ->orderByDesc('academic_years.start_date')->orderBy('semesters.semester_name')
                ->get(['semesters.semester_id', 'semesters.semester_name', 'semesters.academic_year_id', 'academic_years.year_name']),
            'faculties' => Faculty::orderBy('faculty_name')->get(['faculty_id', 'faculty_name']),
            'departments' => Department::orderBy('department_name')->get(['department_id', 'department_name', 'faculty_id']),
            'courses' => Course::query()->when($scope !== null, fn ($q) => $q->whereIn('course_id', $scope))
                ->orderBy('course_code')->get(['course_id', 'course_code', 'course_name']),
            'statuses' => Student::query()->whereNotNull('status')->distinct()->orderBy('status')->pluck('status')
                ->push('archived')->unique()->values(),
        ];

        return view('students.index', [
            'students' => $students,
            'stats' => $stats,
            'filters' => $filters,
            'options' => $options,
            'canPrint' => false,
            'printLimit' => (int) config('academic.bulk_print_limit', 200),
        ]);
    }

    /**
     * Student details (read-only). Teachers may open only students enrolled in
     * their courses and see only those courses' records; personal contact data
     * (phone, address, date of birth) is shown only to unscoped staff.
     */
    public function show(Request $request, Student $student, StudentAcademicRecordService $records): View
    {
        $user = $request->user();
        abort_unless($this->canSeeStudent($user, $student), 403, 'This student is not in any of your courses.');

        $scope = $this->scopedCourseIds($user);
        $record = $records->build($student, $scope);

        return view('students.show', [
            'student' => $student,
            'record' => $record,
            'scoped' => $scope !== null,
            'canSeePersonal' => $scope === null,
            'canPrint' => false,
        ]);
    }

    public function create(): View
    {
        $studentCode = $this->studentService->generateCode();
        $canCreateLogin = $this->canCreateLogin();

        return view('students.create', compact('studentCode', 'canCreateLogin'));
    }

    public function store(StoreStudentRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $withLogin = $data['create_account'] && $this->canCreateLogin();

        $student = DB::transaction(function () use ($data, $withLogin) {
            $student = $this->studentService->create($data);

            if ($withLogin) {
                $this->createLogin($student, $data['password'], 'student');
            }

            return $student;
        });

        $message = $withLogin
            ? __('បានបន្ថែមនិស្សិត :student_code និងគណនីចូលគេហទំព័រនិស្សិត (:email) ដោយជោគជ័យ។', ['student_code' => $student->student_code, 'email' => $student->email])
            : __('បានបន្ថែមនិស្សិត :student_code ដោយជោគជ័យ។', ['student_code' => $student->student_code]);

        return redirect()->route('students.index')->with('success', $message);
    }

    public function edit(Student $student): View
    {
        $student->loadCount('enrollments');
        $linkedUser = $this->linkedUser($student);
        $canCreateLogin = $this->canCreateLogin();

        return view('students.edit', compact('student', 'linkedUser', 'canCreateLogin'));
    }

    public function update(UpdateStudentRequest $request, Student $student): RedirectResponse
    {
        $data = $request->validated();
        $linkedUser = $this->linkedUser($student);
        $withLogin = ! $linkedUser && $data['create_account'] && $this->canCreateLogin();

        DB::transaction(function () use ($student, $data, $linkedUser, $withLogin) {
            $this->studentService->update($student, $data);
            $student->refresh();

            if ($linkedUser) {
                // Keep the student-portal login in step with the record (they are linked by email).
                $this->syncLogin($student, $linkedUser);
            } elseif ($withLogin) {
                $this->createLogin($student, $data['password'], 'student');
            }
        });

        return redirect()->route('students.index')->with('success', __('បានកែប្រែព័ត៌មាននិស្សិត :student_code ដោយជោគជ័យ។', ['student_code' => $student->student_code]));
    }

    /** "Delete" archives: the student and all their academic history are kept. */
    public function destroy(Request $request, Student $student): RedirectResponse
    {
        $this->studentService->archive($student, $request->user());

        return redirect()->route('students.index')
            ->with('success', __('បានរក្សាទុកនិស្សិត :student_code ក្នុងបណ្ណសារ។ ប្រវត្តិសិក្សាទាំងអស់នៅដដែល ហើយអាចស្ដារវិញបាន។', ['student_code' => $student->student_code]));
    }

    public function restore(Request $request, Student $student): RedirectResponse
    {
        $this->studentService->restore($student, $request->user());

        return redirect()->route('students.show', $student)
            ->with('success', __('បានស្ដារនិស្សិត :student_code វិញ។ គណនីចូលប្រើអាចប្រើបានវិញ។', ['student_code' => $student->student_code]));
    }
}
