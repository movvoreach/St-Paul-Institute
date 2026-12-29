@csrf

<style>
    /* =========================================================
       Course Form - School LMS Premium UI
       UI ONLY - No backend/functionality changes
    ========================================================= */

    .course-form {
        --course-primary: #0568a0;
        --course-primary-dark: #045280;
        --course-primary-soft: #eef7fc;
        --course-border: #d8e0ea;
        --course-text: #1e293b;
        --course-muted: #64748b;
        --course-bg: #f5f7fb;
    }

    .course-form .form-section {
        margin-bottom: 1.5rem;
    }

    .course-form .form-section:last-child {
        margin-bottom: 0;
    }

    /* Labels */
    .course-form label {
        display: flex;
        align-items: center;
        gap: 4px;
        margin-bottom: .45rem;
        color: var(--course-text);
        font-size: .88rem;
        font-weight: 600;
    }

    .course-form label .text-danger {
        font-size: .9rem;
    }

    /* =========================================================
       ONE field style for every input on this form.
       Text box, dropdown (Select2: closed / focused / open),
       textarea and error state all share the same height,
       corners, border and focus ring.
    ========================================================= */
    .course-form {
        --field-h: 44px;
        /* Same look as every other form in the admin (layouts/master.blade.php). */
        --field-radius: 4px;
        --field-border: #ced4da;
        --field-hover: #a9d6ef;
        --field-focus: #a9d6ef;
        --field-ring: 0 0 0 .2rem rgba(5, 104, 160, .25);
        --field-ring-error: 0 0 0 .2rem rgba(220, 53, 69, .25);
    }

    .course-form .form-control,
    .course-form .select2-container--bootstrap4 .select2-selection {
        min-height: var(--field-h);
        border: 1px solid var(--field-border);
        border-radius: var(--field-radius);
        background-color: #fff;
        color: var(--course-text);
        font-size: .9rem;
        box-shadow: none;
        transition: border-color .18s ease, box-shadow .18s ease, background-color .18s ease;
    }

    .course-form .form-control {
        padding: .6rem .85rem;
    }

    .course-form textarea.form-control {
        min-height: 115px;
        resize: vertical;
        line-height: 1.6;
    }

    .course-form .form-control::placeholder,
    .course-form .select2-container--bootstrap4 .select2-selection__placeholder {
        color: #94a3b8;
    }

    /* Hover */
    .course-form .form-control:not([readonly]):not(:focus):hover,
    .course-form .select2-container--bootstrap4:not(.select2-container--focus):not(.select2-container--open) .select2-selection:hover {
        border-color: var(--field-hover);
    }

    /* Focus - identical for every field */
    .course-form .form-control:not([readonly]):focus,
    .course-form .select2-container--bootstrap4.select2-container--focus .select2-selection,
    .course-form .select2-container--bootstrap4.select2-container--open .select2-selection {
        border-color: var(--field-focus);
        background-color: #fff;
        box-shadow: var(--field-ring);
        outline: 0;
    }

    /* Keep the open dropdown's corners rounded like the other fields */
    .course-form .select2-container--bootstrap4.select2-container--open .select2-selection {
        border-radius: var(--field-radius);
    }

    /* Select2 single box: text and arrow vertically centred */
    .course-form .select2-container--bootstrap4 .select2-selection--single {
        height: var(--field-h);
        padding: 0 2rem 0 .85rem;
    }

    .course-form .select2-container--bootstrap4 .select2-selection--single .select2-selection__rendered {
        color: var(--course-text);
        font-size: .9rem;
    }

    .course-form .select2-container--bootstrap4 .select2-selection--single .select2-selection__arrow {
        right: 8px;
    }

    /* Errors - same red for every field type */
    .course-form .form-control.is-invalid,
    .course-form select.is-invalid + .select2-container--bootstrap4 .select2-selection {
        border-color: #dc3545;
    }

    .course-form .form-control.is-invalid:focus,
    .course-form select.is-invalid + .select2-container--bootstrap4.select2-container--focus .select2-selection,
    .course-form select.is-invalid + .select2-container--bootstrap4.select2-container--open .select2-selection {
        border-color: #dc3545;
        box-shadow: var(--field-ring-error);
    }

    .course-form .invalid-feedback {
        margin-top: .4rem;
        font-size: .78rem;
    }

    /* Read-only course code: clearly locked, never looks editable or focused */
    .course-form .course-code-wrapper {
        position: relative;
    }

    .course-form .course-code-wrapper .form-control,
    .course-form .course-code-wrapper .form-control:focus {
        padding-right: 42px;
        background: var(--course-bg);
        border-color: var(--field-border);
        box-shadow: none;
        color: #475569;
        font-weight: 600;
        letter-spacing: .02em;
        cursor: not-allowed;
    }

    .course-form .course-code-icon {
        position: absolute;
        right: 13px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        pointer-events: none;
    }

    /* Help text */
    .course-form .form-text {
        margin-top: .4rem;
        color: var(--course-muted) !important;
        font-size: .78rem;
    }

    /* Select2 dropdown list (rendered at the end of <body>, so not inside .course-form) */
    .select2-container--bootstrap4 .select2-dropdown {
        margin-top: 4px;
        overflow: hidden;
        border: 1px solid #a9d6ef;
        border-radius: 4px;
        box-shadow: 0 10px 24px rgba(16, 24, 40, .12);
    }

    .select2-container--bootstrap4 .select2-dropdown--above {
        margin-top: -4px;
    }

    .select2-container--bootstrap4 .select2-search--dropdown .select2-search__field {
        min-height: 38px;
        border: 1px solid #ced4da;
        border-radius: 4px;
    }

    .select2-container--bootstrap4 .select2-search--dropdown .select2-search__field:focus {
        border-color: #a9d6ef;
        box-shadow: 0 0 0 .2rem rgba(5, 104, 160, .25);
        outline: 0;
    }

    .select2-container--bootstrap4 .select2-results__option {
        padding: .5rem .85rem;
        font-size: .9rem;
    }

    .select2-container--bootstrap4 .select2-results__option--highlighted,
    .select2-container--bootstrap4 .select2-results__option--highlighted[aria-selected] {
        background-color: #0568a0;
        color: #fff;
    }

    /* Required marker */
    .course-form .required-mark {
        color: #dc3545;
        margin-left: 2px;
    }

    /* Form action area */
    .course-form .form-actions {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: .65rem;
        padding-top: 1.25rem;
        margin-top: .5rem;
        border-top: 1px solid #e8edf3;
    }

    .course-form .btn {
        min-height: 42px;
        padding: .55rem 1rem;
        border-radius: 8px;
        font-size: .86rem;
        font-weight: 600;
        transition:
            transform .15s ease,
            box-shadow .15s ease,
            background-color .15s ease;
    }

    .course-form .btn:hover {
        transform: translateY(-1px);
    }

    .course-form .btn-secondary {
        background: #fff;
        border-color: #d8e0ea;
        color: #475569;
    }

    .course-form .btn-secondary:hover {
        background: #f1f5f9;
        border-color: #cbd5e1;
        color: #1e293b;
    }

    .course-form .btn-primary {
        background: var(--course-primary);
        border-color: var(--course-primary);
        box-shadow: 0 3px 8px rgba(5, 104, 160, .20);
    }

    .course-form .btn-primary:hover {
        background: var(--course-primary-dark);
        border-color: var(--course-primary-dark);
        box-shadow: 0 5px 12px rgba(5, 104, 160, .28);
    }

    /* Section heading */
    .course-form .form-section-title {
        display: flex;
        align-items: center;
        gap: .65rem;
        margin-bottom: 1.1rem;
        padding-bottom: .7rem;
        border-bottom: 1px solid #e8edf3;
    }

    .course-form .form-section-title .icon {
        width: 32px;
        height: 32px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        background: var(--course-primary-soft);
        color: var(--course-primary);
        font-size: .82rem;
    }

    .course-form .form-section-title h6 {
        margin: 0;
        color: var(--course-text);
        font-size: .9rem;
        font-weight: 700;
    }

    /* Mobile */
    @media (max-width: 575.98px) {
        .course-form .form-actions {
            flex-direction: column-reverse;
            align-items: stretch;
        }

        .course-form .form-actions .btn {
            width: 100%;
        }

        .course-form {
            --field-h: 42px;
        }
    }
