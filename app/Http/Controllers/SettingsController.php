<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\Semester;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** System settings: institution details, student self-registration, calendar reminders. */
class SettingsController extends Controller
{
    public const KEYS = [
        'institution.name' => 'LearnCore University',
        'institution.name_kh' => 'សាកលវិទ្យាល័យ LearnCore',
        'institution.email' => null,
        'institution.phone' => null,
        'institution.address' => null,
        'calendar.reminder_days' => 1,
    ];

    public function index(Request $request): View
    {
        $values = ['registration.mode' => Setting::registrationMode()];
        foreach (self::KEYS as $key => $default) {
            $values[$key] = Setting::get($key, $default);
        }

        return view('settings.index', [
            'values' => $values,
            'canUpdate' => $request->user()->hasPermission('settings.update'),
            'pendingAccounts' => User::where('account_status', User::ACCOUNT_PENDING)->count(),
            'activeYear' => AcademicYear::where('is_active', true)->first(),
            'activeSemester' => Semester::with('academicYear')->where('is_active', true)->first(),
            'counts' => [
                'years' => AcademicYear::count(),
                'semesters' => Semester::count(),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'registration_mode' => ['required', Rule::in(Setting::REGISTRATION_MODES)],
            'institution_name' => ['required', 'string', 'max:150'],
            'institution_name_kh' => ['nullable', 'string', 'max:150'],
            'institution_email' => ['nullable', 'email', 'max:150'],
            'institution_phone' => ['nullable', 'string', 'max:50'],
            'institution_address' => ['nullable', 'string', 'max:300'],
            'calendar_reminder_days' => ['required', 'integer', 'min:0', 'max:14'],
        ]);

        $new = [
            'registration.mode' => $data['registration_mode'],
            'institution.name' => $data['institution_name'],
            'institution.name_kh' => $data['institution_name_kh'] ?? null,
            'institution.email' => $data['institution_email'] ?? null,
            'institution.phone' => $data['institution_phone'] ?? null,
            'institution.address' => $data['institution_address'] ?? null,
            'calendar.reminder_days' => (int) $data['calendar_reminder_days'],
        ];

        $old = [];
        $changed = [];
        foreach ($new as $key => $value) {
            $before = $key === 'registration.mode' ? Setting::registrationMode() : Setting::get($key, self::KEYS[$key] ?? null);
            if ($before !== $value) {
                $old[$key] = $before;
                $changed[$key] = $value;
                Setting::put($key, $value, $request->user());
            }
        }
        if ($changed) {
            AuditLog::record('settings.updated', null, 'Updated system settings: '.implode(', ', array_keys($changed)), $old, $changed);
        }

        return back()->with('success', $changed ? 'បានរក្សាទុកការកំណត់។' : 'គ្មានការផ្លាស់ប្ដូរ។');
    }
}
