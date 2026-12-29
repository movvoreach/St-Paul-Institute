@extends('layouts.master')
@section('title', __('កន្លែងការងារគ្រូ | LMS'))

@push('styles')
<link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
<style>
    .class-work .lms-filter { margin-bottom: 1rem; }
    .class-work .lms-filter select.form-control { height: 42px; }
    .class-grid { display: grid; grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr); gap: 1rem; }
    .class-grid > * { min-width: 0; }
    .class-work .lms-card-head, .class-work .lms-card-body { padding: 1rem; }
    .class-work .compact-row { display: flex; align-items: center; gap: .65rem; }
    .class-work .compact-row select { min-width: 0; }
    .class-work .compact-row button { flex-shrink: 0; }
    .class-work .private-panel { display: flex; flex-direction: column; }
    .class-work .thread {
        background: #f4f6f9; padding: 1rem; overflow: auto;
        flex: 1 1 16rem; min-height: 14rem; max-height: 26rem;
        border-block: 1px solid var(--ui-line);
    }
    .class-work .bubble {
        width: fit-content; max-width: 85%; padding: .65rem .9rem;
        border-radius: .65rem .65rem .65rem .1rem; background: white;
        box-shadow: var(--ui-shadow); margin-bottom: .8rem;
    }
    .class-work .bubble.mine { margin-left: auto; background: var(--ui-primary); color: white; border-radius: .65rem .65rem .1rem .65rem; }
    .class-work .copy { white-space: pre-wrap; overflow-wrap: anywhere; line-height: 1.75; }
    .class-work .bubble small { display: block; margin-bottom: .2rem; overflow-wrap: anywhere; }
    .class-work .meeting, .class-work .notice { padding: .85rem 1rem; overflow-wrap: anywhere; }
    .class-work .meeting + .meeting, .class-work .notice { border-top: 1px solid var(--ui-line); }
    .class-work .meeting { justify-content: space-between; flex-wrap: wrap; }
    .class-work .notices { max-height: 14rem; overflow: auto; }
    .class-work .quiet { padding: 1.5rem 1rem; margin: 0; text-align: center; color: var(--ui-muted); }
    .class-work details.lms-card { margin-top: 1rem; }
    .class-work summary { padding: 1rem; cursor: pointer; font-weight: 600; }
    .class-work summary i { margin: 0 .55rem; color: var(--ui-primary); }
    .class-work .table :is(th,td) { padding: .75rem 1rem; vertical-align: middle; }
    .class-work .table th { white-space: nowrap; font-size: .86rem; }
    .class-work .pagination { flex-wrap: wrap; margin: 1rem; }
    .class-work .review { display: flex; gap: 1rem; padding: 1rem; border-top: 1px solid var(--ui-line); }
    .class-work .rating { white-space: nowrap; color: #895300; }
    @media (max-width: 1199.98px) { .class-grid { grid-template-columns: minmax(0,1fr); } }
    @media (max-width: 575.98px) {
        .class-work .lms-card-head .btn-lms { width: 100%; }
        .class-work .lms-filter .field { flex-basis: 100%; }
    }
</style>
@endpush

@section('content')
<div class="lms-page class-work">
    @include('partials.lms.head', [
        'icon' => 'fa-chalkboard-teacher', 'title' => __('កន្លែងការងារគ្រូ'),
        'subtitle' => __('សារឯកជន ថ្នាក់ផ្ទាល់ និងសកម្មភាពសិក្សា'),
    ])
@if(!$course)
    <div class="lms-card lms-empty"><i class="fas fa-book-open" aria-hidden="true"></i>{{ __('មិនទាន់មានវគ្គសិក្សាដែលបានចាត់តាំង។') }}</div>
@else
    @php
        $local = fn ($time) => \Carbon\Carbon::parse($time)->tz('Asia/Phnom_Penh')->format('d/m/Y H:i');
        $retryMeeting = $errors->any() && old('_panel') === 'meeting';
    @endphp
    <form class="lms-card lms-filter" action="{{ route('collaboration') }}">
        <div class="field grow">
            <label for="workspace-course">{{ __('វគ្គសិក្សា') }}</label>
            <select id="workspace-course" class="form-control" name="course">
                @foreach($courses as $item)
                    <option value="{{ $item->getKey() }}" @selected($item->is($course))>{{ $item->course_name }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn-lms"><i class="fas fa-arrow-right" aria-hidden="true"></i> {{ __('បើកវគ្គសិក្សា') }}</button>
    </form>

    <div class="class-grid">
        <section class="lms-card private-panel" id="messages">
            <div class="lms-card-head">
                <h3><i class="fas fa-comments text-primary" aria-hidden="true"></i> {{ __('សារឯកជន') }}</h3>
                <small class="text-muted">{{ $contacts->count() }} {{ __('និស្សិត') }}</small>
            </div>
            @if($contacts->isNotEmpty())
                <form class="compact-row lms-card-body" action="{{ route('collaboration') }}#messages">
                    <input type="hidden" name="course" value="{{ $course->getKey() }}">
                    <select class="form-control" id="contact" name="peer" aria-label="{{ __('និស្សិត') }}">
                        @foreach($contacts as $id => $name)
                            <option value="{{ $id }}" @selected($id == $peer)>{{ $name }} · #{{ $id }}</option>
                        @endforeach
                    </select>
                    <button class="btn-lms-soft"><i class="fas fa-sync-alt" aria-hidden="true"></i> {{ __('បើកសារ') }}</button>
                </form>
                <div id="private-thread" class="thread" role="region" tabindex="0" aria-label="{{ __('សារឯកជន') }}">
                    @forelse($messages as $msg)
                        <div class="bubble {{ $msg['mine'] ? 'mine' : '' }}">
                            <small>{{ $msg['mine'] ? __('អ្នក') : $contacts[$peer] }} · {{ $local($msg['time']) }}</small>
                            <div class="copy">{{ $msg['body'] }}</div>
                        </div>
                    @empty
                        <p class="quiet">{{ __('មិនទាន់មានសារ។') }}</p>
                    @endforelse
                </div>
                <form class="lms-card-body" method="post" action="{{ route('collaboration.send', $course) }}">
                    @csrf
                    <input type="hidden" name="_panel" value="reply">
                    <input type="hidden" name="peer" value="{{ $peer }}">
                    <label for="reply" class="text-break">{{ __('ទៅកាន់') }} {{ $contacts[$peer] }} · #{{ $peer }}</label>
                    <textarea name="body" class="form-control" id="reply" required maxlength="2000" rows="2" placeholder="{{ __('សរសេរសារ…') }}">{{ old('_panel') === 'reply' && old('peer') == $peer ? old('body') : '' }}</textarea>
                    <div class="text-right mt-2">
                        <button class="btn-lms" id="send-message"><i class="fas fa-paper-plane" aria-hidden="true"></i> {{ __('ផ្ញើ') }}</button>
                    </div>
                </form>
            @else
                <p class="quiet">{{ __('មិនទាន់មានគណនីនិស្សិតក្នុងវគ្គនេះ។') }}</p>
            @endif
        </section>

        <div>
            <section class="lms-card">
                <div class="lms-card-head">
                    <h3><i class="fas fa-video text-primary" aria-hidden="true"></i> {{ __('ថ្នាក់ផ្ទាល់') }}</h3>
                    <button class="btn-lms" data-toggle="modal" data-target="#schedule-modal">
                        <i class="fas fa-plus" aria-hidden="true"></i> {{ __('កំណត់ម៉ោង') }}
                    </button>
                </div>
                @forelse($meetings as $m)
                    <div class="compact-row meeting">
                        <div>
                            <a href="{{ $m->url }}" target="_blank" rel="noopener noreferrer">
                                {{ $m->title }} <i class="fas fa-external-link-alt ml-1" aria-hidden="true"></i>
                            </a>
                            <small class="d-block text-muted">{{ $local($m->starts_at) }} ICT</small>
                        </div>
                        @if($m->host_id == auth()->id())
                            <form method="post" action="{{ route('collaboration.cancel', [$course, $m->id]) }}" onsubmit="return confirm(@js(__('បោះបង់ថ្នាក់ផ្ទាល់នេះ?')))">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">{{ __('បោះបង់ថ្នាក់') }}</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="quiet">{{ __('មិនទាន់មានថ្នាក់ផ្ទាល់។') }}</p>
                @endforelse
            </section>

            <section class="lms-card">
                <div class="lms-card-head">
                    <h3><i class="fas fa-bullhorn text-primary" aria-hidden="true"></i> {{ __('សេចក្ដីជូនដំណឹង') }}</h3>
                </div>
                <form class="lms-card-body text-right" method="post" action="{{ route('collaboration.announce', $course) }}">
                    @csrf
                    <input type="hidden" name="_panel" value="notice">
                    <textarea class="form-control mb-2" aria-label="{{ __('សេចក្ដីជូនដំណឹង') }}" name="body" rows="3" placeholder="{{ __('សរសេរសេចក្ដីជូនដំណឹងសម្រាប់វគ្គនេះ…') }}" maxlength="2000" required>{{ old('_panel') === 'notice' ? old('body') : '' }}</textarea>
                    <button class="btn-lms"><i class="fas fa-bullhorn" aria-hidden="true"></i> {{ __('ផ្សាយ') }}</button>
                </form>
                <div class="notices">
                    @foreach($announcements as $notice)
                        <article class="notice">
                            <small class="text-muted">{{ $local($notice->created_at) }}</small>
                            <div class="copy">{{ $notice->body }}</div>
                        </article>
                    @endforeach
                </div>
            </section>
        </div>
    </div>

    @foreach(['activity' => [$activity, __('សកម្មភាពមេរៀន'), 'fa-book-reader'], 'daily' => [$daily, __('សកម្មភាពប្រចាំថ្ងៃ'), 'fa-calendar-day']] as $section => [$records, $heading, $icon])
        <details class="lms-card" id="{{ $section }}" @if($section === 'activity' || request()->has('daily')) open @endif>
            <summary><i class="fas {{ $icon }}" aria-hidden="true"></i>{{ $heading }} <span class="badge badge-light">{{ $records->total() }}</span></summary>
            <p class="text-muted small px-3">
                {{ $section === 'activity' ? __('រយៈពេលប៉ាន់ស្មានពេលមេរៀនបង្ហាញលើអេក្រង់។ ម៉ោងភ្នំពេញ។') : __('ការចូលមើលមេរៀនតាមម៉ោងភ្នំពេញ មិនបញ្ជាក់វត្តមានក្នុងថ្នាក់ផ្ទាល់ទេ។') }}
            </p>
            <div class="table-responsive">
                <table class="table table-hover mb-0" aria-label="{{ $heading }}">
                    <thead><tr>
                        @foreach($section === 'activity' ? [__('និស្សិត'),__('មេរៀន'),__('ចូលចុងក្រោយ'),__('រយៈពេល'),__('ស្ថានភាព')] : [__('កាលបរិច្ឆេទ'),__('និស្សិត'),__('ចំនួនដង'),__('មេរៀន'),__('រយៈពេល')] as $column)
                            <th scope="col">{{ $column }}</th>
                        @endforeach
                    </tr></thead>
                    <tbody>
                        @forelse($records as $row)
                            <tr>
                                @if($section === 'activity')
                                    <td>{{ $contacts[$row->user_id] }} · #{{ $row->user_id }}</td>
                                    <td>{{ $row->title }}</td>
                                    <td>{{ $local($row->last_activity_at) }}</td>
                                    <td>{{ intdiv($row->study_seconds,60) }}m {{ $row->study_seconds%60 }}s</td>
                                    <td>{{ $row->status }}</td>
                                @else
                                    <td>{{ $row->study_day }}</td>
                                    <td>{{ $contacts[$row->user_id] }}</td>
                                    <td>{{ $row->visits }}</td>
                                    <td>{{ $row->lessons }}</td>
                                    <td>{{ intdiv($row->seconds,60) }}m {{ $row->seconds%60 }}s</td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="5" class="quiet">{{ __('មិនទាន់មានសកម្មភាព។') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $records->fragment($section)->links('pagination::bootstrap-4') }}
        </details>
    @endforeach

    <details class="lms-card" id="reviews" @if(request()->has('reviews')) open @endif>
        <summary><i class="fas fa-star" aria-hidden="true"></i>{{ __('ការវាយតម្លៃ') }} <span class="badge badge-light">{{ $reviews->total() }}</span></summary>
        @forelse($reviews as $review)
            <div class="review">
                <strong class="rating">{{ $review->rating }}/5 ★</strong>
                <div class="copy">{{ $review->body }}</div>
            </div>
        @empty
            <p class="quiet">{{ __('មិនទាន់មានការវាយតម្លៃ។') }}</p>
        @endforelse
        {{ $reviews->fragment('reviews')->links('pagination::bootstrap-4') }}
    </details>

    @push('modals')
    <div class="modal fade" id="schedule-modal" tabindex="-1" aria-labelledby="schedule-title" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <form class="modal-content" method="post" action="{{ route('collaboration.schedule', $course) }}">
                @csrf
                <input type="hidden" name="_panel" value="meeting">
                <div class="modal-header">
                    <h2 class="modal-title" id="schedule-title">{{ __('កំណត់ម៉ោងថ្នាក់ផ្ទាល់') }}</h2>
                    <button class="close" type="button" data-dismiss="modal" aria-label="{{ __('បិទ') }}">&times;</button>
                </div>
                <div class="modal-body">
                    @if($retryMeeting)
                        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                    @endif
                    <div class="form-group">
                        <label for="meeting-title">{{ __('ប្រធានបទ') }}</label>
                        <input id="meeting-title" name="title" class="form-control" required maxlength="120" value="{{ old('title') }}">
                    </div>
                    <div class="form-group">
                        <label for="meeting-url">{{ __('តំណ Zoom, Google Meet ឬ Teams') }}</label>
                        <input id="meeting-url" class="form-control" name="url" type="url" required maxlength="2000" placeholder="https://meet.google.com/…" value="{{ old('url') }}">
                    </div>
                    <div class="row">
                        <div class="col-md-7 form-group">
                            <label for="meeting-start">{{ __('ម៉ោងចាប់ផ្តើម (ភ្នំពេញ)') }}</label>
                            <input id="meeting-start" class="form-control" name="start" type="datetime-local" required value="{{ old('start') }}">
                        </div>
                        <div class="col-md-5 form-group">
                            <label for="meeting-minutes">{{ __('រយៈពេល (នាទី)') }}</label>
                            <input id="meeting-minutes" class="form-control" name="minutes" type="number" min="5" max="480" value="{{ old('minutes', 60) }}" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-lms-soft" data-dismiss="modal">{{ __('បោះបង់') }}</button>
                    <button class="btn-lms"><i class="fas fa-calendar-plus" aria-hidden="true"></i> {{ __('កំណត់ម៉ោង') }}</button>
                </div>
            </form>
        </div>
    </div>
    @endpush

    @push('scripts')
    <script>
        $(function () {
            const thread = document.getElementById('private-thread');
            if (thread) {
                thread.scrollTop = thread.scrollHeight;
                const contact = document.getElementById('contact');
                const send = document.getElementById('send-message');
                const syncRecipient = () => {
                    send.disabled = contact.value !== send.form.elements.peer.value;
                };
                contact.addEventListener('change', syncRecipient);
                syncRecipient();
            }
            @if($retryMeeting)
                $('#schedule-modal').modal('show');
            @endif
        });
    </script>
    @endpush
@endif
</div>
@endsection
