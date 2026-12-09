@csrf

<div class="category-form">
    <div class="row">
        {{-- Category code (generated, read-only) --}}
        <div class="col-md-4 form-group">
            <label for="category_code">កូដប្រភេទ <small>Code</small></label>
            <div class="code-wrapper">
                <input type="text" id="category_code" class="form-control"
                       value="{{ $courseCategory->category_code ?? $categoryCode ?? '' }}"
                       readonly tabindex="-1" aria-readonly="true">
                <span class="code-icon" aria-hidden="true"><i class="fas fa-lock"></i></span>
            </div>
            <small class="form-text"><i class="fas fa-info-circle mr-1" aria-hidden="true"></i>បង្កើតដោយស្វ័យប្រវត្តិ។</small>
        </div>

        {{-- Category name --}}
        <div class="col-md-8 form-group">
            <label for="category_name">
                ឈ្មោះប្រភេទវគ្គសិក្សា <small>Name</small> <span class="required-mark">*</span>
                <span class="char-count ml-auto" data-for="category_name" aria-live="polite"></span>
            </label>
            <input type="text" name="category_name" id="category_name"
                   class="form-control @error('category_name') is-invalid @enderror"
                   value="{{ old('category_name', $courseCategory->category_name ?? '') }}"
                   maxlength="150" required autofocus autocomplete="off"
                   placeholder="ឧ. បច្ចេកវិទ្យាព័ត៌មាន (Information Technology)"
                   @error('category_name') aria-invalid="true" @enderror
                   aria-describedby="category_name_help">
            @error('category_name')
                <span class="invalid-feedback" role="alert">{{ $message }}</span>
            @enderror
            <span class="duplicate-warning d-none" id="duplicate-warning" role="status">
                <i class="fas fa-exclamation-triangle mr-1" aria-hidden="true"></i>ឈ្មោះនេះមានរួចហើយ។ សូមប្រើឈ្មោះផ្សេង។
            </span>
            <small class="form-text" id="category_name_help">ប្រើឈ្មោះខ្លី ច្បាស់ និងមិនស្ទួនជាមួយប្រភេទផ្សេង។</small>
        </div>
    </div>

    {{-- Description --}}
    <div class="form-group mb-0">
        <label for="description">
            ការពិពណ៌នា <small>Description</small>
            <span class="char-count ml-auto" data-for="description" aria-live="polite"></span>
        </label>
        <textarea name="description" id="description" rows="5" maxlength="1000"
                  class="form-control @error('description') is-invalid @enderror"
                  placeholder="ពិពណ៌នាខ្លីៗថាប្រភេទនេះរួមមានវគ្គសិក្សាអ្វីខ្លះ...">{{ old('description', $courseCategory->description ?? '') }}</textarea>
        @error('description')
            <span class="invalid-feedback" role="alert">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-actions">
        <span class="dirty-hint d-none" id="dirty-hint"><i class="fas fa-circle" aria-hidden="true"></i> មិនទាន់រក្សាទុក</span>
        <a href="{{ route('course-categories.index') }}" class="btn btn-light border">បោះបង់</a>
        <button type="submit" class="btn btn-primary" id="category-submit">
            <i class="fas fa-save mr-1" aria-hidden="true"></i>{{ isset($courseCategory) ? 'រក្សាទុកការកែប្រែ' : 'បង្កើតប្រភេទ' }}
        </button>
    </div>
</div>

