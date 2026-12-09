@extends('layouts.master')

@section('title', 'ការកំណត់ប្រព័ន្ធ | LMS')

@push('styles')
    <link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
    <style>
        .set-grid { display: grid; grid-template-columns: minmax(0, 2fr) minmax(0, 1fr); gap: 18px; align-items: start; }
        @media (max-width: 991.98px) { .set-grid { grid-template-columns: 1fr; } }
        .reg-modes { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
        @media (max-width: 767.98px) { .reg-modes { grid-template-columns: 1fr; } }
        .reg-modes label { margin: 0; cursor: pointer; }
        .reg-modes input { position: absolute; opacity: 0; }
        .reg-modes .box { display: block; height: 100%; padding: 14px; border: 1.5px solid #e5e7eb; border-radius: 14px; transition: all .15s; }
        .reg-modes .box b { display: flex; align-items: center; gap: 8px; color: #1e293b; }
        .reg-modes .box small { display: block; margin-top: 6px; color: #64748b; font-size: 12.5px; line-height: 1.5; }
        .reg-modes input:checked + .box { border-color: #0568a0; background: #f5faff; box-shadow: 0 0 0 3px #d6ecf8; }
        .reg-modes input:focus-visible + .box { outline: 2px solid #0568a0; outline-offset: 2px; }
        .reg-modes input:disabled + .box { cursor: not-allowed; opacity: .75; }
        .set-section { font-size: 13px; font-weight: 700; color: #0568a0; text-transform: uppercase; letter-spacing: .04em; margin: 4px 0 12px; }
        .set-link { display: flex; align-items: center; gap: 12px; padding: 12px 16px; border-bottom: 1px solid #f1f5f9; color: inherit; text-decoration: none; }
        .set-link:hover { background: #f8fafc; text-decoration: none; color: inherit; }
        .set-link i.ic { width: 36px; height: 36px; border-radius: 10px; background: #eef7fc; color: #0568a0; display: flex; align-items: center; justify-content: center; }
        .set-link .b { flex: 1; }
        .set-link small { display: block; color: #64748b; }
    </style>
@endpush

@section('content')
<div class="lms-page">
    @include('partials.lms.head', ['icon' => 'fa-cog', 'title' => 'ការកំណត់ប្រព័ន្ធ', 'subtitle' => 'ព័ត៌មានស្ថាប័ន ការចុះឈ្មោះនិស្សិត និងការរំលឹក (System settings)'])

    @unless ($canUpdate)
        <div class="alert alert-info" style="border-radius:14px"><i class="fas fa-lock mr-1"></i> អ្នកអាចមើលបានតែប៉ុណ្ណោះ — មានតែ Super Admin ទេដែលអាចកែការកំណត់។</div>
    @endunless

    <div class="set-grid">
        <form method="POST" action="{{ route('settings.update') }}" class="lms-card">
            @csrf @method('PUT')
            <fieldset @disabled(! $canUpdate) class="lms-card-body">
                <div class="set-section">ការចុះឈ្មោះគណនីនិស្សិត (Self-registration)</div>
                <div class="reg-modes" role="radiogroup">
                    @foreach ([
                        'open' => ['fa-door-open', 'បើកចំហ', 'Open', 'អ្នកណាក៏អាចបង្កើតគណនី ហើយចូលប្រើបានភ្លាម។'],
                        'approval' => ['fa-user-check', 'ត្រូវការអនុម័ត', 'Approval', 'គណនីថ្មីរង់ចាំអ្នកគ្រប់គ្រងអនុម័តមុនពេលចូលប្រើ។'],
                        'closed' => ['fa-door-closed', 'បិទ', 'Closed', 'មិនអនុញ្ញាតឱ្យចុះឈ្មោះខ្លួនឯង — តែអ្នកគ្រប់គ្រងបង្កើតគណនី។'],
                    ] as $mode => [$icon, $kh, $en, $help])
                        <label>
                            <input type="radio" name="registration_mode" value="{{ $mode }}" @checked(old('registration_mode', $values['registration.mode']) === $mode)>
                            <span class="box"><b><i class="fas {{ $icon }}" aria-hidden="true"></i> {{ $kh }} <span class="lms-muted" style="font-weight:500">({{ $en }})</span></b><small>{{ $help }}</small></span>
                        </label>
                    @endforeach
                </div>
                @if ($pendingAccounts)
                    <div class="mt-2 small"><i class="fas fa-hourglass-half text-warning"></i> មានគណនី <b>{{ $pendingAccounts }}</b> កំពុងរង់ចាំអនុម័ត —
                        @perm('users.view')<a href="{{ route('users.index', ['account' => 'pending']) }}">ពិនិត្យឥឡូវ</a>@endperm</div>
                @endif

                <hr class="my-4">
                <div class="set-section">ព័ត៌មានស្ថាប័ន (Institution)</div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="institution_name">ឈ្មោះ (English) <span class="text-danger">*</span></label>
                        <input type="text" name="institution_name" id="institution_name" class="form-control @error('institution_name') is-invalid @enderror" value="{{ old('institution_name', $values['institution.name']) }}" required maxlength="150">
                    </div>
                    <div class="form-group col-md-6">
                        <label for="institution_name_kh">ឈ្មោះ (ខ្មែរ)</label>
                        <input type="text" name="institution_name_kh" id="institution_name_kh" class="form-control" value="{{ old('institution_name_kh', $values['institution.name_kh']) }}" maxlength="150">
                    </div>
                    <div class="form-group col-md-6">
                        <label for="institution_email">អ៊ីមែល</label>
                        <input type="email" name="institution_email" id="institution_email" class="form-control @error('institution_email') is-invalid @enderror" value="{{ old('institution_email', $values['institution.email']) }}" maxlength="150">
                    </div>
                    <div class="form-group col-md-6">
                        <label for="institution_phone">ទូរស័ព្ទ</label>
                        <input type="text" name="institution_phone" id="institution_phone" class="form-control" value="{{ old('institution_phone', $values['institution.phone']) }}" maxlength="50">
                    </div>
                    <div class="form-group col-12">
                        <label for="institution_address">អាសយដ្ឋាន</label>
                        <input type="text" name="institution_address" id="institution_address" class="form-control" value="{{ old('institution_address', $values['institution.address']) }}" maxlength="300">
                    </div>
                </div>

                <hr class="my-4">
                <div class="set-section">ការរំលឹកប្រតិទិន (Calendar reminders)</div>
                <div class="form-row align-items-end">
                    <div class="form-group col-md-4 mb-0">
                        <label for="calendar_reminder_days">រំលឹកមុន (ថ្ងៃ)</label>
                        <input type="number" name="calendar_reminder_days" id="calendar_reminder_days" class="form-control" min="0" max="14" value="{{ old('calendar_reminder_days', $values['calendar.reminder_days']) }}" required>
                    </div>
                    <div class="col-md-8 small lms-muted">ការជូនដំណឹងក្នុងកណ្ដឹង មុនការប្រឡង និងថ្ងៃផុតកំណត់ (0 = បិទ)។ ដំណើរការដោយ <span class="lms-code">php artisan schedule:run</span>។</div>
                </div>
            </fieldset>
            @if ($canUpdate)
                <div class="lms-card-body text-right" style="border-top:1px solid #f1f5f9">
                    <button type="submit" class="btn-lms"><i class="fas fa-save" aria-hidden="true"></i> រក្សាទុកការកំណត់</button>
                </div>
            @endif
        </form>

        <div>
            <div class="lms-card">
                <div class="lms-card-head"><h3><i class="fas fa-university text-primary mr-1" aria-hidden="true"></i> រចនាសម្ព័ន្ធសិក្សា</h3></div>
                @perm('academics.view')
                    <a href="{{ route('academic-years.index') }}" class="set-link"><i class="fas fa-calendar ic" aria-hidden="true"></i><span class="b">ឆ្នាំសិក្សា <small>សកម្ម៖ {{ $activeYear?->year_name ?? '—' }} · សរុប {{ $counts['years'] }}</small></span><i class="fas fa-chevron-right lms-muted"></i></a>
                    <a href="{{ route('semesters.index') }}" class="set-link"><i class="fas fa-columns ic" aria-hidden="true"></i><span class="b">ឆមាស <small>សកម្ម៖ {{ $activeSemester?->label ?? '—' }} · សរុប {{ $counts['semesters'] }}</small></span><i class="fas fa-chevron-right lms-muted"></i></a>
                    <a href="{{ route('faculties.index') }}" class="set-link"><i class="fas fa-building ic" aria-hidden="true"></i><span class="b">មហាវិទ្យាល័យ</span><i class="fas fa-chevron-right lms-muted"></i></a>
                    <a href="{{ route('departments.index') }}" class="set-link"><i class="fas fa-sitemap ic" aria-hidden="true"></i><span class="b">ដេប៉ាតឺម៉ង់</span><i class="fas fa-chevron-right lms-muted"></i></a>
                @endperm
                @perm('calendar.view')
                    <a href="{{ route('calendar.index') }}" class="set-link"><i class="fas fa-calendar-alt ic" aria-hidden="true"></i><span class="b">ប្រតិទិនសិក្សា</span><i class="fas fa-chevron-right lms-muted"></i></a>
                @endperm
            </div>
            <div class="lms-card mt-3">
                <div class="lms-card-head"><h3><i class="fas fa-shield-alt text-primary mr-1" aria-hidden="true"></i> សុវត្ថិភាព</h3></div>
                @perm('roles.view')
                    <a href="{{ route('admin.roles.index') }}" class="set-link"><i class="fas fa-user-shield ic" aria-hidden="true"></i><span class="b">តួនាទី និងសិទ្ធិ</span><i class="fas fa-chevron-right lms-muted"></i></a>
                @endperm
                @perm('audit.view')
                    <a href="{{ route('audit-logs.index') }}" class="set-link"><i class="fas fa-history ic" aria-hidden="true"></i><span class="b">កំណត់ហេតុសកម្មភាព <small>Audit log</small></span><i class="fas fa-chevron-right lms-muted"></i></a>
                @endperm
            </div>
        </div>
    </div>
</div>
@endsection
