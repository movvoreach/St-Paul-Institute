{{--
    One official academic transcript (one student, A4). Used for single, bulk and by-course printing.
    <x-transcript.document :t="$transcript" :issued="$issuedAt" />
    $t comes from App\Services\TranscriptService::forStudents().
--}}
@props(['t', 'issued'])

@php
    $inst = config('academic.institution');
    $s = $t['student'];
    $sum = $t['summary'];
    $fmtNum = fn ($v, $d = 2) => $v === null ? '—' : number_format((float) $v, $d);
    $resultText = [
        'graded' => null,
        'in_progress' => ['IP', 'In progress'],
        'withdrawn' => ['W', 'Withdrawn'],
        'not_graded' => ['NG', 'Not graded'],
        'other' => ['—', '—'],
    ];
    $latin = trim(($s->first_name_latin ?? '').' '.($s->last_name_latin ?? ''));
    $khmer = trim(($s->first_name ?? '').' '.($s->last_name ?? ''));
    $docNo = 'TR-'.$s->student_code.'-'.$issued->format('Ymd');

    if ($sum['courses'] === 0) {
        $final = [__('មិនទាន់មានកំណត់ត្រាសិក្សា'), 'No academic records'];
    } elseif ($sum['in_progress'] > 0) {
        $final = [__('កំពុងសិក្សា'), 'Studies in progress'];
    } elseif ($sum['failed'] > 0) {
        $final = [__('ធ្លាក់ ').$sum['failed'].__(' មុខវិជ្ជា'), $sum['failed'].' course(s) failed'];
    } elseif ($sum['graded'] > 0 && $sum['not_graded'] === 0) {
        $final = [__('ជាប់គ្រប់មុខវិជ្ជា'), 'Passed all courses'];
    } else {
        $final = [__('មិនទាន់មានពិន្ទុពេញលេញ'), 'Results incomplete'];
    }
@endphp

