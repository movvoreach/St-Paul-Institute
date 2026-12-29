@extends('layouts.master')

@section('title', __('ប្រវត្តិរូបអ្នកប្រើប្រាស់ | LMS'))

@section('content')
@php
    $khmerName   = $user->khmer_name ?: '';
    $latinName   = $user->latin_name ?: '';
    $displayName = $khmerName ?: ($latinName ?: ($user->name ?? ''));

    $initialsSource = trim($latinName !== '' ? $latinName : ($khmerName !== '' ? $khmerName : ($user->email ?? '')));
    $initials = $initialsSource === '' ? '?' : \Illuminate\Support\Str::upper(
        collect(preg_split('/[\s._-]+/u', $initialsSource))->filter()
            ->map(fn ($part) => mb_substr($part, 0, 1))->take(2)->implode('')
    );

    $roleStyles = [
        'super-admin'    => ['badge' => 'badge-danger',    'icon' => 'fa-user-shield'],
        'admin'          => ['badge' => 'badge-primary',   'icon' => 'fa-user-shield'],
        'instructor'     => ['badge' => 'badge-info',      'icon' => 'fa-chalkboard-teacher'],
        'teacher'        => ['badge' => 'badge-info',      'icon' => 'fa-chalkboard-teacher'],
        'course-manager' => ['badge' => 'badge-warning',   'icon' => 'fa-layer-group'],
        'reviewer'       => ['badge' => 'badge-secondary', 'icon' => 'fa-clipboard-check'],
        'support'        => ['badge' => 'badge-dark',      'icon' => 'fa-headset'],
    ];
    $roleStyle = function ($slug) use ($roleStyles) {
        foreach ($roleStyles as $key => $style) {
            if (str_contains((string) $slug, $key)) {
                return $style;
            }
        }
        return ['badge' => 'badge-light border text-dark', 'icon' => 'fa-user-tag'];
    };

    $userRoles  = $user->roles;
    $isVerified = ! is_null($user->email_verified_at);

    /* Which tab to open: ?tab=..., or the tab whose form has errors. */
    $tab = request('tab', 'profile');
    if ($errors->getBag('profile')->any()) { $tab = 'profile'; }
    if ($errors->getBag('password')->any() || $errors->getBag('sessions')->any()) { $tab = 'security'; }
    if (! in_array($tab, ['profile', 'security', 'permissions'], true)) { $tab = 'profile'; }

    $pe = $errors->getBag('profile');
    $pw = $errors->getBag('password');
    $se = $errors->getBag('sessions');
    $av = $errors->getBag('avatar');

    $actionLabels = [
        'view' => __('មើល'), 'create' => __('បង្កើត'), 'update' => __('កែប្រែ'), 'delete' => __('លុប'),
        'publish' => __('ផ្សព្វផ្សាយ'), 'archive' => __('ទុកក្នុងបណ្ណសារ'), 'export' => __('នាំចេញ'), 'reorder' => __('តម្រៀប'),
        'download' => __('ទាញយក'), 'grade' => __('ដាក់ពិន្ទុ'), 'manage' => __('គ្រប់គ្រង'), 'assign' => __('ផ្តល់សិទ្ធិ'),
        'verify' => __('ផ្ទៀងផ្ទាត់'), 'view_own' => __('មើលផ្ទាល់ខ្លួន'),
    ];
@endphp

<section class="content-header px-0">
    <div class="container-fluid px-0">
        <div class="row mb-2 align-items-center">
            <div class="col-sm-7">
                <h1 class="mb-1">{{ __('ប្រវត្តិរូបរបស់ខ្ញុំ (My Profile)') }}</h1>
                <p class="text-muted mb-0">{{ __('ព័ត៌មានផ្ទាល់ខ្លួន សុវត្ថិភាព និងសិទ្ធិនៃគណនីរបស់អ្នក។') }}</p>
            </div>
            <div class="col-sm-5">
                <ol class="breadcrumb float-sm-right mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('ផ្ទាំងគ្រប់គ្រង') }}</a></li>
                    <li class="breadcrumb-item active">{{ __('ប្រវត្តិរូប') }}</li>
                </ol>
            </div>
        </div>
    </div>
</section>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle mr-2" aria-hidden="true"></i>{{ session('success') }}
        <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
    </div>
@endif

