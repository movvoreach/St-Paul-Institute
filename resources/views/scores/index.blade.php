@extends('layouts.master')

@section('title', __('ពិន្ទុ | LMS'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
    <style>
        .score-page .lms-filter { margin-bottom: 1rem; }
        .score-page .lms-filter .select2-container { width: 100% !important; }
        .score-page .lms-filter .select2-selection--single { display: flex; align-items: center; height: 42px !important; }
        .score-page .lms-filter .select2-selection--single .select2-selection__rendered { flex: 1; min-width: 0; padding: 0 2rem 0 .75rem; line-height: 1.6 !important; }
        .score-page .lms-filter .select2-selection--single .select2-selection__arrow { top: 0; height: 100%; }
        .score-page .lms-tabs { height: 42px; padding: 3px; border: 1px solid var(--ui-line); border-radius: .25rem; }
        .score-page .lms-tabs a { padding: 0 .9rem; border-radius: .2rem; font-size: .9rem; white-space: nowrap; }
        .score-page .lms-tabs a.active { color: var(--ui-primary); }
        .score-page .table :is(th,td) { vertical-align: middle; white-space: nowrap; }
        .score-page .dataTables_wrapper > .row:nth-child(2) > div { overflow-x: auto; }
        .score-page .grade-badge { width: 36px; height: 36px; border-radius: .5rem; }
        .score-page .score-total { display: flex; align-items: center; gap: .6rem; font-weight: 600; }
        .score-page .score-sub { color: #64748b; font-size: .85rem; }
        .score-page .grade-card { border-radius: .3rem; }
        @media (max-width: 575.98px) {
            .score-page .lms-tabs { display: flex; }
            .score-page .lms-tabs a { flex: 1; justify-content: center; padding: 0 .4rem; }
            .score-page .lms-card-head form, .score-page .lms-card-head form .btn-lms { width: 100%; }
        }
    </style>
@endpush

@php
    $barTone = fn ($v) => $v === null ? '' : ($v < 50 ? 'bad' : ($v < 70 ? 'warn' : ''));
    $tabUrl = fn ($t) => route('scores.index', ['course_id' => $course?->course_id, 'tab' => $t]);
@endphp

@section('content')
<div class="lms-page score-page">
    @include('partials.lms.head', [
        'icon' => 'fa-graduation-cap',
        'title' => __('ពិន្ទុ'),
        'subtitle' => __('គ្រប់គ្រងសៀវភៅពិន្ទុ និងដាក់ពិន្ទុកិច្ចការ (Gradebook)'),
    ])

    @if ($course)
        <div class="lms-stats">
            <div class="lms-stat hero"><span class="ico"><i class="fas fa-chart-line" aria-hidden="true"></i></span><div class="label">{{ __('មធ្យមភាគថ្នាក់') }}</div><div class="value">{{ $summary['avg'] ?? '—' }}<small>{{ $summary['avg'] !== null ? '%' : '' }}</small></div></div>
            <div class="lms-stat info"><span class="ico"><i class="fas fa-user-graduate" aria-hidden="true"></i></span><div class="label">{{ __('និស្សិត') }}</div><div class="value">{{ $summary['students'] }}</div></div>
            <div class="lms-stat ok"><span class="ico"><i class="fas fa-check" aria-hidden="true"></i></span><div class="label">{{ __('ជាប់ (≥ 50%)') }}</div><div class="value">{{ $summary['pass'] }}<small> / {{ $summary['graded_students'] ?? 0 }}</small></div></div>
            <div class="lms-stat warn"><span class="ico"><i class="fas fa-inbox" aria-hidden="true"></i></span><div class="label">{{ __('ត្រូវដាក់ពិន្ទុ') }}</div><div class="value">{{ $summary['to_grade'] }}</div></div>
            <div class="lms-stat mute"><span class="ico"><i class="fas fa-tasks" aria-hidden="true"></i></span><div class="label">{{ __('កិច្ចការ / តេស្ត') }}</div><div class="value">{{ $summary['homeworks'] }}<small> / {{ $summary['quizzes'] }}</small></div></div>
        </div>
    @endif

    <form method="GET" action="{{ route('scores.index') }}" class="lms-card lms-filter">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <div class="field grow">
            <label for="course_id">{{ __('វគ្គសិក្សា') }}</label>
            <select name="course_id" id="course_id" class="form-control select2bs4" onchange="this.form.submit()">
                @forelse ($courses as $c)
                    <option value="{{ $c->course_id }}" @selected($course && $course->course_id === $c->course_id)>{{ $c->course_code }} — {{ $c->course_name }}</option>
                @empty
                    <option>{{ __('មិនមានវគ្គសិក្សា') }}</option>
                @endforelse
            </select>
        </div>
        <div class="field">
            <label>{{ __('បង្ហាញ') }}</label>
            <div class="lms-tabs" role="tablist">
                <a href="{{ $tabUrl('gradebook') }}" class="{{ $tab === 'gradebook' ? 'active' : '' }}" role="tab" aria-selected="{{ $tab === 'gradebook' ? 'true' : 'false' }}"><i class="fas fa-table"></i> {{ __('សៀវភៅពិន្ទុ') }}</a>
                <a href="{{ $tabUrl('grading') }}" class="{{ $tab === 'grading' ? 'active' : '' }}" role="tab" aria-selected="{{ $tab === 'grading' ? 'true' : 'false' }}"><i class="fas fa-pen"></i> {{ __('ត្រូវដាក់ពិន្ទុ') }}
                    @if ($summary['to_grade'])<span class="count">{{ $summary['to_grade'] }}</span>@endif
                </a>
            </div>
        </div>
    </form>

    @if (! $course)
        <div class="lms-card"><div class="lms-empty"><i class="fas fa-chalkboard"></i>{{ __('មិនមានវគ្គសិក្សាដែលមាននិស្សិតចុះឈ្មោះ។') }}</div></div>
    @else
        @if ($tab === 'gradebook')
            <div class="lms-card">
                <div class="lms-card-head">
                    <h3 id="scores-title"><i class="fas fa-table text-primary" aria-hidden="true"></i> {{ __('សៀវភៅពិន្ទុ') }}</h3>
                    @if ($canFinalize && $rows->isNotEmpty())
                        <form method="POST" action="{{ route('scores.finalize', $course) }}"
                              onsubmit="return confirm(@js(__("រក្សាទុកលទ្ធផលផ្លូវការសម្រាប់និស្សិតដែលមានពិន្ទុ?\nពិន្ទុដែលបានរក្សាទុកនឹងប្រើក្នុងព្រឹត្តិប័ត្រពិន្ទុ ហើយមិនប្ដូរទៀតទេ ទោះកែពិន្ទុក្រោយក៏ដោយ។\n(Finalize results?)")));">
                            @csrf
                            <button class="btn-lms"><i class="fas fa-lock" aria-hidden="true"></i> {{ __('រក្សាទុកលទ្ធផលផ្លូវការ') }}
                                <span class="lms-code ml-1" style="background:rgba(255,255,255,.2);color:#fff">{{ $summary['finalized'] }}/{{ $summary['students'] }}</span></button>
                        </form>
                    @endif
                </div>
                @if ($rows->isEmpty())
                    <div class="lms-empty"><i class="fas fa-user-slash"></i>{{ __('មិនមាននិស្សិតក្នុងវគ្គនេះទេ។') }}</div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover datatable w-100 mb-0" aria-labelledby="scores-title">
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('ល.រ') }}</th>
                                    <th scope="col">{{ __('កូដ') }}</th>
                                    <th scope="col">{{ __('និស្សិត') }}</th>
                                    <th scope="col">{{ __('កិច្ចការ') }}</th>
                                    <th scope="col">{{ __('តេស្ត') }}</th>
                                    <th scope="col">{{ __('ពិន្ទុសរុប') }}</th>
                                    <th scope="col">{{ __('លទ្ធផលផ្លូវការ') }}</th>
                                    @if ($canFinalize)<th scope="col" class="text-right" data-orderable="false" data-searchable="false">{{ __('សកម្មភាព') }}</th>@endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rows as $r)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td><span class="lms-code">{{ $r['code'] }}</span></td>
                                        <td data-order="{{ $r['name'] }}">
                                            <div class="lms-person">
                                                <span class="lms-avatar" aria-hidden="true">{{ mb_substr($r['name_kh'] ?: $r['name'], 0, 1) }}</span>
                                                <div>
                                                    <div class="kh">{{ $r['name_kh'] ?: $r['name'] }}</div>
                                                    <div class="latin">{{ $r['name'] }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        @foreach ([['homework', 'homework_done', 'homework_total', __('បានដាក់')], ['quiz', 'quiz_done', 'quiz_total', __('បានធ្វើ')]] as [$key, $done, $total, $word])
                                            <td data-order="{{ $r[$key] ?? -1 }}">
                                                @if ($r[$key] !== null)
                                                    <div class="lms-metric">
                                                        <div class="top">{{ $r[$key] }}% <small>{{ $word }} {{ $r[$done] }}/{{ $r[$total] }}</small></div>
                                                        <div class="lms-bar {{ $barTone($r[$key]) }}"><span style="width: {{ $r[$key] }}%"></span></div>
                                                    </div>
                                                @else
                                                    <span class="score-sub">{{ $word }} {{ $r[$done] }}/{{ $r[$total] }}</span>
                                                @endif
                                            </td>
                                        @endforeach
                                        <td data-order="{{ $r['overall'] ?? -1 }}">
                                            @if ($r['overall'] !== null)
                                                <div class="score-total"><span class="grade-badge grade-{{ $r['letter'] ?? 'none' }}">{{ $r['letter'] ?? '—' }}</span> {{ $r['overall'] }}%</div>
                                            @else
                                                <span class="score-sub">—</span>
                                            @endif
                                        </td>
                                        <td data-order="{{ $r['finalized'] ? $r['final_score'] : -1 }}">
                                            @if ($r['finalized'])
                                                <div class="score-total"><span class="grade-badge grade-{{ $r['final_letter'] }}">{{ $r['final_letter'] }}</span> {{ $r['final_score'] }}% <i class="fas fa-lock text-success" title="{{ __('បានរក្សាទុក') }}" aria-hidden="true"></i></div>
                                            @elseif ($r['enrollment_status'] === 'dropped')
                                                <span class="score-sub">{{ __('បោះបង់ (W)') }}</span>
                                            @else
                                                <span class="score-sub">{{ __('មិនទាន់រក្សាទុក') }}</span>
                                            @endif
                                        </td>
                                        @if ($canFinalize)
                                            <td class="text-right">
                                                @if ($r['finalized'])
                                                    <button type="button" class="btn-lms-soft" data-toggle="modal" data-target="#reopenModal"
                                                        data-action="{{ route('scores.reopen', $r['enrollment_id']) }}" data-name="{{ $r['name'] }}" aria-label="{{ __('បើកលទ្ធផលវិញ') }} {{ $r['name'] }}"><i class="fas fa-unlock" aria-hidden="true"></i> {{ __('បើកវិញ') }}</button>
                                                @endif
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="lms-card-body score-sub"><i class="fas fa-info-circle" aria-hidden="true"></i> {{ __('ពិន្ទុសរុបគិតតាមទម្ងន់នៃលទ្ធផលដែលមាន') }}</div>
                @endif
            </div>
        @else
            <div class="lms-card">
                <div class="lms-card-head">
                    <h3><i class="fas fa-pen text-primary" aria-hidden="true"></i> {{ __('កិច្ចការរង់ចាំដាក់ពិន្ទុ') }}</h3>
                </div>
                <div class="lms-card-body">
                    @unless ($canGrade)
                        <div class="lms-readonly mb-3"><i class="fas fa-lock"></i> {{ __('អ្នកអាចមើលបានតែប៉ុណ្ណោះ — គ្មានសិទ្ធិដាក់ពិន្ទុក្នុងវគ្គនេះ។') }}</div>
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
                                        <div class="latin text-truncate"><i class="fas fa-file-alt"></i> {{ $hw->title }} · {{ $hw->max_points }} {{ __('ពិន្ទុ') }}</div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <span class="pill {{ $late ? 'late' : 'on-time' }}"><i class="fas {{ $late ? 'fa-clock' : 'fa-check' }}"></i> {{ $late ? __('ដាក់យឺត') : __('ទាន់ពេល') }}</span>
                                    <div class="lms-muted mt-1" style="font-size:12px">{{ optional($sub->submitted_at)->format('Y-m-d H:i') }}</div>
                                </div>
                            </div>
                            @if ($sub->answer_text)
                                <div class="answer">{{ $sub->answer_text }}</div>
                            @endif
                            @if ($sub->file_path)
                                <a class="btn-lms-soft mt-2" href="{{ URL::temporarySignedRoute('api.homework.submission.file', now()->addHours(2), ['id' => $sub->id]) }}" target="_blank" rel="noopener"><i class="fas fa-paperclip"></i> {{ $sub->file_name ?: __('ឯកសារភ្ជាប់') }}</a>
                            @endif

                            @if ($canGrade)
                                <form method="POST" action="{{ route('scores.grade', $sub) }}" class="grade-form">
                                    @csrf
                                    <div class="points">
                                        <input type="number" name="grade" class="form-control" min="0" max="{{ $hw->max_points }}" required placeholder="0" aria-label="{{ __('ពិន្ទុ') }}">
                                        <span class="lms-muted">/ {{ $hw->max_points }}</span>
                                    </div>
                                    <div class="d-flex" style="gap:6px">
                                        @foreach ([100, 80, 60] as $pct)
                                            <button type="button" class="btn-lms-soft" data-fill="{{ (int) round($hw->max_points * $pct / 100) }}">{{ $pct }}%</button>
                                        @endforeach
                                    </div>
                                    <textarea name="feedback" class="form-control" placeholder="{{ __('មតិយោបល់សម្រាប់និស្សិត (ស្រេចចិត្ត)') }}" maxlength="5000"></textarea>
                                    <button type="submit" class="btn-lms"><i class="fas fa-check"></i> {{ __('ដាក់ពិន្ទុ') }}</button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <div class="lms-empty"><i class="fas fa-check-double"></i>{{ __('ល្អណាស់! គ្មានកិច្ចការរង់ចាំដាក់ពិន្ទុទេ។') }}</div>
                    @endforelse
                </div>
            </div>
        @endif
    @endif
</div>
@if ($canFinalize ?? false)
<div class="modal fade" id="reopenModal" tabindex="-1" role="dialog" aria-labelledby="reopenTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form method="POST" class="modal-content" id="reopenForm">
            @csrf
            <div class="modal-header"><h5 class="modal-title" id="reopenTitle">{{ __('បើកលទ្ធផលវិញ') }} — <span id="reopenName"></span></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div>
            <div class="modal-body">
                <p class="small text-muted">{{ __('លទ្ធផលដែលបានរក្សាទុកនឹងត្រូវដកចេញ ហើយព្រឹត្តិប័ត្រពិន្ទុនឹងប្រើពិន្ទុបច្ចុប្បន្នវិញ រហូតដល់រក្សាទុកម្ដងទៀត។ មូលហេតុត្រូវកត់ក្នុងកំណត់ហេតុសកម្មភាព។') }}</p>
                <label for="reopenReason">{{ __('មូលហេតុ') }} <span class="text-danger">*</span></label>
                <textarea name="reason" id="reopenReason" class="form-control" rows="3" required minlength="5" maxlength="500"></textarea>
            </div>
            <div class="modal-footer"><button type="button" class="btn-lms-soft" data-dismiss="modal">{{ __('បោះបង់') }}</button><button type="submit" class="btn-lms"><i class="fas fa-unlock" aria-hidden="true"></i> {{ __('បើកវិញ') }}</button></div>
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
