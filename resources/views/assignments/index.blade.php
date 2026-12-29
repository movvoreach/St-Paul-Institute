@extends('layouts.master')

@section('title', __('កិច្ចការ | LMS'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
@endpush

@section('content')
<div class="lms-page">
    @include('partials.lms.head', ['icon' => 'fa-tasks', 'title' => __('កិច្ចការ'), 'subtitle' => __('គ្រប់គ្រងកិច្ចការផ្ទះរបស់វគ្គសិក្សា (Assignments)')])

    <form method="GET" action="{{ route('assignments.index') }}" class="lms-card lms-filter">
        @include('partials.lms.course-select')
        <div class="field">
            <label>{{ __('ស្ថានភាព') }}</label>
            <div class="lms-tabs">
                @foreach (['' => __('ទាំងអស់'), 'open' => __('កំពុងបើក'), 'closed' => __('ផុតកំណត់')] as $key => $label)
                    <a href="{{ route('assignments.index', array_filter(['course_id' => $courseId, 'state' => $key])) }}" class="{{ (string) $state === (string) $key ? 'active' : '' }}">{{ $label }}</a>
                @endforeach
            </div>
        </div>
        @perm('assignments.create')
            <button type="button" class="btn-lms" data-toggle="collapse" data-target="#new-assignment" aria-expanded="{{ $errors->any() ? 'true' : 'false' }}"><i class="fas fa-plus"></i> {{ __('បង្កើតកិច្ចការ') }}</button>
        @endperm
    </form>

    @perm('assignments.create')
    <div class="collapse {{ $errors->any() ? 'show' : '' }}" id="new-assignment">
        <form method="POST" action="{{ route('assignments.store') }}" enctype="multipart/form-data" class="lms-card mt-3">
            @csrf
            <div class="lms-card-head"><h3><i class="fas fa-plus-circle text-primary mr-1"></i> {{ __('កិច្ចការថ្មី') }}</h3></div>
            <div class="lms-card-body">
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="new-course">{{ __('វគ្គសិក្សា') }} <span class="text-danger">*</span></label>
                        <select name="course_id" id="new-course" class="form-control select2bs4" required>
                            @foreach ($courses as $c)
                                <option value="{{ $c->course_id }}" @selected((int) old('course_id', $courseId) === $c->course_id)>{{ $c->course_code }} — {{ $c->course_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-3">
                        <label for="new-due">{{ __('ថ្ងៃផុតកំណត់') }}</label>
                        <input type="datetime-local" name="due_at" id="new-due" class="form-control @error('due_at') is-invalid @enderror" value="{{ old('due_at') }}" min="{{ now()->format('Y-m-d\TH:i') }}">
                    </div>
                    <div class="form-group col-md-3">
                        <label for="new-points">{{ __('ពិន្ទុអតិបរមា') }} <span class="text-danger">*</span></label>
                        <input type="number" name="max_points" id="new-points" class="form-control @error('max_points') is-invalid @enderror" value="{{ old('max_points', 100) }}" min="1" max="1000" required>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="new-title">{{ __('ចំណងជើង (English)') }} <span class="text-danger">*</span></label>
                        <input type="text" name="title" id="new-title" class="form-control @error('title') is-invalid @enderror" value="{{ old('title') }}" maxlength="255" required placeholder="e.g. Build a login form">
                    </div>
                    <div class="form-group col-md-6">
                        <label for="new-title-kh">{{ __('ចំណងជើង (ខ្មែរ)') }}</label>
                        <input type="text" name="title_kh" id="new-title-kh" class="form-control" value="{{ old('title_kh') }}" maxlength="255">
                    </div>
                    <div class="form-group col-12">
                        <label for="new-instructions">{{ __('សេចក្តីណែនាំ') }}</label>
                        <textarea name="instructions" id="new-instructions" rows="3" class="form-control" maxlength="10000" placeholder="{{ __('អ្វីដែលនិស្សិតត្រូវធ្វើ…') }}">{{ old('instructions') }}</textarea>
                    </div>
                    <div class="form-group col-md-6 mb-0">
                        <label for="new-file">{{ __('ឯកសារភ្ជាប់ (ស្រេចចិត្ត, ≤ 50MB)') }}</label>
                        <input type="file" name="attachment" id="new-file" class="form-control-file">
                    </div>
                    <div class="col-md-6 d-flex align-items-end justify-content-end mt-3 mt-md-0">
                        <button type="submit" class="btn-lms"><i class="fas fa-paper-plane"></i> {{ __('ចេញផ្សាយកិច្ចការ') }}</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
    @endperm

    <div class="lms-stats mt-3">
        <div class="lms-stat hero"><span class="ico"><i class="fas fa-tasks"></i></span><div class="label">{{ __('កិច្ចការសរុប') }}</div><div class="value">{{ $stats['total'] }}</div></div>
        <div class="lms-stat ok"><span class="ico"><i class="fas fa-door-open"></i></span><div class="label">{{ __('កំពុងបើក') }}</div><div class="value">{{ $stats['open'] }}</div></div>
        <div class="lms-stat info"><span class="ico"><i class="fas fa-inbox"></i></span><div class="label">{{ __('ការដាក់ស្នើ') }}</div><div class="value">{{ $stats['submissions'] }}</div></div>
        <div class="lms-stat warn"><span class="ico"><i class="fas fa-pen"></i></span><div class="label">{{ __('ត្រូវដាក់ពិន្ទុ') }}</div><div class="value">{{ $stats['to_grade'] }}</div></div>
    </div>

    <div class="lms-card">
        <div class="lms-card-head"><h3><i class="fas fa-list text-primary mr-1"></i> {{ __('បញ្ជីកិច្ចការ') }} <span class="lms-code ml-1">{{ $homeworks->count() }}</span></h3></div>
        @if ($homeworks->isEmpty())
            <div class="lms-empty"><i class="fas fa-clipboard"></i>{{ __('មិនទាន់មានកិច្ចការទេ។') }}</div>
        @else
            <table class="lms-table datatable" style="width:100%">
                <thead><tr><th>{{ __('កិច្ចការ') }}</th><th>{{ __('វគ្គសិក្សា') }}</th><th>{{ __('ថ្ងៃផុតកំណត់') }}</th><th>{{ __('ការដាក់ស្នើ') }}</th><th>{{ __('ពិន្ទុ') }}</th><th>{{ __('សកម្មភាព') }}</th></tr></thead>
                <tbody>
                    @foreach ($homeworks as $h)
                        @php
                            $size = (int) ($enrolled[$h->course_id] ?? 0);
                            $pct = $size ? min(100, (int) round($h->submissions_count / $size * 100)) : 0;
                            $open = ! $h->due_at || $h->due_at->isFuture();
                            $toGrade = $h->submissions_count - $h->graded_count;
                        @endphp
                        <tr>
                            <td data-order="{{ $h->title }}">
                                <div style="font-weight:700;color:#111827">{{ $h->title }}</div>
                                <div class="lms-muted" style="font-size:12px">{{ $h->title_kh ?: '' }} @if ($h->attachment_name)<i class="fas fa-paperclip ml-1"></i> {{ $h->attachment_name }}@endif · {{ $personName($h->author) }}</div>
                            </td>
                            <td><span class="lms-code">{{ $h->course?->course_code }}</span></td>
                            <td data-order="{{ optional($h->due_at)->timestamp ?? 0 }}">
                                @if ($h->due_at)
                                    <div style="font-weight:600">{{ $h->due_at->format('d/m/Y H:i') }}</div>
                                    <span class="pill {{ $open ? 'on-time' : 'late' }}">{{ $open ? __('បើក · ').$h->due_at->diffForHumans(null, true).__(' ទៀត') : __('ផុតកំណត់') }}</span>
                                @else
                                    <span class="lms-muted">{{ __('គ្មានថ្ងៃកំណត់') }}</span>
                                @endif
                            </td>
                            <td data-order="{{ $pct }}">
                                <div class="lms-metric">
                                    <div class="top">{{ $h->submissions_count }}/{{ $size }} <small>{{ $pct }}%</small></div>
                                    <div class="lms-bar {{ $pct < 50 ? 'warn' : '' }}"><span style="width: {{ $pct }}%"></span></div>
                                </div>
                            </td>
                            <td data-order="{{ $h->avg_grade ?? -1 }}">
                                @if ($h->graded_count)
                                    <div style="font-weight:700">{{ round($h->avg_grade) }}/{{ $h->max_points }}</div>
                                    <div class="lms-muted" style="font-size:12px">{{ __('មធ្យម') }} · {{ $h->graded_count }} {{ __('បានដាក់ពិន្ទុ') }}</div>
                                @else
                                    <span class="lms-muted">— / {{ $h->max_points }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex" style="gap:6px;white-space:nowrap">
                                    @perm('grades.view')
                                        <a href="{{ route('scores.index', ['course_id' => $h->course_id, 'tab' => 'grading']) }}" class="btn-lms-soft" title="{{ __('ដាក់ពិន្ទុ') }}">
                                            <i class="fas fa-pen text-success"></i> {{ __('ដាក់ពិន្ទុ') }}
                                            @if ($toGrade > 0)<span class="pill late" style="padding:1px 7px">{{ $toGrade }}</span>@endif
                                        </a>
                                    @endperm
                                    @perm('assignments.delete')
                                        @if (auth()->user()->hasRole(['super-admin', 'admin']) || $h->created_by === auth()->id())
                                            <form method="POST" action="{{ route('assignments.destroy', $h) }}" onsubmit="return confirm(@js(__('លុបកិច្ចការ «:title» និងការដាក់ស្នើទាំងអស់?', ['title' => $h->title])))">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn-lms-soft" title="{{ __('លុប') }}" aria-label="{{ __('លុប') }}"><i class="fas fa-trash text-danger"></i></button>
                                            </form>
                                        @endif
                                    @endperm
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
@endsection
