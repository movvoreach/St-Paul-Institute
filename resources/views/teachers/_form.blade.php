@csrf
@php
    $teacher = $teacher ?? null;
    $linkedUser = $linkedUser ?? null;
    $canCreateLogin = $canCreateLogin ?? false;
    $val = fn (string $field, $default = '') => old($field, $teacher->$field ?? $default);
    $hireDate = $val('hire_date');
    $hireDate = $hireDate ? \Illuminate\Support\Carbon::parse($hireDate)->format('Y-m-d') : '';
    $status = $val('status', 'active') ?: 'active';
    $gender = $val('gender');
    $wantsLogin = (bool) old('create_account', ! $teacher && $canCreateLogin);
@endphp

<div class="person-form">
    <div class="tp-column">
        {{-- ============ 1. IDENTITY ============ --}}
        <section class="tf-card">
            <header class="tf-card-head">
                <i class="fas fa-id-card" aria-hidden="true"></i>
                <h3>{{ __('អត្តសញ្ញាណ') }}</h3>
            </header>
            <div class="tf-card-body">
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label for="teacher_code">{{ __('កូដគ្រូ') }}</label>
                        <div class="tf-locked">
                            <input type="text" id="teacher_code" class="form-control" value="{{ $teacher->teacher_code ?? $teacherCode ?? '' }}"
                                   readonly tabindex="-1" aria-readonly="true">
                            <i class="fas fa-lock" aria-hidden="true"></i>
                        </div>
                    </div>

                    <div class="col-md-8 form-group">
                        <span class="tf-label" id="gender-label">{{ __('ភេទ') }}</span>
                        <div class="tf-gender" role="radiogroup" aria-labelledby="gender-label">
                            @foreach([
                                'Male'   => [__('ប្រុស'), 'fa-mars', 'male'],
                                'Female' => [__('ស្រី'), 'fa-venus', 'female'],
                                ''       => [__('មិនបញ្ជាក់'), 'fa-minus', 'none'],
                            ] as $value => [$kh, $icon, $tone])
                                <label class="tf-gender-option tf-gender-{{ $tone }}">
                                    <input type="radio" name="gender" value="{{ $value }}" class="tf-gender-input"
                                           @checked((string) $gender === (string) $value)>
                                    <span class="tf-gender-box">
                                        <span class="tf-gender-icon"><i class="fas {{ $icon }}" aria-hidden="true"></i></span>
                                        <span class="tf-gender-text">{{ $kh }}</span>
                                        <i class="fas fa-check-circle tf-gender-check" aria-hidden="true"></i>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('gender')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                    </div>
                </div>

                <div class="row">
                    @foreach([
                        ['first_name', __('នាមខ្លួន (ខ្មែរ)'), __('ឧ. សុវណ្ណ'), true, 'off'],
                        ['last_name', __('នាមត្រកូល (ខ្មែរ)'), __('ឧ. សុខ'), false, 'off'],
                        ['first_name_latin', __('នាមខ្លួន (ឡាតាំង)'), __('ឧ. Sovann'), true, 'given-name'],
                        ['last_name_latin', __('នាមត្រកូល (ឡាតាំង)'), __('ឧ. Sok'), false, 'family-name'],
                    ] as [$field, $kh, $placeholder, $required, $auto])
                        <div class="col-md-6 form-group">
                            <label for="{{ $field }}">{{ $kh }} @if($required)<span class="tf-req">*</span>@endif</label>
                            <input type="text" id="{{ $field }}" name="{{ $field }}" maxlength="100" autocomplete="{{ $auto }}"
                                   class="form-control @error($field) is-invalid @enderror"
                                   value="{{ $val($field) }}" placeholder="{{ $placeholder }}"
                                   @if($required) required @endif
                                   @if($field === 'first_name' && ! $errors->any()) autofocus @endif>
                            @error($field)<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- ============ 2. CONTACT ============ --}}
        <section class="tf-card">
            <header class="tf-card-head">
                <i class="fas fa-address-book" aria-hidden="true"></i>
                <h3>{{ __('ទំនាក់ទំនង') }}</h3>
            </header>
            <div class="tf-card-body">
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label for="phone">{{ __('លេខទូរស័ព្ទ') }}</label>
                        <div class="tf-icon-input">
                            <i class="fas fa-phone" aria-hidden="true"></i>
                            <input type="tel" id="phone" name="phone" maxlength="30" autocomplete="tel" inputmode="tel"
                                   class="form-control @error('phone') is-invalid @enderror"
                                   value="{{ $val('phone') }}" placeholder="012 345 678">
                        </div>
                        @error('phone')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                    </div>

                    <div class="col-md-6 form-group">
                        <label for="email">{{ __('អ៊ីមែល') }} <span class="tf-req tf-email-req {{ $wantsLogin && ! $linkedUser ? '' : 'd-none' }}">*</span></label>
                        <div class="tf-icon-input">
                            <i class="far fa-envelope" aria-hidden="true"></i>
                            <input type="email" id="email" name="email" maxlength="150" autocomplete="email"
                                   class="form-control @error('email') is-invalid @enderror"
                                   value="{{ $val('email') }}" placeholder="name@spi.edu.kh"
                                   data-original="{{ $teacher->email ?? '' }}">
                        </div>
                        @error('email')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                        @if($linkedUser)
                            <small class="form-text tf-email-note d-none" id="email-change-note">
                                <i class="fas fa-info-circle mr-1" aria-hidden="true"></i>{{ __('គណនីចូលប្រព័ន្ធនឹងប្តូរទៅអ៊ីមែលថ្មីនេះដែរ។') }}
                            </small>
                        @endif
                    </div>
                </div>

                <details @if($errors->has('address') || filled($val('address'))) open @endif>
                    <summary>{{ __('អាសយដ្ឋាន') }}</summary>
                    @include('partials.address-field', ['name' => 'address', 'value' => $val('address')])
                </details>
            </div>
        </section>
    </div>

    <div class="tp-column tp-work">
        {{-- ============ 3. WORK ============ --}}
        <section class="tf-card">
            <header class="tf-card-head">
                <i class="fas fa-briefcase" aria-hidden="true"></i>
                <h3>{{ __('ការងារ') }}</h3>
            </header>
            <div class="tf-card-body">
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label for="specialization">{{ __('ជំនាញ') }}</label>
                        <input type="text" id="specialization" name="specialization" maxlength="150" list="specialization-options"
                               class="form-control @error('specialization') is-invalid @enderror"
                               value="{{ $val('specialization') }}" placeholder="{{ __('ឧ. Web Development') }}">
                        <datalist id="specialization-options">
                            @foreach(['Web Development', 'Database Systems', 'Computer Networking', 'Software Engineering', 'UI/UX Design', 'Cloud & DevOps', 'Cyber Security', 'Mathematics', 'English'] as $option)
                                <option value="{{ $option }}">
                            @endforeach
                        </datalist>
                        @error('specialization')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>

                    <div class="col-md-6 form-group">
                        <label for="hire_date">{{ __('ថ្ងៃចូលធ្វើការ') }}</label>
                        <input type="date" id="hire_date" name="hire_date" max="{{ now()->format('Y-m-d') }}"
                               class="form-control @error('hire_date') is-invalid @enderror" value="{{ $hireDate }}">
                        @error('hire_date')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                </div>

                <div class="tf-switch-row">
                    <div>
                        <span class="tf-switch-title">{{ __('ស្ថានភាពសកម្ម') }}</span>
                    </div>
                    <input type="hidden" name="status" value="inactive">
                    <div class="custom-control custom-switch">
                        <input type="checkbox" class="custom-control-input" id="status" name="status" value="active" @checked($status === 'active')>
                        <label class="custom-control-label" for="status"><span class="sr-only">{{ __('សកម្ម') }}</span></label>
                    </div>
                </div>
                @error('status')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
            </div>
        </section>

        {{-- ============ 4. LOGIN ACCOUNT ============ --}}
        <section class="tf-card">
            <header class="tf-card-head">
                <i class="fas fa-user-shield" aria-hidden="true"></i>
                <h3>{{ __('គណនីចូលប្រព័ន្ធ') }}</h3>
            </header>
            <div class="tf-card-body">
                @if($linkedUser)
                    <div class="tf-login-ok">
                        <i class="fas fa-check-circle" aria-hidden="true"></i>
                        <div>
                            <b>{{ __('មានគណនីរួចហើយ') }}</b>
                            <span>{{ __('ចូលដោយ') }} {{ $linkedUser->email }} · {{ __('តួនាទី') }} {{ $linkedUser->roles->pluck('name')->implode(', ') ?: '—' }}</span>
                        </div>
                    </div>
                    <input type="hidden" id="has-login" value="1">
                @elseif(! $canCreateLogin)
                    <p class="tf-muted mb-0">
                        <i class="fas fa-lock mr-1" aria-hidden="true"></i>
                        {{ __('សូមទាក់ទងអ្នកគ្រប់គ្រងដើម្បីបង្កើតគណនី។') }}
                    </p>
                @else
                    <div class="tf-switch-row tf-switch-row-top">
                        <div>
                            <span class="tf-switch-title">{{ __('បង្កើតគណនី') }}</span>
                            <span class="tf-switch-help">{{ __('ចូលប្រើដោយអ៊ីមែលខាងលើ។') }}</span>
                        </div>
                        <input type="hidden" name="create_account" value="0">
                        <div class="custom-control custom-switch">
                            <input type="checkbox" class="custom-control-input" id="create_account" name="create_account" value="1" @checked($wantsLogin)>
                            <label class="custom-control-label" for="create_account"><span class="sr-only">{{ __('បង្កើតគណនី') }}</span></label>
                        </div>
                    </div>

                    <div class="tf-login-fields {{ $wantsLogin ? '' : 'd-none' }}" id="login-fields">
                        <label for="password">{{ __('លេខសម្ងាត់ដំបូង') }} <span class="tf-req">*</span></label>
                        <div class="input-group">
                            <input type="password" id="password" name="password" autocomplete="new-password"
                                   class="form-control @error('password') is-invalid @enderror" aria-describedby="pw-help">
                            <div class="input-group-append">
                                <button type="button" class="btn btn-light border" id="pw-show" title="{{ __('បង្ហាញ/លាក់') }}" aria-pressed="false">
                                    <i class="fas fa-eye" aria-hidden="true"></i><span class="sr-only">{{ __('បង្ហាញ/លាក់') }}</span>
                                </button>
                                <button type="button" class="btn btn-light border" id="pw-generate" title="{{ __('បង្កើតលេខសម្ងាត់') }}">
                                    <i class="fas fa-magic" aria-hidden="true"></i><span class="d-none d-sm-inline ml-1">{{ __('បង្កើត') }}</span>
                                </button>
                                <button type="button" class="btn btn-light border" id="pw-copy" title="{{ __('ចម្លង') }}">
                                    <i class="far fa-copy" aria-hidden="true"></i><span class="sr-only">{{ __('ចម្លង') }}</span>
                                </button>
                            </div>
                        </div>
                        @error('password')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                        <small class="form-text" id="pw-help" aria-live="polite">
                            {{ __('យ៉ាងតិច ៨ តួ មានអក្សរ និងលេខ។') }}
                        </small>
                    </div>
                @endif
            </div>
        </section>
    </div>

    {{-- ============ ACTIONS ============ --}}
    <div class="tf-actions">
        <span class="tf-dirty d-none" id="tf-dirty"><i class="fas fa-circle" aria-hidden="true"></i> {{ __('មិនទាន់រក្សាទុក') }}</span>
        <a href="{{ route('teachers.index') }}" class="btn btn-light border">{{ __('បោះបង់') }}</a>
        <button type="submit" class="btn btn-primary" id="teacher-submit" data-person-submit>
            <i class="fas fa-save mr-1" aria-hidden="true"></i>{{ $teacher ? __('រក្សាទុកការកែប្រែ') : __('បង្កើត') }}
        </button>
    </div>
</div>

@include('partials.person-form-assets')
