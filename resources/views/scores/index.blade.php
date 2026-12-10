@extends('layouts.master')

@section('title', 'ពិន្ទុ | LMS')

@push('styles')
    <link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
@endpush

@php
    $barTone = fn ($v) => $v === null ? '' : ($v < 50 ? 'bad' : ($v < 70 ? 'warn' : ''));
    $tabUrl = fn ($t) => route('scores.index', ['course_id' => $course?->course_id, 'tab' => $t]);
@endphp

@section('content')
<div class="lms-page">
    <div class="lms-head">
        <div class="title">
            <span class="icon"><i class="fas fa-graduation-cap"></i></span>
            <div>
                <h1>ពិន្ទុ</h1>
                <p>សៀវភៅពិន្ទុ និងការដាក់ពិន្ទុកិច្ចការ (Gradebook)</p>
            </div>
        </div>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">ផ្ទាំងគ្រប់គ្រង</a></li>
            <li class="breadcrumb-item active">ពិន្ទុ</li>
        </ol>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert" style="border-radius:14px">
            <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        </div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" style="border-radius:14px">{{ $errors->first() }}</div>
    @endif

    <form method="GET" action="{{ route('scores.index') }}" class="lms-card lms-filter">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <div class="field grow">
            <label for="course_id">វគ្គសិក្សា</label>
            <select name="course_id" id="course_id" class="form-control select2bs4" onchange="this.form.submit()">
                @forelse ($courses as $c)
                    <option value="{{ $c->course_id }}" @selected($course && $course->course_id === $c->course_id)>{{ $c->course_code }} — {{ $c->course_name }}</option>
                @empty
                    <option>មិនមានវគ្គសិក្សា</option>
                @endforelse
            </select>
        </div>
        <div class="field">
            <label>បង្ហាញ</label>
            <div class="lms-tabs" role="tablist">
                <a href="{{ $tabUrl('gradebook') }}" class="{{ $tab === 'gradebook' ? 'active' : '' }}" role="tab" aria-selected="{{ $tab === 'gradebook' ? 'true' : 'false' }}"><i class="fas fa-table"></i> សៀវភៅពិន្ទុ</a>
                <a href="{{ $tabUrl('grading') }}" class="{{ $tab === 'grading' ? 'active' : '' }}" role="tab" aria-selected="{{ $tab === 'grading' ? 'true' : 'false' }}"><i class="fas fa-pen"></i> ត្រូវដាក់ពិន្ទុ
                    @if ($summary['to_grade'])<span class="count">{{ $summary['to_grade'] }}</span>@endif
                </a>
            </div>
        </div>
    </form>

    @if (! $course)
        <div class="lms-card mt-3"><div class="lms-empty"><i class="fas fa-chalkboard"></i>មិនមានវគ្គសិក្សាដែលមាននិស្សិតចុះឈ្មោះ។</div></div>
    @else
        <div class="lms-stats mt-3">
            <div class="lms-stat hero"><span class="ico"><i class="fas fa-chart-line"></i></span><div class="label">មធ្យមភាគថ្នាក់</div><div class="value">{{ $summary['avg'] ?? '—' }}<small>{{ $summary['avg'] !== null ? '%' : '' }}</small></div></div>
            <div class="lms-stat info"><span class="ico"><i class="fas fa-user-graduate"></i></span><div class="label">និស្សិត</div><div class="value">{{ $summary['students'] }}</div></div>
            <div class="lms-stat ok"><span class="ico"><i class="fas fa-check"></i></span><div class="label">ជាប់ (≥ 50%)</div><div class="value">{{ $summary['pass'] }}<small> / {{ $summary['graded_students'] ?? 0 }}</small></div></div>
            <div class="lms-stat warn"><span class="ico"><i class="fas fa-inbox"></i></span><div class="label">ត្រូវដាក់ពិន្ទុ</div><div class="value">{{ $summary['to_grade'] }}</div></div>
            <div class="lms-stat mute"><span class="ico"><i class="fas fa-tasks"></i></span><div class="label">កិច្ចការ / តេស្ត</div><div class="value">{{ $summary['homeworks'] }}<small> / {{ $summary['quizzes'] }}</small></div></div>
        </div>

        @if ($tab === 'gradebook')
            <div class="lms-card">
                <div class="lms-card-head">
                    <h3><i class="fas fa-table text-primary mr-1"></i> {{ $course->course_code }} · {{ $course->course_name }}</h3>
                    <span class="lms-muted"><i class="fas fa-info-circle"></i> ពិន្ទុសរុប = កិច្ចការ 40% + តេស្ត 40% + វត្តមាន 20%</span>
                    @if ($canFinalize && $rows->isNotEmpty())
                        <form method="POST" action="{{ route('scores.finalize', $course) }}"
                              onsubmit="return confirm('រក្សាទុកលទ្ធផលផ្លូវការសម្រាប់និស្សិតដែលមានពិន្ទុ?\nពិន្ទុដែលបានរក្សាទុកនឹងប្រើក្នុងព្រឹត្តិប័ត្រពិន្ទុ ហើយមិនប្ដូរទៀតទេ ទោះកែពិន្ទុក្រោយក៏ដោយ។\n(Finalize results?)');">
                            @csrf
                            <button class="btn-lms"><i class="fas fa-lock" aria-hidden="true"></i> រក្សាទុកលទ្ធផលផ្លូវការ
                                <span class="lms-code ml-1" style="background:rgba(255,255,255,.2);color:#fff">{{ $summary['finalized'] }}/{{ $summary['students'] }}</span></button>
                        </form>
                    @endif
                </div>
                @if ($rows->isEmpty())
                    <div class="lms-empty"><i class="fas fa-user-slash"></i>មិនមាននិស្សិតក្នុងវគ្គនេះទេ។</div>
                @else
                    <div class="card-body">
                        <table class="lms-table datatable" style="width:100%">
                            <thead><tr><th>និស្សិត</th><th>កិច្ចការ</th><th>តេស្ត</th><th>វត្តមាន</th><th>សរុប</th><th>លទ្ធផលផ្លូវការ</th></tr></thead>
                            <tbody>
                                @foreach ($rows as $r)
                                    <tr>
                                        <td data-order="{{ $r['name'] }}">
                                            <div class="lms-person">
                                                <span class="lms-avatar">{{ mb_substr($r['name_kh'] ?: $r['name'], 0, 1) }}</span>
                                                <div style="min-width:0">
                                                    <div class="kh text-truncate">{{ $r['name_kh'] ?: $r['name'] }}</div>
                                                    <div class="latin text-truncate">{{ $r['name'] }} · <span class="lms-code">{{ $r['code'] }}</span></div>
                                                </div>
                                            </div>
                                        </td>
                                        @foreach ([['homework', 'homework_done', 'homework_total', 'បានដាក់'], ['quiz', 'quiz_done', 'quiz_total', 'បានធ្វើ']] as [$key, $done, $total, $word])
                                            <td data-order="{{ $r[$key] ?? -1 }}">
                                                @if ($r[$key] !== null)
                                                    <div class="lms-metric">
                                                        <div class="top">{{ $r[$key] }}% <small>{{ $word }} {{ $r[$done] }}/{{ $r[$total] }}</small></div>
                                                        <div class="lms-bar {{ $barTone($r[$key]) }}"><span style="width: {{ $r[$key] }}%"></span></div>
                                                    </div>
                                                @else
                                                    <span class="lms-muted">— <small>({{ $word }} {{ $r[$done] }}/{{ $r[$total] }})</small></span>
                                                @endif
                                            </td>
                                        @endforeach
                                        <td data-order="{{ $r['attendance'] ?? -1 }}">
                                            @if ($r['attendance'] !== null)
                                                <div class="lms-metric">
                                                    <div class="top">{{ $r['attendance'] }}%</div>
                                                    <div class="lms-bar {{ $barTone($r['attendance']) }}"><span style="width: {{ $r['attendance'] }}%"></span></div>
                                                </div>
                                            @else
                                                <span class="lms-muted">—</span>
                                            @endif
                                        </td>
                                        <td data-order="{{ $r['overall'] ?? -1 }}">
                                            <div class="d-flex align-items-center" style="gap:10px">
                                                <span class="grade-badge grade-{{ $r['letter'] ?? 'none' }}">{{ $r['letter'] ?? '—' }}</span>
                                                <span style="font-weight:800">{{ $r['overall'] !== null ? $r['overall'].'%' : '' }}</span>
                                            </div>
                                        </td>
                                        <td data-order="{{ $r['finalized'] ? $r['final_score'] : -1 }}">
                                            @if ($r['finalized'])
                                                <span class="grade-badge grade-{{ $r['final_letter'] }}">{{ $r['final_letter'] }}</span>
                                                <b>{{ $r['final_score'] }}%</b> <i class="fas fa-lock text-success ml-1" title="បានរក្សាទុក (Finalized)"></i>
                                                @if ($canFinalize)
                                                    <button type="button" class="btn btn-link btn-sm p-0 ml-2" data-toggle="modal" data-target="#reopenModal"
                                                        data-action="{{ route('scores.reopen', $r['enrollment_id']) }}" data-name="{{ $r['name'] }}">បើកវិញ</button>
                                                @endif
                                            @elseif ($r['enrollment_status'] === 'dropped')
                                                <span class="lms-muted">បោះបង់ (W)</span>
                                            @else
                                                <span class="lms-muted">មិនទាន់រក្សាទុក</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @else
            <div class="lms-card">
                <div class="lms-card-head">
                    <h3><i class="fas fa-pen text-primary mr-1"></i> កិច្ចការរង់ចាំដាក់ពិន្ទុ <span class="lms-code ml-1">{{ $queue->count() }}</span></h3>
                </div>
                <div class="lms-card-body">
                    @unless ($canGrade)
                        <div class="lms-readonly mb-3"><i class="fas fa-lock"></i> អ្នកអាចមើលបានតែប៉ុណ្ណោះ — គ្មានសិទ្ធិដាក់ពិន្ទុក្នុងវគ្គនេះ។</div>
                    @endunless
                    @forelse ($queue as $sub)
                        @php
                            $hw = $sub->homework;
                            $who = trim(($sub->user?->first_name_latin ?? '').' '.($sub->user?->last_name_latin ?? '')) ?: ($sub->user?->name ?? 'Student');
                            $late = $sub->status === 'late';
                        @endphp
                        <div class="grade-card" id="sub-{{ $sub->id }}">
                            <div class="d-flex flex-wrap justify-content-between align-items-start" style="gap:10px">
                                <div class="lms-person">
                                    <span class="lms-avatar">{{ mb_substr($who, 0, 1) }}</span>
                                    <div style="min-width:0">
                                        <div class="kh text-truncate">{{ $who }}</div>
                                        <div class="latin text-truncate"><i class="fas fa-file-alt"></i> {{ $hw->title }} · {{ $hw->max_points }} ពិន្ទុ</div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <span class="pill {{ $late ? 'late' : 'on-time' }}"><i class="fas {{ $late ? 'fa-clock' : 'fa-check' }}"></i> {{ $late ? 'ដាក់យឺត' : 'ទាន់ពេល' }}</span>
                                    <div class="lms-muted mt-1" style="font-size:12px">{{ optional($sub->submitted_at)->format('d/m/Y H:i') }}</div>
                                </div>
                            </div>
                            @if ($sub->answer_text)
                                <div class="answer">{{ $sub->answer_text }}</div>
                            @endif
                            @if ($sub->file_path)
                                <a class="btn-lms-soft mt-2" href="{{ URL::temporarySignedRoute('api.homework.submission.file', now()->addHours(2), ['id' => $sub->id]) }}" target="_blank" rel="noopener"><i class="fas fa-paperclip"></i> {{ $sub->file_name ?: 'ឯកសារភ្ជាប់' }}</a>
                            @endif

                            @if ($canGrade)
                                <form method="POST" action="{{ route('scores.grade', $sub) }}" class="grade-form">
                                    @csrf
                                    <div class="points">
                                        <input type="number" name="grade" class="form-control" min="0" max="{{ $hw->max_points }}" required placeholder="0" aria-label="ពិន្ទុ">
                                        <span class="lms-muted">/ {{ $hw->max_points }}</span>
                                    </div>
                                    <div class="d-flex" style="gap:6px">
                                        @foreach ([100, 80, 60] as $pct)
                                            <button type="button" class="btn-lms-soft" data-fill="{{ (int) round($hw->max_points * $pct / 100) }}">{{ $pct }}%</button>
                                        @endforeach
                                    </div>
                                    <textarea name="feedback" class="form-control" placeholder="មតិយោបល់សម្រាប់និស្សិត (ស្រេចចិត្ត)" maxlength="5000"></textarea>
                                    <button type="submit" class="btn-lms"><i class="fas fa-check"></i> ដាក់ពិន្ទុ</button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <div class="lms-empty"><i class="fas fa-check-double"></i>ល្អណាស់! គ្មានកិច្ចការរង់ចាំដាក់ពិន្ទុទេ។</div>
                    @endforelse
                </div>
            </div>
        @endif
    @endif
