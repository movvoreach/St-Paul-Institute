{{-- Teacher workspace: my courses today, grading queue, at-risk students, deadlines. Expects $workspace. --}}
<style>
    .tw-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 14px; }
    .tw-course { display: flex; flex-direction: column; gap: 10px; padding: 16px; border-radius: 14px; background: #fff; border: 1px solid #e5e7eb; }
    .tw-course h4 { margin: 0; font-size: 15px; font-weight: 700; color: #0f172a; line-height: 1.4; }
    .tw-course .code { font-size: 12px; font-weight: 700; color: #0568a0; letter-spacing: .02em; }
    .tw-course .nums { display: flex; gap: 14px; font-size: 13px; color: #475569; }
    .tw-course .nums b { display: block; font-size: 18px; color: #0f172a; }
    .tw-roll { display: inline-flex; align-items: center; gap: 6px; padding: 3px 10px; border-radius: 99px; font-size: 12.5px; font-weight: 600; width: fit-content; }
    .tw-roll.done { background: #dcfce7; color: #15803d; }
    .tw-roll.todo { background: #fef3c7; color: #b45309; }
    .tw-course .links { display: flex; flex-wrap: wrap; gap: 6px; margin-top: auto; }
    .tw-course .links a { padding: 5px 10px; border-radius: 8px; background: #f1f5f9; color: #334155; font-size: 12.5px; font-weight: 600; text-decoration: none; }
    .tw-course .links a:hover { background: #e0f2fe; color: #0568a0; }
    .tw-course .links a.hot { background: #0568a0; color: #fff; }
    .tw-list { list-style: none; margin: 0; padding: 0; }
    .tw-list li { display: flex; align-items: center; gap: 10px; padding: 10px 0; border-bottom: 1px solid #f1f5f9; }
    .tw-list li:last-child { border-bottom: 0; }
    .tw-list .grow { flex: 1; min-width: 0; }
    .tw-list .grow b { display: block; font-size: 13.5px; color: #0f172a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .tw-list .grow small { color: #64748b; }
    .tw-pill { padding: 2px 9px; border-radius: 99px; font-size: 12px; font-weight: 700; white-space: nowrap; }
    .tw-pill.bad { background: #ffe4e6; color: #be123c; } .tw-pill.warn { background: #fef3c7; color: #b45309; } .tw-pill.info { background: #e0f2fe; color: #0369a1; }
    .tw-empty { padding: 18px 0; text-align: center; color: #94a3b8; font-size: 13.5px; }
    .tw-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin: 6px 0 12px; }
    .tw-head h2 { margin: 0; font-size: 18px; font-weight: 700; color: #0f172a; }
</style>

@php
    $ws = $workspace;
    $rateTone = fn ($r) => $r === null ? 'info' : ($r < 75 ? 'bad' : ($r < 90 ? 'warn' : 'info'));
@endphp

<div class="tw-head">
    <h2><i class="fas fa-chalkboard-teacher text-primary mr-1"></i> ថ្ងៃនេះ (Today) · {{ now()->format('d/m/Y') }}</h2>
    <div class="d-flex flex-wrap" style="gap:8px">
        @if ($ws['not_taken_today'])<span class="tw-pill warn"><i class="fas fa-clipboard-list"></i> {{ $ws['not_taken_today'] }} វគ្គមិនទាន់កត់វត្តមាន</span>@endif
        @if ($ws['queue_total'])<span class="tw-pill bad"><i class="fas fa-inbox"></i> {{ $ws['queue_total'] }} រង់ចាំដាក់ពិន្ទុ</span>@endif
    </div>
</div>

@if ($ws['courses']->isEmpty())
    <div class="card dash-card mb-4"><div class="card-body tw-empty"><i class="fas fa-book-open"></i> អ្នកមិនទាន់ត្រូវបានចាត់តាំងឲ្យបង្រៀនវគ្គណាមួយនៅឡើយទេ។ (No courses assigned yet.)</div></div>
@else
    <div class="tw-grid mb-4">
        @foreach ($ws['courses'] as $c)
            <div class="tw-course">
                <div>
                    <span class="code">{{ $c['course']->course_code }}</span>
                    <h4>{{ $c['course']->course_name }}</h4>
                </div>
                <span class="tw-roll {{ $c['taken_today'] ? 'done' : 'todo' }}">
                    <i class="fas {{ $c['taken_today'] ? 'fa-check-circle' : 'fa-clock' }}"></i>
                    {{ $c['taken_today'] ? 'បានកត់វត្តមានថ្ងៃនេះ' : 'មិនទាន់កត់វត្តមាន' }}
                </span>
                <div class="nums">
                    <span><b>{{ $c['students'] }}</b>និស្សិត</span>
                    <span><b>{{ $c['attendance_rate'] !== null ? $c['attendance_rate'].'%' : '—' }}</b>វត្តមាន</span>
                    <span><b class="{{ $c['to_grade'] ? 'text-danger' : '' }}">{{ $c['to_grade'] }}</b>ត្រូវដាក់ពិន្ទុ</span>
                </div>
                <div class="links">
                    @perm('attendance.view')<a href="{{ route('attendances.index', ['course_id' => $c['course']->course_id, 'date' => now()->toDateString()]) }}" class="{{ $c['taken_today'] ? '' : 'hot' }}"><i class="fas fa-clipboard-check"></i> វត្តមាន</a>@endperm
                    @perm('grades.view')<a href="{{ route('scores.index', ['course_id' => $c['course']->course_id, 'tab' => $c['to_grade'] ? 'grading' : 'gradebook']) }}" class="{{ $c['to_grade'] ? 'hot' : '' }}"><i class="fas fa-graduation-cap"></i> ពិន្ទុ</a>@endperm
                    @perm('reports.view')<a href="{{ route('reports.show', ['type' => 'grades', 'course_id' => $c['course']->course_id]) }}"><i class="fas fa-chart-pie"></i> របាយការណ៍</a>@endperm
                </div>
            </div>
        @endforeach
    </div>
@endif

<div class="row">
    <div class="col-lg-4 mb-4">
        <div class="card dash-card h-100">
            <div class="card-header"><h3 class="dash-card-title"><i class="fas fa-inbox text-danger mr-1"></i> រង់ចាំដាក់ពិន្ទុ (To grade)</h3></div>
            <div class="card-body py-1">
                @if ($ws['queue']->isEmpty())
                    <div class="tw-empty"><i class="fas fa-check-circle text-success"></i> គ្មានកិច្ចការរង់ចាំទេ</div>
                @else
                    <ul class="tw-list">
                        @foreach ($ws['queue'] as $q)
                            <li>
                                <div class="grow"><b>{{ $q['student'] }}</b><small>{{ $q['submission']->homework?->course?->course_code }} · {{ $q['submission']->homework?->title }}</small></div>
                                <span class="tw-pill {{ $q['submission']->submitted_at && $q['submission']->submitted_at->lt(now()->subDays(3)) ? 'bad' : 'info' }}">{{ $q['submission']->submitted_at?->diffForHumans(null, true) ?? '—' }}</span>
                                <a href="{{ $q['url'] }}" class="btn btn-sm btn-outline-primary" aria-label="Grade"><i class="fas fa-pen"></i></a>
                            </li>
                        @endforeach
                    </ul>
                    @if ($ws['queue_total'] > $ws['queue']->count())<p class="text-muted small mb-2">+ {{ $ws['queue_total'] - $ws['queue']->count() }} ទៀត</p>@endif
                @endif
            </div>
        </div>
    </div>
    <div class="col-lg-4 mb-4">
        <div class="card dash-card h-100">
            <div class="card-header"><h3 class="dash-card-title"><i class="fas fa-user-clock text-warning mr-1"></i> និស្សិតត្រូវយកចិត្តទុកដាក់ (At risk)</h3></div>
            <div class="card-body py-1">
                @if ($ws['at_risk']->isEmpty())
                    <div class="tw-empty"><i class="fas fa-smile text-success"></i> វត្តមានល្អទាំងអស់ (≥ {{ \App\Services\TeacherDashboardService::AT_RISK_RATE }}%)</div>
                @else
                    <ul class="tw-list">
                        @foreach ($ws['at_risk'] as $r)
                            <li>
                                <div class="grow"><b>{{ $r['student'] ? (trim($r['student']->first_name_latin.' '.$r['student']->last_name_latin) ?: trim($r['student']->first_name.' '.$r['student']->last_name)) : '—' }}</b>
                                    <small>{{ $r['student']?->student_code }} · {{ $r['course_code'] }} · {{ $r['recorded'] }} ដង</small></div>
                                <span class="tw-pill {{ $rateTone($r['rate']) }}">{{ $r['rate'] }}%</span>
                                @if ($r['student'])@perm('students.view')<a href="{{ route('students.show', $r['student']->student_id) }}" class="btn btn-sm btn-outline-secondary" aria-label="Student"><i class="fas fa-user"></i></a>@endperm @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
                <p class="text-muted small mb-2">វត្តមានក្រោម {{ \App\Services\TeacherDashboardService::AT_RISK_RATE }}% (យ៉ាងហោចណាស់ {{ \App\Services\TeacherDashboardService::MIN_SESSIONS }} ដងដែលបានកត់)</p>
            </div>
        </div>
    </div>
    <div class="col-lg-4 mb-4">
        <div class="card dash-card h-100">
            <div class="card-header"><h3 class="dash-card-title"><i class="fas fa-hourglass-half text-primary mr-1"></i> ថ្ងៃផុតកំណត់ ៧ ថ្ងៃខាងមុខ (Due soon)</h3></div>
            <div class="card-body py-1">
                @if ($ws['deadlines']->isEmpty())
                    <div class="tw-empty"><i class="fas fa-calendar-check"></i> គ្មានថ្ងៃផុតកំណត់ក្នុង ៧ ថ្ងៃខាងមុខទេ</div>
                @else
                    <ul class="tw-list">
                        @foreach ($ws['deadlines'] as $d)
                            <li>
                                <span class="tw-pill {{ $d['kind'] === 'quiz' ? 'warn' : 'info' }}"><i class="fas {{ $d['kind'] === 'quiz' ? 'fa-question-circle' : 'fa-tasks' }}"></i></span>
                                <div class="grow"><b>{{ $d['title'] }}</b><small>{{ $d['course_code'] }} · {{ $d['due_at']->format('D d/m H:i') }} · បានដាក់ {{ $d['done'] }}</small></div>
                            </li>
                        @endforeach
                    </ul>
                @endif
                @perm('calendar.view')<a href="{{ route('calendar.index') }}" class="small d-inline-block mb-2">មើលប្រតិទិន <i class="fas fa-arrow-right"></i></a>@endperm
            </div>
        </div>
    </div>
</div>
