<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\Semester;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** System settings: institution details and calendar reminders. */
class SettingsController extends Controller
{
    public const KEYS = [
        'institution.name' => null,     // defaults come from config/academic.php (see Setting::institution())
        'institution.name_kh' => null,
        'institution.email' => null,
        'institution.phone' => null,
        'institution.address' => null,
        'calendar.reminder_days' => 1,
    ];

    public function index(Request $request): View
    {
        $values = [];
        foreach (self::KEYS as $key => $default) {
            $values[$key] = Setting::get($key, $default);
        }
        $inst = Setting::institution();
        $values['institution.name'] ??= $inst['name_en'];
        $values['institution.name_kh'] ??= $inst['name_kh'];
        $values['institution.address'] ??= $inst['address'];

        return view('settings.index', [
            'values' => $values,
            'canUpdate' => $request->user()->hasPermission('settings.update'),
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
            'institution_name' => ['required', 'string', 'max:150'],
            'institution_name_kh' => ['nullable', 'string', 'max:150'],
            'institution_email' => ['nullable', 'email', 'max:150'],
            'institution_phone' => ['nullable', 'string', 'max:50'],
            'institution_address' => ['nullable', 'string', 'max:300'],
            'calendar_reminder_days' => ['required', 'integer', 'min:0', 'max:14'],
        ]);

        $new = [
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
            $before = match ($key) {
                'institution.name' => Setting::institution()['name_en'],
                'institution.name_kh' => Setting::institution()['name_kh'],
                default => Setting::get($key, self::KEYS[$key] ?? null),
            };
            if ($before !== $value) {
                $old[$key] = $before;
                $changed[$key] = $value;
                Setting::put($key, $value, $request->user());
            }
        }
        if ($changed) {
            AuditLog::record('settings.updated', null, 'Updated system settings: '.implode(', ', array_keys($changed)), $old, $changed);
        }

        return back()->with('success', $changed ? __('បានរក្សាទុកការកំណត់។') : __('គ្មានការផ្លាស់ប្ដូរ។'));
    }
}
