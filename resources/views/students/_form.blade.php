@csrf
@php
    $student = $student ?? null;
    $linkedUser = $linkedUser ?? null;
    $canCreateLogin = $canCreateLogin ?? false;
    $val = fn (string $field, $default = '') => old($field, $student->$field ?? $default);
    $dob = $val('date_of_birth');
    $dob = $dob ? \Illuminate\Support\Carbon::parse($dob)->format('Y-m-d') : '';
    $status = $val('status', 'active') ?: 'active';
    $gender = $val('gender');
    $wantsLogin = (bool) old('create_account', ! $student && $canCreateLogin);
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
                    <label for="student_code">អត្តលេខនិស្សិត <small>Student ID</small></label>
                    <div class="tf-locked">
                        <input type="text" id="student_code" class="form-control" value="{{ $student->student_code ?? $studentCode ?? '' }}"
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

                <div class="col-md-6 form-group mb-md-0">
                    <label for="date_of_birth">ថ្ងៃខែឆ្នាំកំណើត <small>Date of birth</small></label>
                    <input type="date" id="date_of_birth" name="date_of_birth" min="1900-01-01" max="{{ now()->subDay()->format('Y-m-d') }}"
                           class="form-control @error('date_of_birth') is-invalid @enderror" value="{{ $dob }}">
                    @error('date_of_birth')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    <small class="form-text" id="dob-age" aria-live="polite"></small>
                </div>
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
                               data-original="{{ $student->email ?? '' }}">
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

    {{-- ============ 3. STUDY STATUS ============ --}}
    <section class="tf-card">
        <header class="tf-card-head">
            <span class="tf-step">3</span>
            <div>
                <h3>ការសិក្សា <small>Study</small></h3>
                <p>ស្ថានភាពរបស់និស្សិត។ ការចុះឈ្មោះចូលវគ្គសិក្សាធ្វើនៅទំព័រ «ការចុះឈ្មោះ»។</p>
            </div>
        </header>
        <div class="tf-card-body">
            <div class="tf-switch-row">
                <div>
                    <span class="tf-switch-title">កំពុងសិក្សា <small>Active</small></span>
                    <span class="tf-switch-help">និស្សិតដែលផ្អាក នៅតែមានក្នុងបញ្ជី និងរក្សាពិន្ទុទុក ប៉ុន្តែមិនរាប់ជានិស្សិតសកម្មទេ។</span>
                </div>
                <input type="hidden" name="status" value="inactive">
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input" id="status" name="status" value="active" @checked($status === 'active')>
                    <label class="custom-control-label" for="status"><span class="sr-only">កំពុងសិក្សា</span></label>
                </div>
            </div>
            @error('status')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror

            @php
                $programs = \App\Models\Department::orderBy('department_name')->get(['department_id', 'department_name']);
                $admissionYears = \App\Models\AcademicYear::orderByDesc('start_date')->get(['academic_year_id', 'year_name']);
            @endphp
            <div class="row mt-3">
                <div class="col-md-5 form-group">
                    <label for="department_id">ជំនាញ / កម្មវិធីសិក្សា <small>Program</small></label>
                    <select name="department_id" id="department_id" class="form-control @error('department_id') is-invalid @enderror">
                        <option value="">— មិនទាន់កំណត់ —</option>
                        @foreach ($programs as $p)
                            <option value="{{ $p->department_id }}" @selected((string) $val('department_id') === (string) $p->department_id)>{{ $p->department_name }}</option>
                        @endforeach
                    </select>
                    @error('department_id')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                </div>
                <div class="col-md-3 form-group">
                    <label for="year_level">ឆ្នាំសិក្សា <small>Year level</small></label>
                    <select name="year_level" id="year_level" class="form-control @error('year_level') is-invalid @enderror"
                        @if ($student && $student->year_level) title="ប្ដូរឆ្នាំតាមទំព័រ «ដំឡើងឆ្នាំ» ដើម្បីរក្សាប្រវត្តិ" @endif>
                        <option value="">— មិនទាន់កំណត់ —</option>
                        @foreach (\App\Models\Student::YEAR_LEVELS as $level => $label)
                            <option value="{{ $level }}" @selected((string) $val('year_level') === (string) $level)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('year_level')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                </div>
                <div class="col-md-4 form-group">
                    <label for="admission_year_id">ឆ្នាំចូលរៀន <small>Admission year</small></label>
                    <select name="admission_year_id" id="admission_year_id" class="form-control @error('admission_year_id') is-invalid @enderror">
                        <option value="">— មិនទាន់កំណត់ —</option>
                        @foreach ($admissionYears as $y)
                            <option value="{{ $y->academic_year_id }}" @selected((string) $val('admission_year_id') === (string) $y->academic_year_id)>{{ $y->year_name }}</option>
                        @endforeach
                    </select>
                    @error('admission_year_id')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                </div>
            </div>

            @if($student)
                <div class="tf-study-facts">
                    <span><i class="fas fa-book-open" aria-hidden="true"></i> ចុះឈ្មោះ <b>{{ $student->enrollments_count ?? 0 }}</b> វគ្គ</span>
                    @if(Route::has('students.show'))
                        <a href="{{ route('students.show', $student) }}"><i class="far fa-id-card mr-1" aria-hidden="true"></i>មើលប្រវត្តិរូបនិស្សិត</a>
                    @endif
                </div>
            @endif
        </div>
    </section>

    {{-- ============ 4. LOGIN ACCOUNT ============ --}}
    <section class="tf-card">
        <header class="tf-card-head">
            <span class="tf-step">4</span>
            <div>
                <h3>គណនីចូលប្រព័ន្ធ <small>Login account</small></h3>
                <p>ឲ្យនិស្សិតចូលរៀនតាមគេហទំព័រនិស្សិត និងកម្មវិធីទូរស័ព្ទ។</p>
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
                        <span class="tf-switch-help">គណនីនឹងមានតួនាទី <b>Student</b> ហើយចូលដោយអ៊ីមែលខាងលើ។</span>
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
                        <i class="fas fa-info-circle mr-1" aria-hidden="true"></i>ចម្លងលេខសម្ងាត់នេះ ហើយផ្ញើជូននិស្សិត។ និស្សិតអាចប្តូរវានៅទំព័រប្រវត្តិរូប។
                    </small>
                </div>
            @endif
        </div>
    </section>

    {{-- ============ ACTIONS ============ --}}
    <div class="tf-actions">
        <span class="tf-dirty d-none" id="tf-dirty"><i class="fas fa-circle" aria-hidden="true"></i> មិនទាន់រក្សាទុក</span>
        <a href="{{ route('students.index') }}" class="btn btn-light border">បោះបង់</a>
        <button type="submit" class="btn btn-primary" id="student-submit" data-person-submit>
            <i class="fas fa-save mr-1" aria-hidden="true"></i>{{ $student ? 'រក្សាទុកការកែប្រែ' : 'បន្ថែមនិស្សិត' }}
        </button>
    </div>
</div>

@include('partials.person-form-assets')
