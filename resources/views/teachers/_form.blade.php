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
    {{-- ============ 1. IDENTITY ============ --}}
    <section class="tf-card">
        <header class="tf-card-head">
            <span class="tf-step">1</span>
            <div>
                <h3>អត្តសញ្ញាណ <small>Identity</small></h3>
                <p>ឈ្មោះជាភាសាខ្មែរ និងឡាតាំង ដូចក្នុងអត្តសញ្ញាណប័ណ្ណ។</p>
            </div>
        </header>
        <div class="tf-card-body">
            <div class="row">
                <div class="col-md-4 form-group">
                    <label for="teacher_code">កូដគ្រូ <small>Code</small></label>
                    <div class="tf-locked">
                        <input type="text" id="teacher_code" class="form-control" value="{{ $teacher->teacher_code ?? $teacherCode ?? '' }}"
                               readonly tabindex="-1" aria-readonly="true">
                        <i class="fas fa-lock" aria-hidden="true"></i>
                    </div>
                    <small class="form-text">បង្កើតដោយស្វ័យប្រវត្តិ។</small>
                </div>

                <div class="col-md-8 form-group">
                    <span class="tf-label" id="gender-label">ភេទ <small>Gender</small></span>
                    <div class="tf-gender" role="radiogroup" aria-labelledby="gender-label">
                        @foreach([
                            'Male'   => ['ប្រុស', 'Male', 'fa-mars', 'male'],
                            'Female' => ['ស្រី', 'Female', 'fa-venus', 'female'],
                            ''       => ['មិនបញ្ជាក់', 'Not set', 'fa-minus', 'none'],
                        ] as $value => [$kh, $en, $icon, $tone])
                            <label class="tf-gender-option tf-gender-{{ $tone }}">
                                <input type="radio" name="gender" value="{{ $value }}" class="tf-gender-input"
                                       @checked((string) $gender === (string) $value)>
                                <span class="tf-gender-box">
                                    <span class="tf-gender-icon"><i class="fas {{ $icon }}" aria-hidden="true"></i></span>
                                    <span class="tf-gender-text">{{ $kh }} <small>{{ $en }}</small></span>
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
                    ['first_name', 'នាមខ្លួន (ខ្មែរ)', 'First name', 'ឧ. សុវណ្ណ', true, 'off'],
                    ['last_name', 'នាមត្រកូល (ខ្មែរ)', 'Last name', 'ឧ. សុខ', false, 'off'],
                    ['first_name_latin', 'នាមខ្លួន (ឡាតាំង)', 'First name (Latin)', 'e.g. Sovann', true, 'given-name'],
                    ['last_name_latin', 'នាមត្រកូល (ឡាតាំង)', 'Last name (Latin)', 'e.g. Sok', false, 'family-name'],
                ] as [$field, $kh, $en, $placeholder, $required, $auto])
                    <div class="col-md-6 form-group">
                        <label for="{{ $field }}">{{ $kh }} <small>{{ $en }}</small> @if($required)<span class="tf-req">*</span>@endif</label>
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
            <span class="tf-step">2</span>
            <div>
                <h3>ទំនាក់ទំនង <small>Contact</small></h3>
                <p>អ៊ីមែលក៏ជាឈ្មោះគណនីសម្រាប់ចូលប្រព័ន្ធផងដែរ។</p>
            </div>
        </header>
        <div class="tf-card-body">
            <div class="row">
                <div class="col-md-6 form-group">
                    <label for="phone">លេខទូរស័ព្ទ <small>Phone</small></label>
                    <div class="tf-icon-input">
                        <i class="fas fa-phone" aria-hidden="true"></i>
                        <input type="tel" id="phone" name="phone" maxlength="30" autocomplete="tel" inputmode="tel"
                               class="form-control @error('phone') is-invalid @enderror"
                               value="{{ $val('phone') }}" placeholder="012 345 678">
                    </div>
                    @error('phone')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                </div>

                <div class="col-md-6 form-group">
                    <label for="email">អ៊ីមែល <small>Email</small> <span class="tf-req tf-email-req {{ $wantsLogin && ! $linkedUser ? '' : 'd-none' }}">*</span></label>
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
                            <i class="fas fa-info-circle mr-1" aria-hidden="true"></i>គណនីចូលប្រព័ន្ធនឹងប្តូរទៅអ៊ីមែលថ្មីនេះដែរ។
                        </small>
                    @endif
                </div>
            </div>

            <div class="form-group mb-0">
                @include('partials.address-field', ['name' => 'address', 'value' => $val('address')])
            </div>
        </div>
    </section>

    {{-- ============ 3. WORK ============ --}}
    <section class="tf-card">
        <header class="tf-card-head">
            <span class="tf-step">3</span>
            <div>
                <h3>ការងារ <small>Employment</small></h3>
                <p>ជំនាញ ថ្ងៃចូលធ្វើការ និងស្ថានភាព។</p>
            </div>
        </header>
        <div class="tf-card-body">
            <div class="row">
                <div class="col-md-6 form-group">
                    <label for="specialization">ជំនាញ <small>Specialization</small></label>
                    <input type="text" id="specialization" name="specialization" maxlength="150" list="specialization-options"
                           class="form-control @error('specialization') is-invalid @enderror"
                           value="{{ $val('specialization') }}" placeholder="ឧ. Web Development">
                    <datalist id="specialization-options">
                        @foreach(['Web Development', 'Database Systems', 'Computer Networking', 'Software Engineering', 'UI/UX Design', 'Cloud & DevOps', 'Cyber Security', 'Mathematics', 'English'] as $option)
                            <option value="{{ $option }}">
                        @endforeach
                    </datalist>
                    @error('specialization')<span class="invalid-feedback">{{ $message }}</span>@enderror
                </div>

                <div class="col-md-6 form-group">
                    <label for="hire_date">ថ្ងៃចូលធ្វើការ <small>Hire date</small></label>
                    <input type="date" id="hire_date" name="hire_date" max="{{ now()->format('Y-m-d') }}"
                           class="form-control @error('hire_date') is-invalid @enderror" value="{{ $hireDate }}">
                    @error('hire_date')<span class="invalid-feedback">{{ $message }}</span>@enderror
                </div>
            </div>

            <div class="tf-switch-row">
                <div>
                    <span class="tf-switch-title">ស្ថានភាពសកម្ម <small>Active</small></span>
                    <span class="tf-switch-help">គ្រូដែលផ្អាក នៅតែមានក្នុងបញ្ជី ប៉ុន្តែមិនបង្ហាញជាគ្រូសកម្មទេ។</span>
                </div>
                <input type="hidden" name="status" value="inactive">
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input" id="status" name="status" value="active" @checked($status === 'active')>
                    <label class="custom-control-label" for="status"><span class="sr-only">សកម្ម</span></label>
                </div>
            </div>
            @error('status')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
        </div>
    </section>

    {{-- ============ 4. LOGIN ACCOUNT ============ --}}
    <section class="tf-card">
        <header class="tf-card-head">
            <span class="tf-step">4</span>
            <div>
                <h3>គណនីចូលប្រព័ន្ធ <small>Login account</small></h3>
                <p>ឲ្យគ្រូអាចចូលគ្រប់គ្រងវគ្គសិក្សា វត្តមាន និងពិន្ទុ។</p>
            </div>
        </header>
        <div class="tf-card-body">
            @if($linkedUser)
                <div class="tf-login-ok">
                    <i class="fas fa-check-circle" aria-hidden="true"></i>
                    <div>
                        <b>មានគណនីរួចហើយ</b>
                        <span>ចូលដោយ {{ $linkedUser->email }} · តួនាទី {{ $linkedUser->roles->pluck('name')->implode(', ') ?: '—' }}</span>
                    </div>
                </div>
                <input type="hidden" id="has-login" value="1">
            @elseif(! $canCreateLogin)
                <p class="tf-muted mb-0">
                    <i class="fas fa-lock mr-1" aria-hidden="true"></i>
                    អ្នកមិនមានសិទ្ធិបង្កើតគណនីអ្នកប្រើទេ។ សូមស្នើ Admin ឲ្យបង្កើតគណនីដែលមានអ៊ីមែលដូចគ្នា។
                </p>
            @else
                <div class="tf-switch-row tf-switch-row-top">
                    <div>
                        <span class="tf-switch-title">បង្កើតគណនីចូលប្រព័ន្ធ</span>
                        <span class="tf-switch-help">គណនីនឹងមានតួនាទី <b>Instructor / Teacher</b> ហើយចូលដោយអ៊ីមែលខាងលើ។</span>
                    </div>
                    <input type="hidden" name="create_account" value="0">
                    <div class="custom-control custom-switch">
                        <input type="checkbox" class="custom-control-input" id="create_account" name="create_account" value="1" @checked($wantsLogin)>
                        <label class="custom-control-label" for="create_account"><span class="sr-only">បង្កើតគណនី</span></label>
                    </div>
                </div>

                <div class="tf-login-fields {{ $wantsLogin ? '' : 'd-none' }}" id="login-fields">
                    <label for="password">លេខសម្ងាត់ដំបូង <small>Initial password</small> <span class="tf-req">*</span></label>
                    <div class="input-group">
                        <input type="password" id="password" name="password" autocomplete="new-password"
                               class="form-control @error('password') is-invalid @enderror" placeholder="យ៉ាងតិច ៨ តួ មានអក្សរ និងលេខ">
                        <div class="input-group-append">
                            <button type="button" class="btn btn-light border" id="pw-show" title="បង្ហាញ/លាក់" aria-pressed="false">
                                <i class="fas fa-eye" aria-hidden="true"></i><span class="sr-only">បង្ហាញ/លាក់</span>
                            </button>
                            <button type="button" class="btn btn-light border" id="pw-generate" title="បង្កើតលេខសម្ងាត់">
                                <i class="fas fa-magic" aria-hidden="true"></i><span class="d-none d-sm-inline ml-1">បង្កើត</span>
                            </button>
                            <button type="button" class="btn btn-light border" id="pw-copy" title="ចម្លង">
                                <i class="far fa-copy" aria-hidden="true"></i><span class="sr-only">ចម្លង</span>
                            </button>
                        </div>
                    </div>
                    @error('password')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                    <small class="form-text" id="pw-help" aria-live="polite">
                        <i class="fas fa-info-circle mr-1" aria-hidden="true"></i>ចម្លងលេខសម្ងាត់នេះ ហើយផ្ញើជូនគ្រូ។ គ្រូអាចប្តូរវានៅទំព័រប្រវត្តិរូប។
                    </small>
                </div>
            @endif
        </div>
    </section>

    {{-- ============ ACTIONS ============ --}}
    <div class="tf-actions">
        <span class="tf-dirty d-none" id="tf-dirty"><i class="fas fa-circle" aria-hidden="true"></i> មិនទាន់រក្សាទុក</span>
        <a href="{{ route('teachers.index') }}" class="btn btn-light border">បោះបង់</a>
        <button type="submit" class="btn btn-primary" id="teacher-submit" data-person-submit>
            <i class="fas fa-save mr-1" aria-hidden="true"></i>{{ $teacher ? 'រក្សាទុកការកែប្រែ' : 'បង្កើតគ្រូបង្រៀន' }}
        </button>
    </div>
</div>

@include('partials.person-form-assets')