</div>
@if ($canFinalize ?? false)
<div class="modal fade" id="reopenModal" tabindex="-1" role="dialog" aria-labelledby="reopenTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form method="POST" class="modal-content" id="reopenForm" style="border-radius:16px">
            @csrf
            <div class="modal-header"><h5 class="modal-title" id="reopenTitle">បើកលទ្ធផលវិញ — <span id="reopenName"></span></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div>
            <div class="modal-body">
                <p class="small text-muted">លទ្ធផលដែលបានរក្សាទុកនឹងត្រូវដកចេញ ហើយព្រឹត្តិប័ត្រពិន្ទុនឹងប្រើពិន្ទុបច្ចុប្បន្នវិញ រហូតដល់រក្សាទុកម្ដងទៀត។ មូលហេតុត្រូវកត់ក្នុងកំណត់ហេតុសកម្មភាព។</p>
                <label for="reopenReason">មូលហេតុ *</label>
                <textarea name="reason" id="reopenReason" class="form-control" rows="3" required minlength="5" maxlength="500"></textarea>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">បោះបង់</button><button class="btn btn-warning">បើកវិញ</button></div>
        </form>
    </div>
</div>
@push('scripts')
<script>
$('#reopenModal').on('show.bs.modal', function (e) {
    const b = $(e.relatedTarget);
    $('#reopenForm').attr('action', b.data('action'));
    $('#reopenName').text(b.data('name'));
    $('#reopenReason').val('');
});
</script>
@endpush
@endif
@endsection

@push('scripts')
<script>
    // Quick-fill buttons (100% / 80% / 60% of the max points).
    document.querySelectorAll('[data-fill]').forEach(btn => btn.addEventListener('click', () => {
        const input = btn.closest('form').querySelector('input[name=grade]');
        input.value = btn.dataset.fill;
        input.focus();
    }));
</script>
@endpush
