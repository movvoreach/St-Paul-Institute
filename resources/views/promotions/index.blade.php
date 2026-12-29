@extends('layouts.master')

@section('title', __('ដំឡើងឆ្នាំសិក្សា | LMS'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
    <style>
        .promo-step { display: inline-grid; place-items: center; width: 28px; height: 28px; border-radius: 50%; background: #e7f4fc; color: #045280; font-size: 14px; }
        .promo-filters .level-chips { margin: 0; padding: 14px 20px 0; }
        .promo-filters .level-chips a { font-size: 13px; border-radius: 8px; }
        #promoForm input[type=checkbox] { width: 17px; height: 17px; vertical-align: middle; accent-color: #0568a0; }
        #promoForm tr.picked td { background: #eef8ff; }
        #promoForm .lms-table { min-width: 720px; }
        #promoForm .lms-card-head { gap: 12px; }
        .promo-target { border-top: 1px solid #dbe6ed; background: #f8fbfd; border-radius: 0 0 12px 12px; }
        .promo-target .lms-card-head { border: 0; padding-bottom: 0; }
        .promo-target .lms-filter .field { flex: 1 1 190px; }
        .promo-target .lms-filter .grow { flex: 2 1 240px; }
        #pickCount { color: #045280; font-weight: 700; }
        #promoPreview { padding: 0 20px 16px; color: #475569; font-size: 14px; white-space: pre-line; }
        #promoPreview.warning { color: #92400e; }
        .promo-history summary { cursor: pointer; padding: 16px 20px; font-weight: 600; }
        @media (max-width: 600px) {
            .promo-target .btn-lms { width: 100%; justify-content: center; }
            .promo-filters .level-chips { flex-wrap: nowrap; overflow-x: auto; }
            .promo-filters .level-chips a { white-space: nowrap; }
        }
        .lvl { display: inline-flex; align-items: center; justify-content: center; min-width: 30px; height: 26px; padding: 0 8px; border-radius: 8px; background: #eef7fc; color: #045280; font-weight: 800; }
        .lvl.none { background: #f1f5f9; color: #94a3b8; }
        .level-chips { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 14px; }
        .level-chips a { padding: 7px 14px; border-radius: 99px; background: #fff; border: 1px solid #e5e7eb; color: #475569; font-weight: 600; font-size: 13.5px; text-decoration: none; }
        .level-chips a.active { background: #0568a0; border-color: #0568a0; color: #fff; }
        .level-chips a span { opacity: .75; margin-left: 4px; }
    </style>
@endpush

@php
    $chip = fn ($level) => route('promotions.index', array_filter(['q' => $filters['q'] ?? null, 'year_level' => $level, 'department_id' => $filters['department_id'] ?? null]));
@endphp

@section('content')
<div class="lms-page">
    @include('partials.lms.head', ['icon' => 'fa-level-up-alt', 'title' => __('ដំឡើងឆ្នាំសិក្សា'), 'subtitle' => __('ជ្រើសរើសនិស្សិត កំណត់ឆ្នាំគោលដៅ រួចពិនិត្យព័ត៌មានមុនពេលបញ្ជាក់។'),
        'crumbs' => [__('និស្សិត') => route('students.index'), __('ដំឡើងឆ្នាំសិក្សា') => null]])

    <section class="lms-card promo-filters">
    <div class="lms-card-head">
        <h3><span class="promo-step">{{ __('១') }}</span> {{ __('ស្វែងរកតាមឆ្នាំបច្ចុប្បន្ន') }}</h3>
        <a href="{{ route('promotions.index') }}" class="small"><i class="fas fa-undo mr-1"></i> {{ __('សម្អាតតម្រង') }}</a>
    </div>
    <div class="level-chips" aria-label="Year level">
        <a href="{{ $chip(null) }}" class="{{ empty($filters['year_level']) ? 'active' : '' }}">{{ __('ទាំងអស់') }}<span>{{ $levels->sum() }}</span></a>
        @foreach (\App\Models\Student::YEAR_LEVELS as $level => $label)
            <a href="{{ $chip($level) }}" class="{{ ($filters['year_level'] ?? null) == $level ? 'active' : '' }}">{{ explode(' (', __($label))[0] }}<span>{{ $levels[$level] ?? 0 }}</span></a>
        @endforeach
        @if ($levels[''] ?? $levels[null] ?? 0)
            <span class="lms-muted align-self-center small"><i class="fas fa-info-circle"></i> {{ __('មិនទាន់កំណត់ឆ្នាំ៖') }} {{ $levels[''] ?? $levels[null] }} {{ __('នាក់ — កំណត់នៅទម្រង់កែប្រែនិស្សិត') }}</span>
        @endif
    </div>

    <form method="GET" class="lms-filter">
        @if (! empty($filters['year_level']))<input type="hidden" name="year_level" value="{{ $filters['year_level'] }}">@endif
        <div class="field grow">
            <label for="department_id">{{ __('ជំនាញ / កម្មវិធីសិក្សា') }}</label>
            <select name="department_id" id="department_id" class="form-control">
                <option value="">{{ __('ទាំងអស់') }}</option>
                @foreach ($programs as $p)
                    <option value="{{ $p->department_id }}" @selected(($filters['department_id'] ?? null) == $p->department_id)>{{ $p->department_name }}</option>
                @endforeach
            </select>
        </div>
        <div class="field grow"><label for="q">{{ __('ស្វែងរក') }}</label><input type="search" name="q" id="q" class="form-control" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('ឈ្មោះ ឬអត្តលេខ…') }}"></div>
        <button class="btn-lms"><i class="fas fa-search"></i> {{ __('ស្វែងរក') }}</button>
    </form>

    </section>

    <form method="POST" action="{{ route('promotions.store') }}" class="lms-card" id="promoForm">
        @csrf
        <div class="lms-card-head">
            <h3><span class="promo-step">{{ __('២') }}</span> {{ __('ជ្រើសរើសនិស្សិត') }} <span class="lms-muted small">({{ $students->total() }} {{ __('នាក់') }})</span></h3>
            <span aria-live="polite">{{ __('បានជ្រើស') }} <b id="pickCount">0</b> {{ __('នាក់ នៅទំព័រនេះ') }}</span>
        </div>
        <div class="table-responsive">
            <table class="lms-table">
                <thead><tr>
                    <th style="width:40px"><input type="checkbox" id="checkAll" aria-label="{{ __('ជ្រើសទាំងអស់នៅទំព័រនេះ') }}" title="{{ __('ជ្រើសទាំងអស់នៅទំព័រនេះ') }}"></th>
                    <th>{{ __('និស្សិត') }}</th><th>{{ __('ជំនាញ') }}</th><th>{{ __('ឆ្នាំចូលរៀន') }}</th><th class="text-center">{{ __('ឆ្នាំបច្ចុប្បន្ន') }}</th><th class="text-center">{{ __('លទ្ធផលរក្សាទុក') }}</th>
                </tr></thead>
                <tbody>
                @forelse ($students as $s)
                    <tr>
                        <td><input type="checkbox" name="student_ids[]" value="{{ $s->student_id }}" class="pick" data-level="{{ $s->year_level }}" @disabled(! $s->year_level) aria-label="Select {{ $s->student_code }}"></td>
                        <td><b>{{ $s->full_name ?: $s->latin_name }}</b> <span class="lms-code">{{ $s->student_code }}</span>
                            @if ($s->full_name && $s->latin_name)<div class="lms-muted small">{{ $s->latin_name }}</div>@endif</td>
                        <td>{{ $s->program?->department_name ?? '—' }}</td>
                        <td>{{ $s->admissionYear?->year_name ?? '—' }}</td>
                        <td class="text-center"><span class="lvl {{ $s->year_level ? '' : 'none' }}">{{ $s->year_level ?: __('មិនទាន់កំណត់') }}</span></td>
                        <td class="text-center">
                            {{ $s->finalized_count }} {{ __('វគ្គ') }}
                            @if ($s->failed_count)<span class="badge badge-danger ml-1" title="{{ __('ធ្លាក់') }}">{{ __('ធ្លាក់') }} {{ $s->failed_count }}</span>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="lms-empty"><i class="fas fa-user-graduate"></i> {{ __('រកមិនឃើញនិស្សិត។') }}</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($students->hasPages())<div class="lms-card-body">{{ $students->links('pagination::bootstrap-4') }}</div>@endif

        @perm('students.promote')
        <section class="promo-target">
            <div class="lms-card-head"><h3><span class="promo-step">{{ __('៣') }}</span> {{ __('កំណត់ឆ្នាំគោលដៅ') }}</h3></div>
            <div class="lms-filter">
            <div class="field"><label for="to_level">{{ __('ឆ្នាំគោលដៅ') }} <span class="text-danger">*</span></label>
                <select name="to_level" id="to_level" class="form-control" required>
                    <option value="">{{ __('ជ្រើសរើសឆ្នាំ…') }}</option>
                    @foreach (\App\Models\Student::YEAR_LEVELS as $level => $label)
                        <option value="{{ $level }}" @selected(($filters['year_level'] ?? -1) + 1 == $level)>{{ __($label) }}</option>
                    @endforeach
                </select></div>
            <div class="field"><label for="academic_year_id">{{ __('សម្រាប់ឆ្នាំសិក្សា') }}</label>
                <select name="academic_year_id" id="academic_year_id" class="form-control">
                    <option value="">{{ __('មិនកំណត់') }}</option>
                    @foreach ($years as $y)<option value="{{ $y->academic_year_id }}">{{ $y->year_name }}{{ $y->is_active ? ' ★' : '' }}</option>@endforeach
                </select></div>
            <div class="field grow"><label for="note">{{ __('កំណត់សម្គាល់') }}</label><input type="text" name="note" id="note" class="form-control" maxlength="500" placeholder="{{ __('មិនចាំបាច់បំពេញ') }}"></div>
            <button class="btn-lms" id="promoteBtn" disabled><i class="fas fa-level-up-alt"></i> {{ __('ដំឡើងឆ្នាំ') }}</button>
            </div>
            <div id="promoPreview" aria-live="polite"></div>
        </section>
        @endperm
    </form>

    @if ($history->isNotEmpty())
        <details class="lms-card promo-history">
            <summary><i class="fas fa-history text-primary mr-1"></i> {{ __('ប្រវត្តិការដំឡើងឆ្នាំថ្មីៗ') }} ({{ $history->count() }})</summary>
            <div class="table-responsive"><table class="lms-table">
                <thead><tr><th>{{ __('ពេល') }}</th><th>{{ __('និស្សិត') }}</th><th>{{ __('ពី → ទៅ') }}</th><th>{{ __('ដោយ') }}</th><th>{{ __('កំណត់សម្គាល់') }}</th></tr></thead>
                <tbody>
                @foreach ($history as $h)
                    <tr><td>{{ $h->created_at?->format('d/m/Y H:i') }}</td>
                        <td><span class="lms-code">{{ $h->student?->student_code }}</span> {{ trim($h->student?->latin_name ?? '') ?: $h->student?->full_name }}</td>
                        <td><span class="lvl">{{ $h->from_level ?? '—' }}</span> → <span class="lvl">{{ $h->to_level }}</span></td>
                        <td>{{ $h->promoter?->name ?? '—' }}</td><td class="lms-muted">{{ $h->note }}</td></tr>
                @endforeach
                </tbody>
            </table></div>
        </details>
    @endif
</div>
@endsection

@push('scripts')
<script>
(function () {
    const form = document.getElementById('promoForm');
    const all = form.querySelector('#checkAll');
    const picks = [...form.querySelectorAll('.pick:enabled')];
    const target = form.elements.to_level;
    const preview = form.querySelector('#promoPreview');
    if (!target) return;

    function sync() {
        const selected = picks.filter(p => p.checked);
        const n = selected.length;
        all.disabled = !picks.length;
        all.checked = n > 0 && n === picks.length;
        all.indeterminate = n > 0 && n < picks.length;
        picks.forEach(p => p.closest('tr').classList.toggle('picked', p.checked));
        form.querySelector('#pickCount').textContent = n;

        const same = selected.filter(p => p.dataset.level === target.value).length;
        const lower = target.value ? selected.filter(p => Number(p.dataset.level) > Number(target.value)).length : 0;
        const messages = [];
        if (!n) messages.push(@js(__('សូមជ្រើសរើសនិស្សិតក្នុងតារាងខាងលើ។')));
        else if (!target.value) messages.push(@js(__('សូមជ្រើសរើសឆ្នាំគោលដៅ។')));
        else {
            messages.push(@js(__('និស្សិត ')) + (n - same) + @js(__(' នាក់ → ')) + target.selectedOptions[0].text);
            const year = form.elements.academic_year_id;
            if (year.value) messages.push(@js(__('ឆ្នាំសិក្សា ')) + year.selectedOptions[0].text);
            if (same) messages.push(@js(__('រំលង ')) + same + @js(__(' នាក់ ព្រោះស្ថិតនៅឆ្នាំគោលដៅរួចហើយ។')));
            if (lower) messages.push(@js(__('ប្រុងប្រយ័ត្ន! និស្សិត ')) + lower + @js(__(' នាក់នឹងត្រូវប្ដូរទៅឆ្នាំទាបជាងមុន។')));
        }
        preview.classList.toggle('warning', lower > 0);
        preview.textContent = messages.join('\n');
        form.querySelector('#promoteBtn').disabled = !target.value || n === same;
    }
    all.addEventListener('change', () => picks.forEach(p => p.checked = all.checked));
    form.addEventListener('change', sync);
    form.addEventListener('submit', event => {
        sync();
        if (form.querySelector('#promoteBtn').disabled || !confirm(preview.textContent + '\n\n' + @js(__('បញ្ជាក់ការផ្លាស់ប្ដូរនេះ?')))) event.preventDefault();
    });
    sync();
})();
</script>
@endpush