@push('styles')
<style>
    /* Same field look as every other form in the admin (layouts/master.blade.php). */
    .category-form {
        --field-h: 44px;
        --field-radius: 4px;
        --field-border: #ced4da;
        --field-hover: #a9d6ef;
        --field-focus: #a9d6ef;
        --field-ring: 0 0 0 .2rem rgba(5, 104, 160, .25);
        --field-ring-error: 0 0 0 .2rem rgba(220, 53, 69, .25);
    }

    .category-form label {
        display: flex;
        align-items: center;
        gap: 5px;
        margin-bottom: .45rem;
        color: #1e293b;
        font-size: .88rem;
        font-weight: 600;
    }

    .category-form label small { color: #94a3b8; font-weight: 500; }
    .category-form .required-mark { color: #dc3545; }

    .category-form .form-control {
        min-height: var(--field-h);
        padding: .6rem .85rem;
        border: 1px solid var(--field-border);
        border-radius: var(--field-radius);
        background: #fff;
        color: #1e293b;
        font-size: .9rem;
        box-shadow: none;
        transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
    }

    .category-form textarea.form-control { min-height: 130px; resize: vertical; line-height: 1.7; }
    .category-form .form-control::placeholder { color: #94a3b8; }
    .category-form .form-control:not([readonly]):not(:focus):hover { border-color: var(--field-hover); }

    .category-form .form-control:not([readonly]):focus {
        border-color: var(--field-focus);
        box-shadow: var(--field-ring);
        outline: 0;
    }

    .category-form .form-control.is-invalid,
    .category-form .form-control.is-duplicate { border-color: #dc3545; }

    .category-form .form-control.is-invalid:focus,
    .category-form .form-control.is-duplicate:focus { border-color: #dc3545; box-shadow: var(--field-ring-error); }

    .category-form .invalid-feedback,
    .category-form .duplicate-warning {
        display: block;
        margin-top: .4rem;
        color: #dc3545;
        font-size: .8rem;
        font-weight: 600;
    }

    /* Read-only code: clearly locked */
    .category-form .code-wrapper { position: relative; }

    .category-form .code-wrapper .form-control,
    .category-form .code-wrapper .form-control:focus {
        padding-right: 42px;
        background: #f5f7fb;
        border-color: var(--field-border);
        box-shadow: none;
        color: #475569;
        font-weight: 600;
        letter-spacing: .02em;
        cursor: not-allowed;
    }

    .category-form .code-icon {
        position: absolute;
        top: 50%;
        right: 14px;
        transform: translateY(-50%);
        color: #94a3b8;
        pointer-events: none;
    }

    .category-form .form-text { margin-top: .4rem; color: #64748b !important; font-size: .78rem; }

    .category-form .char-count { color: #94a3b8; font-size: .75rem; font-weight: 500; }
    .category-form .char-count.is-near { color: #a26a09; }
    .category-form .char-count.is-full { color: #dc3545; }

    .category-form .form-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: .65rem;
        margin-top: 1.5rem;
        padding-top: 1.25rem;
        border-top: 1px solid #e8edf3;
    }

    .category-form .form-actions .btn {
        min-height: 42px;
        padding: .55rem 1.1rem;
        border-radius: 8px;
        font-size: .88rem;
        font-weight: 600;
    }

    .category-form .btn-primary { background: #0568a0; border-color: #0568a0; box-shadow: 0 3px 8px rgba(5, 104, 160, .2); }
    .category-form .btn-primary:hover { background: #045280; border-color: #045280; }

    .category-form .dirty-hint { margin-right: auto; color: #a26a09; font-size: .8rem; font-weight: 600; }
    .category-form .dirty-hint i { font-size: .45rem; vertical-align: middle; }

    @media (max-width: 575.98px) {
        .category-form { --field-h: 42px; }
        .category-form .form-actions { flex-direction: column-reverse; align-items: stretch; }
        .category-form .dirty-hint { margin: 0; text-align: center; }
    }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('category-form');
    if (!form) { return; }

    var name = document.getElementById('category_name');
    var desc = document.getElementById('description');
    var warning = document.getElementById('duplicate-warning');
    var submit = document.getElementById('category-submit');
    var previewName = document.getElementById('preview-name');
    var previewDesc = document.getElementById('preview-desc');
    var dirtyHint = document.getElementById('dirty-hint');
    var existing = Array.prototype.slice.call(document.querySelectorAll('#existing-list li'));
    var dirty = false;

    /* Character counters */
    function count(field) {
        var label = form.querySelector('.char-count[data-for="' + field.id + '"]');
        var max = parseInt(field.getAttribute('maxlength'), 10);
        var len = field.value.length;
        label.textContent = len + ' / ' + max;
        label.classList.toggle('is-near', len >= max * 0.9 && len < max);
        label.classList.toggle('is-full', len >= max);
    }

    /* Live "already exists" check against the side list */
    function checkDuplicate() {
        var value = name.value.trim().toLowerCase();
        var found = false;
        existing.forEach(function (li) {
            var match = value !== '' && li.getAttribute('data-name') === value;
            li.classList.toggle('is-match', match);
            if (match) { found = true; li.scrollIntoView({ block: 'nearest' }); }
        });
        warning.classList.toggle('d-none', !found);
        name.classList.toggle('is-duplicate', found);
        return found;
    }

    /* Preview card */
    function preview() {
        var n = name.value.trim();
        previewName.textContent = n || 'ឈ្មោះប្រភេទ';
        previewName.classList.toggle('is-empty', !n);
        var d = desc.value.trim();
        previewDesc.textContent = d ? (d.length > 140 ? d.slice(0, 140) + '…' : d) : 'ការពិពណ៌នានឹងបង្ហាញនៅទីនេះ។';
    }

    function markDirty() {
        dirty = true;
        dirtyHint.classList.remove('d-none');
    }

    name.addEventListener('input', function () { count(name); checkDuplicate(); preview(); markDirty(); });
    desc.addEventListener('input', function () { count(desc); preview(); markDirty(); });

    form.addEventListener('submit', function (e) {
        if (!name.value.trim()) {
            e.preventDefault();
            name.classList.add('is-invalid');
            name.focus();
            return;
        }
        if (checkDuplicate()) {
            e.preventDefault();
            name.focus();
            return;
        }
        dirty = false;
        submit.disabled = true;
        submit.innerHTML = '<i class="fas fa-spinner fa-spin mr-1" aria-hidden="true"></i>កំពុងរក្សាទុក...';
    });

    name.addEventListener('input', function () { name.classList.remove('is-invalid'); });

    window.addEventListener('beforeunload', function (e) {
        if (dirty && !window.__skipUnsavedGuard) { e.preventDefault(); e.returnValue = ''; }
    });

    count(name);
    count(desc);
    preview();
    checkDuplicate();
});
</script>
@endpush