</style>

<div class="course-form">

    {{-- =====================================================
         Basic Course Information
    ====================================================== --}}
    <div class="form-section">

        <div class="row">
        {{-- Course Code --}}
            <div class="col-md-4 form-group">
            <label for="course_code">
                {{ __('កូដវគ្គសិក្សា') }}
            </label>

            <div class="course-code-wrapper">
                <input
                    type="text"
                    id="course_code"
                    class="form-control"
                    value="{{ $course->course_code ?? $courseCode ?? '' }}"
                    readonly
                    tabindex="-1"
                    aria-readonly="true"
                >

                <span class="course-code-icon">
                    <i class="fas fa-lock"></i>
                </span>
            </div>

            <small class="form-text">
                <i class="fas fa-info-circle mr-1"></i>
                {{ __('កូដនេះបង្កើតដោយស្វ័យប្រវត្តិ។') }}
            </small>
        </div>

        {{-- Course Name --}}
            <div class="col-md-8 form-group">
            <label for="course_name">
                {{ __('ឈ្មោះវគ្គសិក្សា') }}
                <span class="required-mark">*</span>
            </label>

            <input
                type="text"
                name="course_name"
                id="course_name"
                class="form-control @error('course_name') is-invalid @enderror"
                value="{{ old('course_name', $course->course_name ?? '') }}"
                maxlength="150"
                required
                placeholder="{{ __('បញ្ចូលឈ្មោះវគ្គសិក្សា') }}"
            >

            @error('course_name')
                <span class="invalid-feedback">
                    {{ $message }}
                </span>
            @enderror
        </div>

        </div>

        {{-- Category + Department --}}
        <div class="row">

            {{-- Category --}}
            <div class="col-md-6 form-group">

                <label for="course_category_id">
                    {{ __('ប្រភេទវគ្គសិក្សា') }}
                    <span class="required-mark">*</span>
                </label>

                <select
                    name="course_category_id"
                    id="course_category_id"
                    class="form-control select2bs4 @error('course_category_id') is-invalid @enderror"
                    required
                >
                    <option value="">
                        -- {{ __('ជ្រើសរើសប្រភេទវគ្គសិក្សា') }} --
                    </option>

                    @foreach ($courseCategories as $category)
                        <option
                            value="{{ $category->course_category_id }}"
                            @selected(
                                (string) old(
                                    'course_category_id',
                                    $course->course_category_id ?? ''
                                ) === (string) $category->course_category_id
                            )
                        >
                            {{ $category->category_name }}
                        </option>
                    @endforeach
                </select>

                @error('course_category_id')
                    <span class="invalid-feedback d-block">
                        {{ $message }}
                    </span>
                @enderror

            </div>

            {{-- Department --}}
            <div class="col-md-6 form-group">

                <label for="department_id">
                    {{ __('ដេប៉ាតឺម៉ង់ (Department)') }}
                </label>

                <select
                    name="department_id"
                    id="department_id"
                    class="form-control select2bs4 @error('department_id') is-invalid @enderror"
                >
                    <option value="">
                        -- {{ __('ជ្រើសរើសដេប៉ាតឺម៉ង់') }} --
                    </option>

                    @foreach ($departments ?? [] as $department)
                        <option
                            value="{{ $department->department_id }}"
                            @selected(
                                (string) old(
                                    'department_id',
                                    $course->department_id ?? ''
                                ) === (string) $department->department_id
                            )
                        >
                            {{ $department->department_name }}
                            ({{ $department->department_code }})
                        </option>
                    @endforeach
                </select>

                @error('department_id')
                    <span class="invalid-feedback d-block">
                        {{ $message }}
                    </span>
                @enderror

            </div>

        </div>

        {{-- Credits (GPA weight) --}}
        <div class="row">
            <div class="col-md-6 form-group">
                <label for="credits">{{ __('ក្រេឌីត (Credits)') }}</label>
                <input type="number" name="credits" id="credits" step="0.5" min="0" max="30"
                    class="form-control @error('credits') is-invalid @enderror"
                    value="{{ old('credits', isset($course) && $course->credits !== null ? rtrim(rtrim(number_format($course->credits, 1, '.', ''), '0'), '.') : '') }}"
                    placeholder="{{ config('academic.credits.default') }} {{ __('(លំនាំដើម)') }}">
                @error('credits')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
            </div>
        </div>

        {{-- Description --}}
        <div class="form-group mb-0">

            <label for="description">
                {{ __('ការពិពណ៌នា') }}
            </label>

            <textarea
                name="description"
                id="description"
                class="form-control @error('description') is-invalid @enderror"
                rows="4"
                placeholder="{{ __('បញ្ចូលការពិពណ៌នាអំពីវគ្គសិក្សា...') }}"
            >{{ old('description', $course->description ?? '') }}</textarea>

            @error('description')
                <span class="invalid-feedback">
                    {{ $message }}
                </span>
            @enderror

        </div>

    </div>
    <div class="form-actions">

        <a
            href="{{ route('courses.index') }}"
            class="btn btn-secondary"
        >
            {{ __('បោះបង់') }}
        </a>

        <button
            type="submit"
            class="btn btn-primary"
        >
            <i class="fas fa-save mr-1"></i>
            {{ __('រក្សាទុក') }}
        </button>

    </div>

</div>