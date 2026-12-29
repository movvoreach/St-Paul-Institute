@csrf

<div class="form-group">
    <label for="faculty_code">{{ __('កូដមហាវិទ្យាល័យ') }}</label>
    <input type="text"
        id="faculty_code"
        class="form-control"
        value="{{ $faculty->faculty_code ?? $facultyCode ?? '' }}"
        readonly>
    <small class="form-text text-muted">{{ __('កូដនេះបង្កើតដោយស្វ័យប្រវត្តិ។') }}</small>
</div>

<div class="form-group">
    <label for="faculty_name">{{ __('ឈ្មោះមហាវិទ្យាល័យ') }}</label>
    <input type="text"
        name="faculty_name"
        id="faculty_name"
        class="form-control @error('faculty_name') is-invalid @enderror"
        value="{{ old('faculty_name', $faculty->faculty_name ?? '') }}"
        maxlength="150"
        required>
    @error('faculty_name')
        <span class="invalid-feedback">{{ $message }}</span>
    @enderror
</div>

@include('partials.back-save', ['backUrl' => route('faculties.index')])
