{{-- Teacher workspace: my courses, grading queue, deadlines. Expects $workspace. --}}
@php $ws = $workspace; @endphp

<div class="d-flex flex-wrap align-items-center justify-content-between mb-2">
    <h2 class="h5 mb-0"><i class="fas fa-chalkboard-teacher text-primary mr-1" aria-hidden="true"></i> {{ __('ថ្ងៃនេះ') }} · {{ now()->format('d/m/Y') }}</h2>
    @if ($ws['queue_total'])<span class="badge badge-danger">{{ $ws['queue_total'] }} {{ __('រង់ចាំដាក់ពិន្ទុ') }}</span>@endif
</div>

@if ($ws['courses']->isEmpty())
    <div class="card"><div class="card-body"><p class="dash-empty"><i class="fas fa-book-open" aria-hidden="true"></i>{{ __('អ្នកមិនទាន់ត្រូវបានចាត់តាំងឲ្យបង្រៀនវគ្គណាមួយនៅឡើយទេ') }}</p></div></div>
@else
    <div class="row">
        @foreach ($ws['courses'] as $c)
            <div class="{{ $ws['courses']->count() > 2 ? 'col-xl-4 ' : '' }}col-md-6 dash-col">
                <div class="card card-outline card-info">
                    <div class="card-body">
                        <small class="text-muted">{{ $c['course']->course_code }}</small>
                        <h3 class="h6 font-weight-bold">{{ $c['course']->course_name }}</h3>
                        <div class="row text-center mt-3">
                            <div class="col-6 border-right"><b class="d-block h5 mb-0">{{ $c['students'] }}</b>{{ __('និស្សិត') }}</div>
                            <div class="col-6"><b class="d-block h5 mb-0 {{ $c['to_grade'] ? 'text-danger' : '' }}">{{ $c['to_grade'] }}</b>{{ __('ត្រូវដាក់ពិន្ទុ') }}</div>
                        </div>
                    </div>
                    <div class="card-footer d-flex flex-wrap" style="gap:.5rem">
                        <a class="btn btn-sm btn-default" title="Online activity" href="{{ route('collaboration', ['course' => $c['course']->getKey()]) }}"><i class="fas fa-laptop-house" aria-hidden="true"></i> {{ __('សកម្មភាពអនឡាញ') }}</a>
                        @perm('grades.view')<a class="btn btn-sm {{ $c['to_grade'] ? 'btn-danger' : 'btn-default' }}" href="{{ route('scores.index', ['course_id' => $c['course']->course_id, 'tab' => $c['to_grade'] ? 'grading' : 'gradebook']) }}"><i class="fas fa-graduation-cap" aria-hidden="true"></i> {{ __('ពិន្ទុ') }}</a>@endperm
                        @perm('reports.view')<a class="btn btn-sm btn-default" href="{{ route('reports.show', ['type' => 'grades', 'course_id' => $c['course']->course_id]) }}"><i class="fas fa-chart-pie" aria-hidden="true"></i> {{ __('របាយការណ៍') }}</a>@endperm
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif

<div class="row">
    <div class="col-lg-6 dash-col">
        <div class="card card-outline card-danger">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-inbox mr-1" aria-hidden="true"></i> {{ __('រង់ចាំដាក់ពិន្ទុ') }}</h3></div>
            <div class="card-body p-0">
                <ul class="products-list product-list-in-card">
                    @forelse ($ws['queue'] as $q)
                        @php $submitted = $q['submission']->submitted_at; @endphp
                        <li class="item d-flex align-items-center" style="gap:.75rem">
                            <div class="flex-fill" style="min-width:0">
                                <b class="d-block text-truncate">{{ $q['student'] }}</b>
                                <small class="d-block text-muted text-truncate">{{ $q['submission']->homework?->course?->course_code }} · {{ $q['submission']->homework?->title }}</small>
                            </div>
                            <span class="badge badge-{{ $submitted && $submitted->lt(now()->subDays(3)) ? 'danger' : 'info' }}">{{ $submitted?->diffForHumans(null, true) ?? '—' }}</span>
                            <a href="{{ $q['url'] }}" class="btn btn-sm btn-default" aria-label="{{ __('ដាក់ពិន្ទុ') }} {{ $q['student'] }}"><i class="fas fa-pen" aria-hidden="true"></i></a>
                        </li>
                    @empty
                        <li class="item"><p class="dash-empty"><i class="fas fa-check-circle text-success" aria-hidden="true"></i>{{ __('គ្មានកិច្ចការរង់ចាំទេ') }}</p></li>
                    @endforelse
                </ul>
            </div>
            @if ($ws['queue_total'] > $ws['queue']->count())<div class="card-footer text-muted">+ {{ $ws['queue_total'] - $ws['queue']->count() }} {{ __('ទៀត') }}</div>@endif
        </div>
    </div>
    <div class="col-lg-6 dash-col">
        <div class="card card-outline card-warning">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-hourglass-half mr-1" aria-hidden="true"></i> {{ __('ផុតកំណត់ក្នុង ៧ ថ្ងៃ') }}</h3>
                @perm('calendar.view')<div class="card-tools"><a href="{{ route('calendar.index') }}" class="btn btn-tool">{{ __('ប្រតិទិន') }}</a></div>@endperm
            </div>
            <div class="card-body p-0">
                <ul class="products-list product-list-in-card">
                    @forelse ($ws['deadlines'] as $d)
                        <li class="item dash-activity">
                            <span class="dash-activity-icon bg-{{ $d['kind'] === 'quiz' ? 'warning' : 'info' }}"><i class="fas {{ $d['kind'] === 'quiz' ? 'fa-question-circle' : 'fa-tasks' }}" aria-hidden="true"></i></span>
                            <div><b class="d-block">{{ $d['title'] }}</b><small class="text-muted">{{ $d['course_code'] }} · {{ $d['due_at']->format('d/m H:i') }} · {{ __('បានដាក់') }} {{ $d['done'] }}</small></div>
                        </li>
                    @empty
                        <li class="item"><p class="dash-empty"><i class="fas fa-calendar-check" aria-hidden="true"></i>{{ __('គ្មានថ្ងៃផុតកំណត់ទេ') }}</p></li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