<article class="t-sheet" aria-label="Academic transcript {{ $s->student_code }}">
    <div class="t-frame">
        {{-- Letterhead --}}
        <header class="t-head">
            <img src="{{ asset($inst['logo']) }}" alt="{{ $inst['name_en'] }} logo" class="t-logo">
            <div class="t-inst">
                <div class="kh">{{ $inst['name_kh'] }}</div>
                <div class="en">{{ strtoupper($inst['name_en']) }}</div>
                @if ($inst['address'])<div class="addr">{{ $inst['address'] }}</div>@endif
            </div>
            <div class="t-photo">
                @if ($t['photo'])
                    <img src="{{ $t['photo'] }}" alt="Photo of {{ $latin ?: $khmer }}">
                @else
                    <span>{{ mb_strtoupper(mb_substr($latin ?: $khmer ?: '?', 0, 1)) }}</span><small>Photo<br>4×6</small>
                @endif
            </div>
        </header>
        <div class="t-rule"></div>

        <div class="t-title">
            <h1 class="kh">{{ __('ប្រតិបត្តិពិន្ទុ') }}</h1>
            <h2>ACADEMIC TRANSCRIPT</h2>
            <div class="t-docno">No. {{ $docNo }}</div>
        </div>

        {{-- Student information --}}
        <table class="t-info">
            <tr>
                <th>{{ __('អត្តលេខ / Student ID') }}</th><td class="strong">{{ $s->student_code }}</td>
                <th>{{ __('ភេទ / Gender') }}</th><td>{{ $s->gender ?: '—' }}</td>
            </tr>
            <tr>
                <th>{{ __('ឈ្មោះ / Name') }}</th><td class="strong">{{ $khmer ?: '—' }}<div class="sub">{{ strtoupper($latin) ?: '—' }}</div></td>
                <th>{{ __('ថ្ងៃកំណើត / Date of birth') }}</th><td>{{ $s->date_of_birth ? \Carbon\Carbon::parse($s->date_of_birth)->format('d F Y') : '—' }}</td>
            </tr>
            <tr>
                <th>{{ __('មហាវិទ្យាល័យ / Faculty') }}</th><td>{{ $t['faculty']->faculty_name ?? '—' }}</td>
                <th>{{ __('ដេប៉ាតឺម៉ង់ / Department') }}</th><td>{{ $t['department']->department_name ?? '—' }}</td>
            </tr>
            <tr>
                <th>{{ __('ជំនាញ / Major · Program') }}</th><td>{{ $t['program']?->department_name ?? '—' }}@if ($t['year_level']) · Year {{ $t['year_level'] }}@endif</td>
                <th>{{ __('ឆ្នាំសិក្សាចុងក្រោយ / Latest year') }}</th><td>{{ $t['latest_year'] ?? '—' }}@if ($t['latest_semester']) · {{ $t['latest_semester'] }}@endif</td>
            </tr>
            @if ($t['focus'])
                <tr class="t-focus-row">
                    <th>{{ __('មុខវិជ្ជាជ្រើសរើស / Course') }}</th>
                    <td colspan="3"><strong>{{ $t['focus']->course_code }}</strong> — {{ $t['focus']->course_name }} <span class="sub">(highlighted below)</span></td>
                </tr>
            @endif
        </table>

        {{-- Results: every academic year and semester, oldest first --}}
        @forelse ($t['years'] as $year)
            <section class="t-year">
                <div class="t-year-head">
                    <span class="kh">{{ __('ឆ្នាំសិក្សា') }}</span> Academic Year {{ $year['name'] ?? '— (not recorded)' }}
                </div>
                @foreach ($year['semesters'] as $sem)
                    <div class="t-sem">
                        <table class="t-results">
                            <thead>
                                <tr class="t-sem-title"><th colspan="8">{{ $sem['name'] ?? 'Semester not recorded' }}</th></tr>
                                <tr>
                                    <th class="c-no">No.</th><th class="c-code">Code</th><th>{{ __('Course title / មុខវិជ្ជា') }}</th>
                                    <th class="c-num">Credits</th><th class="c-num">Score</th><th class="c-num">Grade</th><th class="c-num">Points</th><th class="c-res">Result</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($sem['rows'] as $i => $r)
                                    <tr class="{{ $r['focus'] ? 'is-focus' : '' }}">
                                        <td class="c-no">{{ $i + 1 }}</td>
                                        <td class="c-code">{{ $r['code'] ?? '—' }}</td>
                                        <td>{{ $r['name'] }}</td>
                                        <td class="c-num">{{ $r['credits'] === null ? '—' : rtrim(rtrim(number_format($r['credits'], 1), '0'), '.') }}</td>
                                        <td class="c-num">{{ $r['score'] ?? '—' }}</td>
                                        <td class="c-num strong">{{ $r['letter'] ?? ($resultText[$r['state']][0] ?? '—') }}</td>
                                        <td class="c-num">{{ $fmtNum($r['points']) }}</td>
                                        <td class="c-res">
                                            @if ($r['state'] === 'graded')
                                                <span class="t-pass {{ $r['passed'] ? 'ok' : 'bad' }}">{{ $r['passed'] ? __('ជាប់ · Pass') : __('ធ្លាក់ · Fail') }}</span>
                                            @else
                                                {{ $resultText[$r['state']][1] ?? '—' }}
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="8">
                                        <span>Semester GPA: <b>{{ $fmtNum($sem['gpa']) }}</b></span>
                                        <span>CGPA: <b>{{ $fmtNum($sem['cgpa']) }}</b></span>
                                        <span>Credits earned: <b>{{ $sem['credits_earned'] === null ? '—' : rtrim(rtrim(number_format($sem['credits_earned'], 1), '0'), '.') }}</b></span>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @endforeach
            </section>
        @empty
            <div class="t-empty">{{ __('មិនទាន់មានកំណត់ត្រាសិក្សាទេ · No academic records have been recorded for this student.') }}</div>
        @endforelse

        {{-- Summary --}}
        <section class="t-summary">
            <div class="t-sum-grid">
                <div><span>Courses</span><b>{{ $sum['courses'] }}</b></div>
                <div><span>Passed</span><b>{{ $sum['passed'] }}</b></div>
                <div><span>Failed</span><b>{{ $sum['failed'] }}</b></div>
                <div><span>In progress</span><b>{{ $sum['in_progress'] }}</b></div>
                <div><span>Credits earned</span><b>{{ $sum['credits_earned'] === null ? '—' : rtrim(rtrim(number_format($sum['credits_earned'], 1), '0'), '.') }}</b></div>
                <div class="hl"><span>CGPA</span><b>{{ $fmtNum($sum['cgpa']) }}</b></div>
            </div>
            <div class="t-final"><span class="kh">{{ __('លទ្ធផលចុងក្រោយ') }}</span> Final result: <b>{{ $final[0] }} · {{ $final[1] }}</b></div>
            @unless ($sum['gpa_configured'] && $sum['credits_configured'])
                <div class="t-note">GPA, CGPA and credits are shown as “—” because the institute's grade-point scale and course credit hours have not been configured.</div>
            @endunless
        </section>

        <div class="t-key">
            <b>Grading:</b> A ≥ 85 · B ≥ 70 · C ≥ 55 · D ≥ 50 · F &lt; 50 (pass mark {{ \App\Support\GradingPolicy::PASS_MARK }}) ·
            {{ __('Score = homework 40% + quizzes 40% + attendance 20% · IP = in progress (កំពុងសិក្សា) · W = withdrawn (បោះបង់) · NG = not graded (មិនទាន់មានពិន្ទុ)') }}
        </div>

        {{-- Issue date, signatures and seal --}}
        <footer class="t-sign">
            <div class="t-issued">
                <div>{{ __('ធ្វើនៅ ថ្ងៃទី') }} {{ $issued->format('d') }} {{ __('ខែ') }} {{ $issued->format('m') }} {{ __('ឆ្នាំ') }} {{ $issued->format('Y') }}</div>
                <div>Issued on {{ $issued->format('d F Y') }}</div>
            </div>
            <div class="t-sign-row">
                <div class="t-sig"><div class="line"></div>{{ $inst['registrar_title'] }}</div>
                <div class="t-seal"><span>OFFICIAL<br>SEAL<br><small>{{ __('ត្រា') }}</small></span></div>
                <div class="t-sig"><div class="line"></div>{{ $inst['director_title'] }}</div>
            </div>
            <div class="t-valid">This transcript is valid only when signed and bearing the official seal of {{ $inst['name_en'] }}. · Document {{ $docNo }}</div>
        </footer>
    </div>
</article>