<div class="row">
    {{-- ================= LEFT: IDENTITY CARD ================= --}}
    <div class="col-xl-4 col-lg-5">
        <div class="card profile-card mb-4">
            <div class="profile-cover"></div>
            <div class="profile-identity">
                <div class="profile-avatar-wrap">
                    <div class="profile-avatar">
                        @if($user->avatar_url)
                            <img src="{{ $user->avatar_url }}" alt="{{ __('រូបភាពប្រវត្តិរូបរបស់') }} {{ $displayName }}" id="avatar-preview">
                        @else
                            <span class="profile-avatar-initials" id="avatar-initials" aria-hidden="true">{{ $initials }}</span>
                            <img src="" alt="" id="avatar-preview" class="d-none">
                        @endif
                    </div>
                    <label for="avatar-input" class="avatar-edit" title="{{ __('ប្តូររូបភាព (Change photo)') }}">
                        <i class="fas fa-camera" aria-hidden="true"></i>
                        <span class="sr-only">{{ __('ប្តូររូបភាព') }}</span>
                    </label>
                </div>

                <h2 class="profile-name">{{ $displayName ?: '—' }}</h2>
                @if($latinName !== '' && $latinName !== $khmerName)
                    <p class="profile-subname">{{ $latinName }}</p>
                @endif

                <div class="profile-badge-list">
                    @forelse($userRoles as $role)
                        @php $style = $roleStyle($role->slug ?? $role->name); @endphp
                        <span class="badge {{ $style['badge'] }} profile-role-badge">
                            <i class="fas {{ $style['icon'] }} mr-1" aria-hidden="true"></i>{{ $role->name }}
                        </span>
                    @empty
                        <span class="badge badge-light border text-muted profile-role-badge">{{ __('មិនទាន់កំណត់តួនាទី') }}</span>
                    @endforelse
                </div>

                {{-- Photo upload: picked file previews instantly, then Save / Cancel appear. --}}
                <form action="{{ route('profile.avatar') }}" method="POST" enctype="multipart/form-data" id="avatar-form" class="mt-3">
                    @csrf
                    <input type="file" name="avatar" id="avatar-input" accept="image/png,image/jpeg,image/webp" class="d-none">
                    <div id="avatar-actions" class="d-none">
                        <p class="profile-note mb-2" id="avatar-filename"></p>
                        <button type="submit" class="btn btn-primary btn-sm px-3"><i class="fas fa-upload mr-1" aria-hidden="true"></i>{{ __('រក្សាទុករូបភាព') }}</button>
                        <button type="button" class="btn btn-light border btn-sm" id="avatar-cancel">{{ __('បោះបង់') }}</button>
                    </div>
                    @if($av->any())
                        <div class="text-danger small mt-2" role="alert">{{ $av->first('avatar') }}</div>
                    @endif
                </form>
                @if($user->avatar_url)
                    <form action="{{ route('profile.avatar.destroy') }}" method="POST" class="mt-2" id="avatar-remove-form"
                          onsubmit="return confirm(@js(__('លុបរូបភាពប្រវត្តិរូប?')));">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-link btn-sm text-danger p-0"><i class="far fa-trash-alt mr-1" aria-hidden="true"></i>{{ __('លុបរូបភាព') }}</button>
                    </form>
                @else
                    <p class="profile-note mt-2 mb-0">{{ __('JPG, PNG ឬ WEBP · មិនលើស 5MB') }}</p>
                @endif
            </div>

            <div class="profile-stats">
                <div class="profile-stat">
                    <span class="profile-stat-value">{{ count($granted) }}</span>
                    <span class="profile-stat-label">{{ __('សិទ្ធិ') }}</span>
                </div>
                <div class="profile-stat">
                    <span class="profile-stat-value">{{ $sessions->count() }}</span>
                    <span class="profile-stat-label">{{ __('ឧបករណ៍') }}</span>
                </div>
                <div class="profile-stat">
                    <span class="profile-stat-value">{{ $user->created_at ? $user->created_at->diffInDays(now()) >= 365 ? floor($user->created_at->diffInDays(now()) / 365) . 'y' : (int) $user->created_at->diffInDays(now()) . 'd' : '—' }}</span>
                    <span class="profile-stat-label">{{ __('សមាជិកភាព') }}</span>
                </div>
            </div>

            <div class="card-body py-2">
                <div class="account-row">
                    <span class="account-label"><i class="far fa-envelope" aria-hidden="true"></i> {{ __('អ៊ីមែល') }}</span>
                    <span class="account-value">{{ $user->email }}</span>
                </div>
                <div class="account-row">
                    <span class="account-label"><i class="fas fa-shield-alt" aria-hidden="true"></i> {{ __('ស្ថានភាព') }}</span>
                    <span class="account-value">
                        @if($isVerified)
                            <span class="text-success"><i class="fas fa-check-circle mr-1" aria-hidden="true"></i>{{ __('បានផ្ទៀងផ្ទាត់') }}</span>
                        @else
                            <span class="text-warning"><i class="fas fa-exclamation-circle mr-1" aria-hidden="true"></i>{{ __('មិនទាន់ផ្ទៀងផ្ទាត់') }}</span>
                        @endif
                    </span>
                </div>
                <div class="account-row">
                    <span class="account-label"><i class="far fa-calendar-plus" aria-hidden="true"></i> {{ __('ចូលរួមពី') }}</span>
                    <span class="account-value">{{ $user->created_at ? $user->created_at->format('d/m/Y') : '—' }}</span>
                </div>
                <div class="account-row">
                    <span class="account-label"><i class="fas fa-history" aria-hidden="true"></i> {{ __('កែប្រែចុងក្រោយ') }}</span>
                    <span class="account-value">{{ $user->updated_at ? $user->updated_at->diffForHumans() : '—' }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- ================= RIGHT: TABS ================= --}}
    <div class="col-xl-8 col-lg-7">
        <div class="card profile-card mb-4">
            <div class="profile-tabs-wrap">
                <ul class="nav profile-tabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link {{ $tab === 'profile' ? 'active' : '' }}" id="tab-profile-link" data-toggle="tab" href="#tab-profile" role="tab" aria-controls="tab-profile" aria-selected="{{ $tab === 'profile' ? 'true' : 'false' }}">
                            <i class="fas fa-user-edit" aria-hidden="true"></i> {{ __('ព័ត៌មានផ្ទាល់ខ្លួន') }}
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ $tab === 'security' ? 'active' : '' }}" id="tab-security-link" data-toggle="tab" href="#tab-security" role="tab" aria-controls="tab-security" aria-selected="{{ $tab === 'security' ? 'true' : 'false' }}">
                            <i class="fas fa-lock" aria-hidden="true"></i> {{ __('សុវត្ថិភាព') }}
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ $tab === 'permissions' ? 'active' : '' }}" id="tab-permissions-link" data-toggle="tab" href="#tab-permissions" role="tab" aria-controls="tab-permissions" aria-selected="{{ $tab === 'permissions' ? 'true' : 'false' }}">
                            <i class="fas fa-key" aria-hidden="true"></i> {{ __('សិទ្ធិរបស់ខ្ញុំ') }} <span class="tab-count">{{ count($granted) }}</span>
                        </a>
                    </li>
                </ul>
            </div>

            <div class="tab-content">
                {{-- ---------- TAB: PERSONAL INFO ---------- --}}
                <div class="tab-pane fade {{ $tab === 'profile' ? 'show active' : '' }}" id="tab-profile" role="tabpanel" aria-labelledby="tab-profile-link">
                    <form action="{{ route('profile.update') }}" method="POST" id="profile-form" class="js-dirty-form">
                        @csrf
                        @method('PUT')
                        <div class="card-body">
                            <h3 class="profile-section-title">{{ __('ឈ្មោះ (Name)') }}</h3>
                            <div class="row">
                                @foreach([
                                    ['first_name', __('នាមខ្លួនខ្មែរ'), 'First name (Khmer)', __('ឧ. សុវណ្ណ'), true],
                                    ['last_name', __('នាមត្រកូលខ្មែរ'), 'Last name (Khmer)', __('ឧ. សុខ'), false],
                                    ['first_name_latin', __('នាមខ្លួនឡាតាំង'), 'First name (Latin)', 'e.g. Sovann', true],
                                    ['last_name_latin', __('នាមត្រកូលឡាតាំង'), 'Last name (Latin)', 'e.g. Sok', false],
                                ] as [$field, $kh, $en, $placeholder, $required])
                                    <div class="col-md-6 form-group">
                                        <label for="{{ $field }}">{{ $kh }} <small class="text-muted">{{ $en }}</small> @if($required)<span class="text-danger">*</span>@endif</label>
                                        <input type="text" id="{{ $field }}" name="{{ $field }}" maxlength="100"
                                               class="form-control {{ $pe->has($field) ? 'is-invalid' : '' }}"
                                               value="{{ old($field, $user->$field) }}" placeholder="{{ $placeholder }}" @if($required) required @endif>
                                        @if($pe->has($field))<span class="invalid-feedback">{{ $pe->first($field) }}</span>@endif
                                    </div>
                                @endforeach
                            </div>

                            <hr class="profile-divider">
                            <h3 class="profile-section-title">{{ __('ទំនាក់ទំនង (Contact)') }}</h3>
                            <div class="form-group">
                                <label for="email">{{ __('អ៊ីមែល') }} <small class="text-muted">{{ __('Email · ប្រើសម្រាប់ចូលប្រព័ន្ធ') }}</small> <span class="text-danger">*</span></label>
                                <input type="email" id="email" name="email" maxlength="255" autocomplete="email" required
                                       class="form-control {{ $pe->has('email') ? 'is-invalid' : '' }}"
                                       value="{{ old('email', $user->email) }}" data-original="{{ $user->email }}">
                                @if($pe->has('email'))<span class="invalid-feedback">{{ $pe->first('email') }}</span>@endif
                            </div>

                            {{-- Shown only when the email is being changed. --}}
                            <div class="form-group email-confirm {{ $pe->has('current_password') || strcasecmp((string) old('email', $user->email), (string) $user->email) !== 0 ? '' : 'd-none' }}" id="email-confirm">
                                <div class="profile-callout">
                                    <i class="fas fa-shield-alt" aria-hidden="true"></i>
                                    <div class="flex-grow-1">
                                        <label for="profile_current_password" class="mb-1">{{ __('បញ្ជាក់ដោយលេខសម្ងាត់បច្ចុប្បន្ន') }} <span class="text-danger">*</span></label>
                                        <p class="profile-note mb-2">{{ __('ការប្តូរអ៊ីមែលចូលប្រព័ន្ធ តម្រូវឲ្យបញ្ជាក់លេខសម្ងាត់ ហើយអ៊ីមែលថ្មីនឹងត្រូវផ្ទៀងផ្ទាត់ម្តងទៀត។') }}</p>
                                        <input type="password" id="profile_current_password" name="current_password" autocomplete="current-password"
                                               class="form-control {{ $pe->has('current_password') ? 'is-invalid' : '' }}">
                                        @if($pe->has('current_password'))<span class="invalid-feedback">{{ $pe->first('current_password') }}</span>@endif
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="profile-card-footer">
                            <span class="dirty-hint d-none"><i class="fas fa-circle" aria-hidden="true"></i> {{ __('មានការកែប្រែមិនទាន់រក្សាទុក') }}</span>
                            <button type="reset" class="btn btn-light border"><i class="fas fa-undo mr-1" aria-hidden="true"></i>{{ __('បោះបង់') }}</button>
                            <button type="submit" class="btn btn-primary px-4"><i class="fas fa-save mr-1" aria-hidden="true"></i>{{ __('រក្សាទុក') }}</button>
                        </div>
                    </form>
                </div>

                {{-- ---------- TAB: SECURITY ---------- --}}
                <div class="tab-pane fade {{ $tab === 'security' ? 'show active' : '' }}" id="tab-security" role="tabpanel" aria-labelledby="tab-security-link">
                    <form action="{{ route('profile.password') }}" method="POST" id="password-form">
                        @csrf
                        @method('PUT')
                        <div class="card-body">
                            <h3 class="profile-section-title">{{ __('ផ្លាស់ប្តូរលេខសម្ងាត់ (Change Password)') }}</h3>
                            <p class="profile-note mb-4">
                                <i class="fas fa-info-circle mr-1" aria-hidden="true"></i>
                                {{ __('យ៉ាងតិច ៨ តួ មានទាំងអក្សរ និងលេខ។ បន្ទាប់ពីប្តូរ ឧបករណ៍ផ្សេងទៀតនឹងត្រូវចាកចេញ។') }}
                            </p>

                            @foreach([
                                ['current_password', __('លេខសម្ងាត់បច្ចុប្បន្ន'), 'Current password', 'current-password'],
                                ['password', __('លេខសម្ងាត់ថ្មី'), 'New password', 'new-password'],
                                ['password_confirmation', __('បញ្ជាក់លេខសម្ងាត់ថ្មី'), 'Confirm new password', 'new-password'],
                            ] as [$field, $kh, $en, $auto])
                                <div class="form-group">
                                    <label for="pw_{{ $field }}">{{ $kh }} <small class="text-muted">{{ $en }}</small> <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <input type="password" id="pw_{{ $field }}" name="{{ $field }}" autocomplete="{{ $auto }}" required
                                               class="form-control {{ $pw->has($field) ? 'is-invalid' : '' }}">
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-light border js-toggle-password" data-target="#pw_{{ $field }}" aria-pressed="false" title="{{ __('បង្ហាញ/លាក់') }}">
                                                <i class="fas fa-eye" aria-hidden="true"></i><span class="sr-only">{{ __('បង្ហាញ/លាក់លេខសម្ងាត់') }}</span>
                                            </button>
                                        </div>
                                    </div>
                                    @if($pw->has($field))<div class="invalid-feedback d-block">{{ $pw->first($field) }}</div>@endif

                                    @if($field === 'password')
                                        <div class="pw-meter mt-2" aria-hidden="true"><span id="pw-meter-bar"></span></div>
                                        <ul class="pw-rules" id="pw-rules">
                                            <li data-rule="length"><i class="fas fa-circle" aria-hidden="true"></i> {{ __('យ៉ាងតិច ៨ តួ') }}</li>
                                            <li data-rule="letter"><i class="fas fa-circle" aria-hidden="true"></i> {{ __('មានអក្សរ') }}</li>
                                            <li data-rule="number"><i class="fas fa-circle" aria-hidden="true"></i> {{ __('មានលេខ') }}</li>
                                            <li data-rule="mixed"><i class="fas fa-circle" aria-hidden="true"></i> {{ __('អក្សរធំ/តូច ឬនិមិត្តសញ្ញា (ល្អបំផុត)') }}</li>
                                        </ul>
                                    @endif
                                    @if($field === 'password_confirmation')
                                        <small class="form-text" id="pw-match" aria-live="polite"></small>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                        <div class="profile-card-footer">
                            <button type="submit" class="btn btn-primary px-4"><i class="fas fa-key mr-1" aria-hidden="true"></i>{{ __('ប្តូរលេខសម្ងាត់') }}</button>
                        </div>
                    </form>

                    <div class="card-body border-top">
                        <div class="d-flex align-items-center justify-content-between flex-wrap mb-3" style="gap: 8px;">
                            <div>
                                <h3 class="profile-section-title mb-1">{{ __('ឧបករណ៍ដែលបានចូល (Signed-in devices)') }}</h3>
                                <p class="profile-note mb-0">
                                    {{ $sessions->count() }} {{ __('កម្មវិធីរុករក') }}
                                    @if($appTokens > 0) · {{ $appTokens }} {{ __('កម្មវិធីទូរស័ព្ទ/Web portal') }} @endif
                                </p>
                            </div>
                        </div>

                        <div class="device-list">
                            @forelse($sessions as $session)
                                <div class="device-item">
                                    <span class="device-icon"><i class="fas {{ $session->agent['icon'] }}" aria-hidden="true"></i></span>
                                    <div class="device-body">
                                        <div class="device-name">
                                            {{ $session->agent['browser'] }} · {{ $session->agent['platform'] }}
                                            @if($session->current)
                                                <span class="badge badge-success-soft ml-1">{{ __('ឧបករណ៍នេះ') }}</span>
                                            @endif
                                        </div>
                                        <div class="device-meta">
                                            {{ $session->ip ?: '—' }} ·
                                            {{ $session->current ? __('សកម្មឥឡូវនេះ') : $session->last_active->diffForHumans() }}
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <p class="profile-note mb-0">{{ __('មិនមានទិន្នន័យឧបករណ៍ទេ។') }}</p>
                            @endforelse
                        </div>

                        @if($sessions->where('current', false)->count() > 0 || $appTokens > 0)
                            <form action="{{ route('profile.sessions.destroy') }}" method="POST" class="logout-others mt-3">
                                @csrf
                                @method('DELETE')
                                <label for="sessions_password" class="mb-1">{{ __('ចាកចេញពីឧបករណ៍ផ្សេងទៀតទាំងអស់') }}</label>
                                <p class="profile-note mb-2">{{ __('បញ្ចូលលេខសម្ងាត់ដើម្បីបញ្ជាក់។ ឧបករណ៍នេះនៅតែចូលដដែល។') }}</p>
                                <div class="input-group">
                                    <input type="password" id="sessions_password" name="password" autocomplete="current-password" required
                                           placeholder="{{ __('លេខសម្ងាត់') }}" class="form-control {{ $se->has('password') ? 'is-invalid' : '' }}">
                                    <div class="input-group-append">
                                        <button type="submit" class="btn btn-outline-danger"><i class="fas fa-sign-out-alt mr-1" aria-hidden="true"></i>{{ __('ចាកចេញ') }}</button>
                                    </div>
                                </div>
                                @if($se->has('password'))<div class="invalid-feedback d-block">{{ $se->first('password') }}</div>@endif
                            </form>
                        @endif
                    </div>
                </div>

                {{-- ---------- TAB: PERMISSIONS ---------- --}}
                <div class="tab-pane fade {{ $tab === 'permissions' ? 'show active' : '' }}" id="tab-permissions" role="tabpanel" aria-labelledby="tab-permissions-link">
                    <div class="card-body">
                        <p class="profile-note mb-3">
                            <i class="fas fa-info-circle mr-1" aria-hidden="true"></i>
                            {{ __('សិទ្ធិទាំងនេះមកពីតួនាទីរបស់អ្នក') }} ({{ $userRoles->pluck('name')->implode(', ') ?: '—' }}){{ __('។ មានតែ Super Admin ទេដែលអាចផ្លាស់ប្តូរបាន។') }}
                        </p>
                        @forelse($permissionGroups as $group => $slugs)
                            <div class="perm-group">
                                <div class="perm-group-name">{{ $group }} <span>{{ count($slugs) }}</span></div>
                                <div class="perm-chips">
                                    @foreach($slugs as $slug)
                                        @php $action = \Illuminate\Support\Str::after($slug, '.'); @endphp
                                        <span class="perm-chip" title="{{ $slug }}"><i class="fas fa-check" aria-hidden="true"></i>{{ $actionLabels[$action] ?? $action }}</span>
                                    @endforeach
                                </div>
                            </div>
                        @empty
                            <div class="text-center text-muted py-4">{{ __('គណនីនេះមិនទាន់មានសិទ្ធិណាមួយទេ។') }}</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .profile-card {
        background: #fff;
        border: 1px solid #eef1f6;
        border-radius: 12px;
        box-shadow: 0 4px 16px rgba(16, 24, 40, .06);
        overflow: hidden;
    }

    /* ---------- Identity card ---------- */
    .profile-cover {
        height: 92px;
        background: linear-gradient(135deg, #0568a0 0%, #0a3d63 100%);
    }

    .profile-identity {
        padding: 0 20px 20px;
        text-align: center;
    }

    .profile-avatar-wrap {
        position: relative;
        width: 116px;
        margin: -58px auto 12px;
    }

    .profile-avatar {
        width: 116px;
        height: 116px;
        overflow: hidden;
        background: #fff;
        border: 4px solid #fff;
        border-radius: 50%;
        box-shadow: 0 8px 20px rgba(16, 24, 40, .14);
    }

    .profile-avatar img { width: 100%; height: 100%; object-fit: cover; }

    .profile-avatar-initials {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        height: 100%;
        color: #0568a0;
        background: #eef7fc;
        font-size: 38px;
        font-weight: 600;
    }

    .avatar-edit {
        position: absolute;
        right: 2px;
        bottom: 4px;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 34px;
        height: 34px;
        margin: 0;
        color: #fff;
        background: #0568a0;
        border: 3px solid #fff;
        border-radius: 50%;
        cursor: pointer;
        font-size: 13px;
        transition: transform .15s ease, background .15s ease;
    }

    .avatar-edit:hover { background: #045280; transform: scale(1.08); }

    .profile-name {
        margin-bottom: 2px;
        color: #1f2b3a;
        font-size: 1.2rem;
        font-weight: 600;
        word-break: break-word;
    }

    .profile-subname { margin-bottom: 10px; color: #6b7688; font-size: .95rem; }

    .profile-role-badge {
        margin: 0 2px 4px;
        padding: 6px 11px;
        border-radius: 999px;
        font-size: .78rem;
        font-weight: 600;
    }

    .profile-stats {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        border-top: 1px solid #eef1f6;
        border-bottom: 1px solid #eef1f6;
    }

    .profile-stat {
        display: flex;
        flex-direction: column;
        align-items: center;
        padding: 12px 6px;
    }

    .profile-stat + .profile-stat { border-left: 1px solid #eef1f6; }
    .profile-stat-value { color: #1f2b3a; font-size: 1.2rem; font-weight: 700; line-height: 1.2; }
    .profile-stat-label { color: #8a94a6; font-size: .76rem; }

    .account-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 10px 0;
        border-bottom: 1px dashed #edf1f7;
    }

    .account-row:last-child { border-bottom: 0; }
    .account-label { flex: 0 0 auto; color: #7b8698; font-size: .85rem; }
    .account-label i { width: 16px; color: #a3adbd; }

    .account-value {
        min-width: 0;
        color: #2b3646;
        font-size: .88rem;
        font-weight: 600;
        text-align: right;
        word-break: break-word;
    }

    /* ---------- Tabs ---------- */
    .profile-tabs-wrap {
        padding: 0 12px;
        border-bottom: 1px solid #eef1f6;
        overflow-x: auto;
    }

    .profile-tabs { flex-wrap: nowrap; }

    .profile-tabs .nav-link {
        display: flex;
        align-items: center;
        gap: 7px;
        padding: 15px 14px 13px;
        color: #6b7688;
        border-bottom: 2px solid transparent;
        font-size: .92rem;
        font-weight: 600;
        white-space: nowrap;
    }

    .profile-tabs .nav-link:hover { color: #0568a0; }
    .profile-tabs .nav-link.active { color: #0568a0; border-bottom-color: #0568a0; }

    .tab-count {
        padding: 1px 8px;
        color: #0568a0;
        background: #eef7fc;
        border-radius: 999px;
        font-size: .74rem;
    }

    /* ---------- Forms ---------- */
    .profile-section-title { margin-bottom: 14px; color: #22303f; font-size: .98rem; font-weight: 600; }
    .profile-divider { margin: 6px 0 20px; border-top: 1px solid #eef1f6; }
    .profile-note { color: #8a94a6; font-size: .82rem; line-height: 1.6; }

    .profile-card .form-group label { margin-bottom: 6px; color: #334155; font-size: .9rem; font-weight: 600; }
    .profile-card .form-group label small { font-weight: 500; }

    .profile-card .form-control {
        height: auto;
        min-height: 44px;
        padding: .5rem .8rem;
        border-radius: 8px;
        font-size: .95rem;
    }

    .profile-card .input-group .form-control { border-radius: 8px 0 0 8px; }
    .profile-card .input-group .btn { min-height: 44px; border-radius: 0 8px 8px 0; color: #6b7688; }
    .profile-card .invalid-feedback { font-size: .84rem; font-weight: 600; }

    .profile-card-footer {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        flex-wrap: wrap;
        gap: 8px;
        padding: 14px 20px;
        background: #fbfcfe;
        border-top: 1px solid #eef1f6;
    }

    .dirty-hint { margin-right: auto; color: #a26a09; font-size: .82rem; font-weight: 600; }
    .dirty-hint i { font-size: .5rem; vertical-align: middle; }

    .profile-callout {
        display: flex;
        gap: 12px;
        padding: 14px 16px;
        background: #fffaf0;
        border: 1px solid #f6e3b8;
        border-radius: 10px;
    }

    .profile-callout > i { margin-top: 4px; color: #a26a09; }

    /* Password strength */
    .pw-meter { height: 6px; overflow: hidden; background: #eef1f6; border-radius: 999px; }
    .pw-meter span { display: block; width: 0; height: 100%; border-radius: 999px; transition: width .25s ease, background .25s ease; }

    .pw-rules {
        display: flex;
        flex-wrap: wrap;
        gap: 4px 14px;
        margin: 8px 0 0;
        padding: 0;
        list-style: none;
        color: #8a94a6;
        font-size: .8rem;
    }

    .pw-rules i { font-size: .45rem; vertical-align: middle; margin-right: 3px; }
    .pw-rules li.ok { color: #1e7e45; }
    .pw-rules li.ok i::before { content: "\f00c"; font-size: .7rem; }

    /* Devices */
    .device-list { display: flex; flex-direction: column; gap: 8px; }

    .device-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 11px 14px;
        background: #fbfcfe;
        border: 1px solid #eef1f6;
        border-radius: 10px;
    }

    .device-icon {
        display: flex;
        flex: 0 0 38px;
        align-items: center;
        justify-content: center;
        width: 38px;
        height: 38px;
        color: #0568a0;
        background: #eef7fc;
        border-radius: 10px;
    }

    .device-body { min-width: 0; }
    .device-name { color: #22303f; font-size: .9rem; font-weight: 600; }
    .device-meta { color: #8a94a6; font-size: .8rem; }

    .logout-others {
        padding: 14px 16px;
        background: #fff7f7;
        border: 1px solid #f6d6d6;
        border-radius: 10px;
    }

    .logout-others label { color: #8a1c1c !important; }
    .logout-others .input-group { max-width: 420px; }

    /* Permissions */
    .perm-group { padding: 12px 0; border-bottom: 1px dashed #eef1f6; }
    .perm-group:last-child { border-bottom: 0; }
    .perm-group-name { margin-bottom: 8px; color: #22303f; font-size: .9rem; font-weight: 600; }

    .perm-group-name span {
        margin-left: 4px;
        padding: 1px 7px;
        color: #6b7688;
        background: #f1f4f9;
        border-radius: 999px;
        font-size: .72rem;
    }

    .perm-chips { display: flex; flex-wrap: wrap; gap: 6px; }

    .perm-chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        color: #1e7e45;
        background: #e7f6ed;
        border-radius: 999px;
        font-size: .78rem;
        font-weight: 600;
    }

    .perm-chip i { font-size: .65rem; }

    .badge-success-soft { color: #1e7e45; background: #e7f6ed; }

    @media (max-width: 575.98px) {
        .profile-card .card-body { padding: 16px; }
        .profile-card-footer { padding: 12px 16px; }
        .profile-card-footer .btn { flex: 1 1 auto; }
        .dirty-hint { flex-basis: 100%; }
    }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    /* Show / hide password fields */
    document.querySelectorAll('.js-toggle-password').forEach(function (button) {
        button.addEventListener('click', function () {
            var input = document.querySelector(button.getAttribute('data-target'));
            if (!input) { return; }
            var reveal = input.type === 'password';
            input.type = reveal ? 'text' : 'password';
            button.setAttribute('aria-pressed', reveal ? 'true' : 'false');
            var icon = button.querySelector('i');
            icon.classList.toggle('fa-eye', !reveal);
            icon.classList.toggle('fa-eye-slash', reveal);
        });
    });

    /* Keep the open tab in the URL so a refresh stays on it */
    if (window.jQuery) {
        jQuery('.profile-tabs a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
            var url = new URL(window.location);
            url.searchParams.set('tab', e.target.getAttribute('href').replace('#tab-', ''));
            history.replaceState(null, '', url);
        });
    }

    /* Avatar: instant preview before uploading */
    var avatarInput = document.getElementById('avatar-input');
    var preview = document.getElementById('avatar-preview');
    var initials = document.getElementById('avatar-initials');
    var actions = document.getElementById('avatar-actions');
    var originalSrc = preview ? preview.getAttribute('src') : '';

    avatarInput.addEventListener('change', function () {
        var file = avatarInput.files[0];
        if (!file) { return; }
        if (file.size > 5 * 1024 * 1024) {
            alert(@js(__('រូបភាពមិនអាចធំជាង 5MB ទេ។')));
            avatarInput.value = '';
            return;
        }
        preview.src = URL.createObjectURL(file);
        preview.classList.remove('d-none');
        if (initials) { initials.classList.add('d-none'); }
        document.getElementById('avatar-filename').textContent = file.name;
        actions.classList.remove('d-none');
    });

    document.getElementById('avatar-cancel').addEventListener('click', function () {
        avatarInput.value = '';
        actions.classList.add('d-none');
        if (initials) {
            initials.classList.remove('d-none');
            preview.classList.add('d-none');
        } else {
            preview.src = originalSrc;
        }
    });

    /* Email change needs the current password */
    var email = document.getElementById('email');
    var emailConfirm = document.getElementById('email-confirm');
    email.addEventListener('input', function () {
        var changed = email.value.trim().toLowerCase() !== email.dataset.original.toLowerCase();
        emailConfirm.classList.toggle('d-none', !changed);
    });

    /* "Unsaved changes" hint + warning before leaving */
    var profileForm = document.getElementById('profile-form');
    var dirtyHint = profileForm.querySelector('.dirty-hint');
    var dirty = false;
    profileForm.addEventListener('input', function () { dirty = true; dirtyHint.classList.remove('d-none'); });
    profileForm.addEventListener('reset', function () {
        dirty = false;
        dirtyHint.classList.add('d-none');
        setTimeout(function () { email.dispatchEvent(new Event('input')); dirty = false; dirtyHint.classList.add('d-none'); });
    });
    profileForm.addEventListener('submit', function () { dirty = false; });
    window.addEventListener('beforeunload', function (e) {
        if (dirty && !window.__skipUnsavedGuard) { e.preventDefault(); e.returnValue = ''; }
    });

    /* Password strength + match */
    var pw = document.getElementById('pw_password');
    var pw2 = document.getElementById('pw_password_confirmation');
    var bar = document.getElementById('pw-meter-bar');
    var match = document.getElementById('pw-match');

    function checkPassword() {
        var v = pw.value;
        var rules = {
            length: v.length >= 8,
            letter: /[A-Za-z]/.test(v),
            number: /\d/.test(v),
            mixed: (/[a-z]/.test(v) && /[A-Z]/.test(v)) || /[^A-Za-z0-9]/.test(v)
        };
        var score = 0;
        Object.keys(rules).forEach(function (key) {
            document.querySelector('#pw-rules [data-rule="' + key + '"]').classList.toggle('ok', rules[key]);
            if (rules[key]) { score++; }
        });
        if (v.length >= 12 && score === 4) { score = 5; }
        var colors = ['#e9edf3', '#dc3545', '#fd7e14', '#ffc107', '#28a745', '#1e7e45'];
        bar.style.width = (v ? score * 20 : 0) + '%';
        bar.style.background = colors[score];

        if (!pw2.value) {
            match.textContent = '';
        } else if (pw2.value === v) {
            match.innerHTML = @js(__('<span class="text-success"><i class="fas fa-check-circle mr-1"></i>ត្រូវគ្នា</span>'));
        } else {
            match.innerHTML = @js(__('<span class="text-danger"><i class="fas fa-times-circle mr-1"></i>មិនត្រូវគ្នាទេ</span>'));
        }
    }

    pw.addEventListener('input', checkPassword);
    pw2.addEventListener('input', checkPassword);
});
</script>
@endpush
