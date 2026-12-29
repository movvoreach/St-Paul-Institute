@extends('layouts.master')

@section('title', __('ប្រតិទិនសិក្សា | LMS'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
    <link rel="stylesheet" href="{{ asset('backend/plugins/fullcalendar/main.min.css') }}">
    @include('calendar._styles')
@endpush

@section('content')
<div class="lms-page cal">
    @include('partials.lms.head', ['icon' => 'fa-calendar-alt', 'title' => __('ប្រតិទិនសិក្សា'), 'subtitle' => __('ឆមាស ការប្រឡង ថ្ងៃឈប់សម្រាក សេចក្ដីជូនដំណឹង និងថ្ងៃផុតកំណត់កិច្ចការ (Academic calendar)')])

    <div class="cal-toolbar">
        <div class="cal-now">
            @if ($currentSemester)
                <span class="cal-now-dot"></span>
                <span>{{ __('ឆមាសបច្ចុប្បន្ន៖') }} <b>{{ $currentSemester->label }}</b>
                    <small class="lms-muted">({{ $currentSemester->start_date->format('d/m/Y') }} — {{ $currentSemester->end_date->format('d/m/Y') }})</small></span>
            @else
                <span class="cal-now-dot off"></span>
                <span class="lms-muted">{{ __('មិនមានឆមាសសម្រាប់ថ្ងៃនេះទេ') }}</span>
                @perm('academics.manage')<a href="{{ route('semesters.index') }}" class="ml-2">{{ __('កំណត់ឆមាស') }} →</a>@endperm
            @endif
        </div>
        <div class="d-flex flex-wrap" style="gap:8px">
            @perm('academics.view')
                <a href="{{ route('semesters.index') }}" class="btn-lms-soft"><i class="fas fa-columns" aria-hidden="true"></i> {{ __('ឆមាស') }}</a>
            @endperm
            @if ($canManage)
                <a href="{{ route('calendar.events.create') }}" class="btn-lms"><i class="fas fa-plus" aria-hidden="true"></i> {{ __('បន្ថែមព្រឹត្តិការណ៍') }}</a>
            @endif
        </div>
    </div>

    <div class="lms-stats">
        <div class="lms-stat hero"><span class="ico"><i class="fas fa-calendar-day"></i></span><div class="label">{{ __('ព្រឹត្តិការណ៍ខែនេះ') }}</div><div class="value">{{ $stats['events'] }}</div></div>
        <div class="lms-stat bad"><span class="ico"><i class="fas fa-file-signature"></i></span><div class="label">{{ __('ការប្រឡងខាងមុខ') }}</div><div class="value">{{ $stats['exams'] }}</div></div>
        <div class="lms-stat ok"><span class="ico"><i class="fas fa-umbrella-beach"></i></span><div class="label">{{ __('ថ្ងៃឈប់សម្រាកខាងមុខ') }}</div><div class="value">{{ $stats['holidays'] }}</div></div>
        <div class="lms-stat warn"><span class="ico"><i class="fas fa-hourglass-end"></i></span><div class="label">{{ __('ថ្ងៃផុតកំណត់ (៤៥ ថ្ងៃ)') }}</div><div class="value">{{ $stats['deadlines'] }}</div></div>
    </div>

    <form method="GET" action="{{ route('calendar.index') }}" class="lms-card lms-filter" id="calFilters" role="search">
        <div class="field">
            <label for="academic_year_id">{{ __('ឆ្នាំសិក្សា') }}</label>
            <select name="academic_year_id" id="academic_year_id" class="form-control">
                <option value="">{{ __('ទាំងអស់') }}</option>
                @foreach ($years as $y)
                    <option value="{{ $y->academic_year_id }}" @selected(($filters['academic_year_id'] ?? null) == $y->academic_year_id)>{{ $y->year_name }}{{ $y->is_active ? ' ★' : '' }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="semester_id">{{ __('ឆមាស') }}</label>
            <select name="semester_id" id="semester_id" class="form-control">
                <option value="">{{ __('ទាំងអស់') }}</option>
                @foreach ($years as $y)
                    @foreach ($y->semesters as $s)
                        <option value="{{ $s->semester_id }}" data-year="{{ $y->academic_year_id }}" @selected(($filters['semester_id'] ?? null) == $s->semester_id)>{{ $y->year_name }} · {{ $s->semester_name }}</option>
                    @endforeach
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="type">{{ __('ប្រភេទ') }}</label>
            <select name="type" id="type" class="form-control">
                <option value="">{{ __('ទាំងអស់') }}</option>
                @foreach ($types as $key => $t)
                    <option value="{{ $key }}" @selected(($filters['type'] ?? '') === $key)>{{ __($t['label']) }}</option>
                @endforeach
            </select>
        </div>
        @include('partials.lms.course-select')
        @if (array_filter($filters))
            <a href="{{ route('calendar.index') }}" class="btn-lms-soft" style="height:42px">{{ __('សម្អាត') }}</a>
        @endif
    </form>

    <div class="cal-layout">
        <div class="lms-card cal-main">
            <div class="lms-card-body">
                <div class="cal-legend" aria-label="Legend">
                    @foreach ($types as $key => $t)
                        <span><i style="background:{{ $t['color'] }}"></i>{{ __($t['label']) }}</span>
                    @endforeach
                    <span><i style="background:#db2777"></i>{{ __('ថ្ងៃផុតកំណត់តេស្ត') }}</span>
                </div>
                <div id="calendar" aria-label="Academic calendar"></div>
            </div>
        </div>

        <aside class="lms-card cal-side">
            <div class="lms-card-head"><h3><i class="fas fa-bell text-warning mr-1" aria-hidden="true"></i> {{ __('ខាងមុខ') }}</h3></div>
            @forelse ($upcoming as $item)
                @php $start = \Illuminate\Support\Carbon::parse($item['start']); @endphp
                <a href="#" class="cal-up" data-item='@json($item)'>
                    <span class="d" style="--c: {{ $item['color'] }}"><b>{{ $start->format('d') }}</b><small>{{ $start->format('M') }}</small></span>
                    <span class="b">
                        <span class="t">{{ $item['title'] }}</span>
                        <span class="m">
                            <i class="fas {{ $item['icon'] }}" style="color: {{ $item['color'] }}" aria-hidden="true"></i> {{ $item['type_label'] }}
                            @if (! $item['all_day']) · {{ $start->format('H:i') }}@endif
                            @if ($item['course']) · <span class="lms-code">{{ $item['course']['code'] }}</span>@endif
                        </span>
                        <span class="m when">{{ $start->diffForHumans() }}</span>
                    </span>
                </a>
            @empty
                <div class="lms-empty"><i class="far fa-calendar-check" aria-hidden="true"></i> {{ __('គ្មានអ្វីក្នុង ៤៥ ថ្ងៃខាងមុខ។') }}</div>
            @endforelse
        </aside>
    </div>
</div>

<div class="modal fade" id="calItemModal" tabindex="-1" role="dialog" aria-labelledby="calItemTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content cal-modal">
            <div class="cal-modal-band" id="calItemBand"></div>
            <div class="modal-header">
                <div>
                    <span class="cal-type" id="calItemType"></span>
                    <h5 class="modal-title mt-1" id="calItemTitle"></h5>
                    <div class="lms-muted small" id="calItemKh"></div>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <dl class="cal-dl" id="calItemBody"></dl>
                <p class="mb-0" id="calItemDesc" style="white-space:pre-line"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-lms-soft" data-dismiss="modal">{{ __('បិទ') }}</button>
                <a href="#" class="btn-lms" id="calItemOpen"><i class="fas fa-external-link-alt" aria-hidden="true"></i> {{ __('មើលលម្អិត') }}</a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('backend/plugins/fullcalendar/main.min.js') }}"></script>
<script>
(function () {
    const form = document.getElementById('calFilters');
    const year = document.getElementById('academic_year_id');
    const semester = document.getElementById('semester_id');

    // Only show the chosen year's semesters.
    function syncSemesters() {
        Array.from(semester.options).forEach(o => {
            if (!o.value) return;
            o.hidden = year.value && o.dataset.year !== year.value;
        });
        if (semester.selectedOptions[0] && semester.selectedOptions[0].hidden) semester.value = '';
    }
    year.addEventListener('change', () => { syncSemesters(); form.submit(); });
    semester.addEventListener('change', () => form.submit());
    document.getElementById('type').addEventListener('change', () => form.submit());
    syncSemesters();

    const params = new URLSearchParams(window.location.search);
    const feedParams = new URLSearchParams();
    ['academic_year_id', 'semester_id', 'type', 'course_id'].forEach(k => { if (params.get(k)) feedParams.set(k, params.get(k)); });

    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const fmt = (iso, allDay) => {
        if (!iso) return '';
        const d = new Date(iso.length === 10 ? iso + 'T00:00:00' : iso);
        const opts = allDay ? { day: '2-digit', month: 'short', year: 'numeric' } : { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' };
        return d.toLocaleString('en-GB', opts);
    };
    const audience = { all: @js(__('គ្រប់គ្នា')), students: @js(__('និស្សិត')), staff: @js(__('បុគ្គលិក')), course: @js(__('និស្សិតក្នុងវគ្គ')) };

    function openItem(item) {
        document.getElementById('calItemBand').style.background = item.color;
        const type = document.getElementById('calItemType');
        type.innerHTML = '<i class="fas ' + esc(item.icon) + '"></i> ' + esc(item.type_label);
        type.style.color = item.color;
        document.getElementById('calItemTitle').textContent = item.title;
        document.getElementById('calItemKh').textContent = item.title_kh || '';
        let end = item.end;
        if (end && item.all_day) { const e = new Date(end + 'T00:00:00'); e.setDate(e.getDate() - 1); end = e.toISOString().slice(0, 10); }
        const rows = [
            ['fa-clock', @js(__('ពេលវេលា')), fmt(item.start, item.all_day) + (end && end !== item.start ? ' — ' + fmt(end, item.all_day) : '')],
            ['fa-map-marker-alt', @js(__('ទីកន្លែង')), item.location],
            ['fa-book', @js(__('វគ្គសិក្សា')), item.course ? item.course.code + ' — ' + item.course.name : null],
            ['fa-columns', @js(__('ឆមាស')), item.semester],
            ['fa-users', @js(__('សម្រាប់')), audience[item.audience] || item.audience],
        ].filter(r => r[2]);
        document.getElementById('calItemBody').innerHTML = rows.map(r => '<dt><i class="fas ' + r[0] + '"></i> ' + r[1] + '</dt><dd>' + esc(r[2]) + '</dd>').join('');
        document.getElementById('calItemDesc').textContent = item.description || '';
        const open = document.getElementById('calItemOpen');
        open.style.display = item.url ? '' : 'none';
        open.href = item.url || '#';
        $('#calItemModal').modal('show');
    }

    document.querySelectorAll('.cal-up').forEach(a => a.addEventListener('click', e => {
        e.preventDefault();
        openItem(JSON.parse(a.dataset.item));
    }));

    const calendar = new FullCalendar.Calendar(document.getElementById('calendar'), {
        initialView: window.innerWidth < 768 ? 'listMonth' : 'dayGridMonth',
        initialDate: params.get('date') || undefined,
        headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,timeGridWeek,listMonth' },
        buttonText: { today: @js(__('ថ្ងៃនេះ')), month: @js(__('ខែ')), week: @js(__('សប្ដាហ៍')), list: @js(__('បញ្ជី')) },
        firstDay: 1,
        height: 'auto',
        dayMaxEvents: 3,
        nowIndicator: true,
        eventTimeFormat: { hour: '2-digit', minute: '2-digit', hour12: false },
        noEventsContent: @js(__('គ្មានព្រឹត្តិការណ៍ក្នុងរយៈពេលនេះ')),
        events: { url: @json(route('calendar.feed')) + (feedParams.toString() ? '?' + feedParams.toString() : ''), failure: () => alert(@js(__('មិនអាចផ្ទុកប្រតិទិនបានទេ។'))) },
        eventClick: info => { info.jsEvent.preventDefault(); openItem(info.event.extendedProps); },
        eventDidMount: info => { info.el.title = info.event.extendedProps.type_label + ' — ' + info.event.title; },
        @if ($canManage)
        // Managers: click an empty day to add an item on that date.
        dateClick: info => { window.location = @json(route('calendar.events.create')) + '?date=' + info.dateStr.slice(0, 10); },
        @endif
    });
    calendar.render();
})();
</script>
@endpush
