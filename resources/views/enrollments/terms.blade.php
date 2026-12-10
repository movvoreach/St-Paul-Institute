@extends('layouts.master')

@section('title', 'ពិនិត្យឆមាសនៃការចុះឈ្មោះ | LMS')

@push('styles')
    <link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
    <style>
        .hint { display: inline-flex; gap: 6px; align-items: center; padding: 3px 10px; border-radius: 8px; background: #fffbeb; color: #92400e; font-size: 12.5px; font-weight: 600; }
        .assign-bar { display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; padding: 14px 18px; border-top: 1px solid #e5e7eb; }
        .assign-bar .field { display: flex; flex-direction: column; font-size: 12.5px; font-weight: 600; color: #475569; }
    </style>
@endpush

@section('content')
<div class="lms-page">
    @include('partials.lms.head', ['icon' => 'fa-calendar-check', 'title' => 'ពិនិត្យឆ្នាំ/ឆមាសនៃការចុះឈ្មោះ', 'subtitle' => 'ការចុះឈ្មោះដែលមិនទាន់ភ្ជាប់នឹងឆ្នាំសិក្សា ឬឆមាស — ត្រូវការការពិនិត្យពីអ្នកគ្រប់គ្រង (Needs review)',
        'crumbs' => ['ការចុះឈ្មោះ' => route('enrollments.index'), 'ពិនិត្យឆមាស' => null]])

    <div class="lms-stats">
        <div class="lms-stat {{ $rows->isEmpty() ? 'ok' : 'warn' }}"><span class="ico"><i class="fas fa-search"></i></span><div class="label">ត្រូវពិនិត្យ</div><div class="value">{{ $rows->count() }}</div></div>
        <div class="lms-stat ok"><span class="ico"><i class="fas fa-link"></i></span><div class="label">បានភ្ជាប់រួច</div><div class="value">{{ $linked }}</div></div>
    </div>

    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle mr-1"></i>
        ប្រព័ន្ធ <b>មិន</b>បំពេញឆមាសឲ្យដោយស្វ័យប្រវត្តិទេ។ «ការណែនាំ» គឺផ្អែកលើកាលបរិច្ឆេទចុះឈ្មោះប៉ុណ្ណោះ — សូមផ្ទៀងផ្ទាត់ជាមួយឯកសារដើម មុនពេលភ្ជាប់។
        រាល់ការភ្ជាប់ត្រូវបានកត់ក្នុងកំណត់ហេតុសវនកម្ម។
        <div class="small mt-1">The suggestion is only the term that contains the enrollment date. Confirm against the original records before assigning; every change is audited.</div>
    </div>

    @if ($rows->isEmpty())
        <div class="lms-card"><div class="lms-empty"><i class="fas fa-check-circle text-success"></i> ការចុះឈ្មោះទាំងអស់បានភ្ជាប់នឹងឆ្នាំ និងឆមាសរួចហើយ។</div></div>
    @else
        <form method="POST" action="{{ route('enrollments.terms.assign') }}" class="lms-card"
              onsubmit="return confirm('ភ្ជាប់ការចុះឈ្មោះដែលបានជ្រើសទៅឆមាសនេះ? (Assign the selected enrollments to this term?)');">
            @csrf
            <div class="table-responsive">
                <table class="lms-table">
                    <thead><tr>
                        <th style="width:40px"><input type="checkbox" id="checkAll" aria-label="Select all"></th>
                        <th>និស្សិត</th><th>វគ្គសិក្សា</th><th>ថ្ងៃចុះឈ្មោះ</th><th>ស្ថានភាព</th><th>ឆ្នាំ / ឆមាសបច្ចុប្បន្ន</th><th>ការណែនាំ (ពីកាលបរិច្ឆេទ)</th>
                    </tr></thead>
                    <tbody>
                    @foreach ($rows as $row)
                        @php $e = $row['enrollment']; @endphp
                        <tr>
                            <td><input type="checkbox" name="enrollment_ids[]" value="{{ $e->enrollment_id }}" class="pick" data-hint="{{ $row['hint']?->semester_id }}" aria-label="Select enrollment {{ $e->enrollment_id }}"></td>
                            <td><span class="lms-code">{{ $e->student?->student_code }}</span> {{ trim($e->student?->latin_name ?? '') ?: $e->student?->full_name }}</td>
                            <td><span class="lms-code">{{ $e->course?->course_code }}</span> {{ $e->course?->course_name }}</td>
                            <td>{{ $e->enrollment_date ? \Illuminate\Support\Carbon::parse($e->enrollment_date)->format('d/m/Y') : '—' }}</td>
                            <td>{{ $e->status }}</td>
                            <td class="lms-muted">{{ $e->academicYear?->year_name ?? '—' }} / {{ $e->semester?->semester_name ?? '—' }}</td>
                            <td>@if ($row['hint'])<span class="hint"><i class="fas fa-lightbulb"></i> {{ $row['hint']->label }}</span>@else<span class="lms-muted">គ្មានឆមាសត្រូវនឹងកាលបរិច្ឆេទ</span>@endif</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="assign-bar">
                <div class="field"><span>បានជ្រើស</span><b id="pickCount" style="font-size:20px;color:#0568a0">0</b></div>
                <div class="field"><label for="semester_id">ភ្ជាប់ទៅឆមាស</label>
                    <select name="semester_id" id="semester_id" class="form-control" required>
                        <option value="">— ជ្រើសរើស —</option>
                        @foreach ($semesters as $s)<option value="{{ $s->semester_id }}">{{ $s->label }}</option>@endforeach
                    </select></div>
                <div class="field" style="flex:1;min-width:220px"><label for="note">ប្រភពផ្ទៀងផ្ទាត់ / កំណត់សម្គាល់</label>
                    <input type="text" name="note" id="note" class="form-control" maxlength="300" placeholder="ឧ. ផ្ទៀងផ្ទាត់ជាមួយបញ្ជីឈ្មោះក្រដាស"></div>
                <button class="btn-lms" id="assignBtn" style="height:40px" disabled><i class="fas fa-link"></i> ភ្ជាប់</button>
            </div>
        </form>
    @endif
</div>
@endsection

@push('scripts')
<script>
(function () {
    const all = document.getElementById('checkAll'); if (!all) return;
    const picks = () => Array.from(document.querySelectorAll('.pick'));
    const sync = () => {
        const n = picks().filter(p => p.checked).length;
        document.getElementById('pickCount').textContent = n;
        document.getElementById('assignBtn').disabled = n === 0;
    };
    all.addEventListener('change', e => { picks().forEach(p => p.checked = e.target.checked); sync(); });
    picks().forEach(p => p.addEventListener('change', sync));
    sync();
})();
</script>
@endpush
