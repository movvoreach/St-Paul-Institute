@extends('layouts.master')

@section('title', 'ដំឡើងឆ្នាំសិក្សា | LMS')

@push('styles')
    <link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
    <style>
        .promo-bar { position: sticky; bottom: 0; z-index: 5; display: flex; flex-wrap: wrap; align-items: flex-end; gap: 10px; padding: 14px 18px; background: #fff; border-top: 1px solid #e5e7eb; box-shadow: 0 -6px 18px rgba(15,23,42,.06); border-radius: 0 0 16px 16px; }
        .promo-bar .field { display: flex; flex-direction: column; font-size: 12.5px; font-weight: 600; color: #475569; }
        .promo-bar select, .promo-bar input { height: 40px; }
        .lvl { display: inline-flex; align-items: center; justify-content: center; min-width: 30px; height: 26px; padding: 0 8px; border-radius: 8px; background: #eef7fc; color: #045280; font-weight: 800; }
        .lvl.none { background: #f1f5f9; color: #94a3b8; }
        .level-chips { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 14px; }
        .level-chips a { padding: 7px 14px; border-radius: 99px; background: #fff; border: 1px solid #e5e7eb; color: #475569; font-weight: 600; font-size: 13.5px; text-decoration: none; }
        .level-chips a.active { background: #0568a0; border-color: #0568a0; color: #fff; }
        .level-chips a span { opacity: .75; margin-left: 4px; }
    </style>
@endpush

@php
    $chip = fn ($level) => route('promotions.index', array_filter(['year_level' => $level, 'department_id' => $filters['department_id'] ?? null]));
@endphp

@section('content')
<div class="lms-page">
    @include('partials.lms.head', ['icon' => 'fa-level-up-alt', 'title' => 'ដំឡើងឆ្នាំសិក្សា', 'subtitle' => 'ដំឡើងនិស្សិតទៅឆ្នាំបន្ទាប់ — រាល់ការផ្លាស់ប្ដូរត្រូវបានកត់ត្រាទុក (Promotion)',
        'crumbs' => ['និស្សិត' => route('students.index'), 'ដំឡើងឆ្នាំសិក្សា' => null]])

    <div class="level-chips" aria-label="Year level">
        <a href="{{ $chip(null) }}" class="{{ empty($filters['year_level']) ? 'active' : '' }}">ទាំងអស់<span>{{ $levels->sum() }}</span></a>
        @foreach (\App\Models\Student::YEAR_LEVELS as $level => $label)
            <a href="{{ $chip($level) }}" class="{{ ($filters['year_level'] ?? null) == $level ? 'active' : '' }}">{{ $label }}<span>{{ $levels[$level] ?? 0 }}</span></a>
        @endforeach
        @if ($levels[''] ?? $levels[null] ?? 0)
            <span class="lms-muted align-self-center small"><i class="fas fa-info-circle"></i> មិនទាន់កំណត់ឆ្នាំ៖ {{ $levels[''] ?? $levels[null] }} នាក់ — កំណត់នៅទម្រង់កែប្រែនិស្សិត</span>
        @endif
    </div>

    <form method="GET" class="lms-card lms-filter">
        @if (! empty($filters['year_level']))<input type="hidden" name="year_level" value="{{ $filters['year_level'] }}">@endif
        <div class="field grow">
            <label for="department_id">ជំនាញ / កម្មវិធីសិក្សា</label>
            <select name="department_id" id="department_id" class="form-control" onchange="this.form.submit()">
                <option value="">ទាំងអស់</option>
                @foreach ($programs as $p)
                    <option value="{{ $p->department_id }}" @selected(($filters['department_id'] ?? null) == $p->department_id)>{{ $p->department_name }}</option>
                @endforeach
            </select>
        </div>
        <div class="field grow"><label for="q">ស្វែងរក</label><input type="search" name="q" id="q" class="form-control" value="{{ $filters['q'] ?? '' }}" placeholder="ឈ្មោះ ឬអត្តលេខ…"></div>
        <button class="btn-lms" style="height:42px"><i class="fas fa-search"></i></button>
    </form>

    <form method="POST" action="{{ route('promotions.store') }}" class="lms-card" id="promoForm"
          onsubmit="return confirm('ដំឡើងឆ្នាំសម្រាប់និស្សិតដែលបានជ្រើស? (Promote the selected students?)');">
        @csrf
        <div class="table-responsive">
            <table class="lms-table">
                <thead><tr>
                    <th style="width:40px"><input type="checkbox" id="checkAll" aria-label="Select all"></th>
                    <th>និស្សិត</th><th>ជំនាញ</th><th>ឆ្នាំចូលរៀន</th><th class="text-center">ឆ្នាំបច្ចុប្បន្ន</th><th class="text-center">លទ្ធផលរក្សាទុក</th>
                </tr></thead>
                <tbody>
                @forelse ($students as $s)
                    <tr>
                        <td><input type="checkbox" name="student_ids[]" value="{{ $s->student_id }}" class="pick" @disabled(! $s->year_level) aria-label="Select {{ $s->student_code }}"></td>
                        <td><b>{{ trim($s->latin_name) ?: $s->full_name }}</b> <span class="lms-code">{{ $s->student_code }}</span>
                            <div class="lms-muted small">{{ $s->full_name }}</div></td>
                        <td>{{ $s->program?->department_name ?? '—' }}</td>
                        <td>{{ $s->admissionYear?->year_name ?? '—' }}</td>
                        <td class="text-center"><span class="lvl {{ $s->year_level ? '' : 'none' }}">{{ $s->year_level ?: '—' }}</span></td>
                        <td class="text-center">
                            {{ $s->finalized_count }} វគ្គ
                            @if ($s->failed_count)<span class="badge badge-danger ml-1" title="ធ្លាក់">ធ្លាក់ {{ $s->failed_count }}</span>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="lms-empty"><i class="fas fa-user-graduate"></i> រកមិនឃើញនិស្សិត។</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($students->hasPages())<div class="lms-card-body">{{ $students->links('pagination::bootstrap-4') }}</div>@endif

        @perm('students.promote')
        <div class="promo-bar">
            <div class="field"><span>បានជ្រើស</span><b id="pickCount" style="font-size:20px;color:#0568a0">0</b></div>
            <div class="field"><label for="to_level">ដំឡើងទៅ</label>
                <select name="to_level" id="to_level" class="form-control" required>
                    @foreach (\App\Models\Student::YEAR_LEVELS as $level => $label)
                        <option value="{{ $level }}" @selected(($filters['year_level'] ?? 0) + 1 == $level)>{{ $label }}</option>
                    @endforeach
                </select></div>
            <div class="field"><label for="academic_year_id">សម្រាប់ឆ្នាំសិក្សា</label>
                <select name="academic_year_id" id="academic_year_id" class="form-control">
                    <option value="">—</option>
                    @foreach ($years as $y)<option value="{{ $y->academic_year_id }}">{{ $y->year_name }}{{ $y->is_active ? ' ★' : '' }}</option>@endforeach
                </select></div>
            <div class="field" style="flex:1;min-width:200px"><label for="note">កំណត់សម្គាល់</label><input type="text" name="note" id="note" class="form-control" maxlength="500"></div>
            <button class="btn-lms" style="height:40px" id="promoteBtn" disabled><i class="fas fa-level-up-alt"></i> ដំឡើងឆ្នាំ</button>
        </div>
        @endperm
    </form>

    @if ($history->isNotEmpty())
        <div class="lms-card">
            <div class="lms-card-head"><h3><i class="fas fa-history text-primary mr-1"></i> ការដំឡើងថ្មីៗ</h3></div>
            <div class="table-responsive"><table class="lms-table">
                <thead><tr><th>ពេល</th><th>និស្សិត</th><th>ពី → ទៅ</th><th>ដោយ</th><th>កំណត់សម្គាល់</th></tr></thead>
                <tbody>
                @foreach ($history as $h)
                    <tr><td>{{ $h->created_at?->format('d/m/Y H:i') }}</td>
                        <td><span class="lms-code">{{ $h->student?->student_code }}</span> {{ trim($h->student?->latin_name ?? '') ?: $h->student?->full_name }}</td>
                        <td><span class="lvl">{{ $h->from_level ?? '—' }}</span> → <span class="lvl">{{ $h->to_level }}</span></td>
                        <td>{{ $h->promoter?->name ?? '—' }}</td><td class="lms-muted">{{ $h->note }}</td></tr>
                @endforeach
                </tbody>
            </table></div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
(function () {
    const picks = () => Array.from(document.querySelectorAll('.pick:not(:disabled)'));
    const sync = () => {
        const n = picks().filter(p => p.checked).length;
        const c = document.getElementById('pickCount'); if (c) c.textContent = n;
        const b = document.getElementById('promoteBtn'); if (b) b.disabled = n === 0;
    };
    document.getElementById('checkAll').addEventListener('change', e => { picks().forEach(p => p.checked = e.target.checked); sync(); });
    document.querySelectorAll('.pick').forEach(p => p.addEventListener('change', sync));
    sync();
})();
</script>
@endpush
