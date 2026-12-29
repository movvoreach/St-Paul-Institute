<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesPersonLogin;
use App\Http\Requests\StoreTeacherRequest;
use App\Http\Requests\UpdateTeacherRequest;
use App\Models\Teacher;
use App\Services\TeacherService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TeacherController extends Controller
{
    use ManagesPersonLogin;

    public function __construct(private readonly TeacherService $teacherService) {}

    public function index(Request $request): View
    {
        $teachers = $this->teacherService->getAll();
        return view('teachers.index', compact('teachers'));
    }

    public function create(): View
    {
        $teacherCode = $this->teacherService->generateCode();
        $canCreateLogin = $this->canCreateLogin();

        return view('teachers.create', compact('teacherCode', 'canCreateLogin'));
    }

    public function store(StoreTeacherRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $withLogin = $data['create_account'] && $this->canCreateLogin();

        $teacher = DB::transaction(function () use ($data, $withLogin) {
            $teacher = $this->teacherService->create($data);

            if ($withLogin) {
                $this->createLogin($teacher, $data['password'], 'instructor');
            }

            return $teacher;
        });

        $message = $withLogin
            ? __('បានបង្កើតគ្រូ :teacher_code និងគណនីចូលប្រព័ន្ធ (:email) ដោយជោគជ័យ។', ['teacher_code' => $teacher->teacher_code, 'email' => $teacher->email])
            : __('បានបង្កើតគ្រូ :teacher_code ដោយជោគជ័យ។', ['teacher_code' => $teacher->teacher_code]);

        return redirect()->route('teachers.index')->with('success', $message);
    }

    public function edit(Teacher $teacher): View
    {
        $teacher->loadCount('courses');
        $linkedUser = $this->linkedUser($teacher);
        $canCreateLogin = $this->canCreateLogin();

        return view('teachers.edit', compact('teacher', 'linkedUser', 'canCreateLogin'));
    }

    public function update(UpdateTeacherRequest $request, Teacher $teacher): RedirectResponse
    {
        $data = $request->validated();
        $linkedUser = $this->linkedUser($teacher);
        $withLogin = ! $linkedUser && $data['create_account'] && $this->canCreateLogin();

        DB::transaction(function () use ($teacher, $data, $linkedUser, $withLogin) {
            $this->teacherService->update($teacher, $data);
            $teacher->refresh();

            if ($linkedUser) {
                // Keep the login in step with the teacher record (they are linked by email).
                $this->syncLogin($teacher, $linkedUser);
            } elseif ($withLogin) {
                $this->createLogin($teacher, $data['password'], 'instructor');
            }
        });

        return redirect()->route('teachers.index')->with('success', __('បានកែប្រែព័ត៌មានគ្រូ :teacher_code ដោយជោគជ័យ។', ['teacher_code' => $teacher->teacher_code]));
    }

    public function destroy(Teacher $teacher): RedirectResponse
    {
        $this->teacherService->delete($teacher);
        return redirect()->route('teachers.index')->with('success', 'Teacher deleted successfully.');
    }
}
