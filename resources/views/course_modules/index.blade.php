@extends('layouts.master')

@section('title', __('ម៉ូឌុល និងមេរៀន | LMS'))

@push('styles')
<link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
<style>
    .module-list .module + .module { border-top: 1px solid var(--line); }
    .module-list .module-head { display: flex; flex-wrap: wrap; align-items: center; gap: .75rem; padding: .85rem 1.25rem; background: #f8fafc; }
    .module-list .module-toggle { display: flex; flex: 1 1 16rem; align-items: center; gap: .75rem; min-width: 0; padding: .25rem 0; border: 0; background: none; color: #111827; font-weight: 600; line-height: 1.6; text-align: left; }
    .module-list .module-toggle .fa-chevron-right { flex-shrink: 0; color: #64748b; font-size: .8rem; transition: transform .15s ease; }
    .module-list .module-toggle[aria-expanded="true"] .fa-chevron-right { transform: rotate(90deg); }
    .module-list .module-toggle .title { min-width: 0; overflow-wrap: anywhere; }
    .module-list .lesson { display: flex; align-items: center; gap: .9rem; padding: .85rem 1.25rem; border-top: 1px solid #eef2f6; }
    .module-list .lesson:hover { background: #f8fafc; }
    .module-list .lesson-ico { display: inline-flex; flex-shrink: 0; align-items: center; justify-content: center; width: 38px; height: 38px; border-radius: .5rem; background: #e8f0fe; color: #0b63ce; }
    .module-list .lesson-text { flex: 1; min-width: 0; line-height: 1.6; overflow-wrap: anywhere; }
    .module-list .lesson-text p { margin: 0; color: #64748b; font-size: .85rem; }
    .module-list .lesson-type { flex-shrink: 0; padding: .2rem .65rem; border-radius: 1rem; background: #edf1f5; color: #526173; font-size: .85rem; font-weight: 600; }
    .module-list .module-none { padding: 1rem 1.25rem; border-top: 1px solid #eef2f6; color: #64748b; }
</style>
@endpush

@section('content')
@php
    $types = [
        'lesson' => [__('មេរៀន'), 'fa-book-open'],
        'video' => [__('វីដេអូ'), 'fa-video'],
        'file' => [__('ឯកសារ'), 'fa-file-pdf'],
        'document' => [__('ឯកសារ'), 'fa-file-pdf'],
        'assignment' => [__('កិច្ចការ'), 'fa-tasks'],
        'quiz' => [__('កម្រងសំណួរ'), 'fa-question-circle'],
    ];
@endphp
<div class="lms-page module-list">
    @include('partials.lms.head', [
        'icon' => 'fa-layer-group',
        'title' => __('ម៉ូឌុល និងមេរៀន'),
        'subtitle' => $course->course_code.' · '.$course->course_name,
        'crumbs' => [__('វគ្គសិក្សា') => route('courses.index'), __('ម៉ូឌុល') => null],
    ])
    <div class="lms-stats">
        <div class="lms-stat info">
            <span class="ico"><i class="fas fa-layer-group" aria-hidden="true"></i></span>
            <div class="label">{{ __('ម៉ូឌុលទាំងអស់') }}</div><div class="value">{{ $modules->count() }}</div>
        </div>
        <div class="lms-stat ok">
            <span class="ico"><i class="fas fa-play-circle" aria-hidden="true"></i></span>
            <div class="label">{{ __('មេរៀនទាំងអស់') }}</div><div class="value">{{ $modules->sum(fn ($m) => $m->lessons->count()) }}</div>
        </div>
        <div class="lms-stat warn">
            <span class="ico"><i class="fas fa-exclamation-circle" aria-hidden="true"></i></span>
            <div class="label">{{ __('ម៉ូឌុលគ្មានមេរៀន') }}</div><div class="value">{{ $modules->filter(fn ($m) => $m->lessons->isEmpty())->count() }}</div>
        </div>
    </div>
    <div class="lms-card">
        <div class="lms-card-head">
            <h3><i class="fas fa-layer-group text-primary" aria-hidden="true"></i> {{ __('បញ្ជីម៉ូឌុល') }}</h3>
            @perm('chapters.create')
                <button type="button" class="btn-lms" data-toggle="modal" data-target="#createModuleModal">
                    <i class="fas fa-plus" aria-hidden="true"></i> {{ __('បង្កើតម៉ូឌុល') }}
                </button>
            @endperm
        </div>
        @if ($modules->isEmpty())
            <div class="lms-empty"><i class="fas fa-layer-group" aria-hidden="true"></i> {{ __('មិនទាន់មានម៉ូឌុលនៅឡើយទេ។') }}</div>
        @else
            <div id="modulesAccordion">
                @foreach ($modules as $module)
                    @php $mid = $module->course_module_id; @endphp
                    <div class="module">
                        <div class="module-head">
                            <button type="button" class="module-toggle" id="heading{{ $mid }}" data-toggle="collapse" data-target="#collapse{{ $mid }}" aria-expanded="{{ $loop->first ? 'true' : 'false' }}" aria-controls="collapse{{ $mid }}">
                                <i class="fas fa-chevron-right" aria-hidden="true"></i>
                                <span class="lms-code">{{ $module->module_number }}</span>
                                <span class="title">{{ $module->title }}</span>
                            </button>
                            <span class="lms-muted">{{ $module->lessons->count() }} {{ __('មេរៀន') }}</span>
                            @perm('contents.create')
                                <a href="{{ route('lessons.create', ['course_id' => $course->course_id, 'course_module_id' => $mid]) }}" class="btn-lms-soft" aria-label="{{ __('បន្ថែមមេរៀនក្នុង') }} {{ $module->title }}">
                                    <i class="fas fa-plus" aria-hidden="true"></i> {{ __('បន្ថែមមេរៀន') }}
                                </a>
                            @endperm
                        </div>
                        <div id="collapse{{ $mid }}" class="collapse {{ $loop->first ? 'show' : '' }}" aria-labelledby="heading{{ $mid }}" data-parent="#modulesAccordion">
                            @forelse ($module->lessons as $lesson)
                                @php [$typeLabel, $typeIcon] = $types[$lesson->content_type] ?? [ucfirst((string) $lesson->content_type), 'fa-book-open']; @endphp
                                <div class="lesson">
                                    <span class="lesson-ico"><i class="fas {{ $typeIcon }}" aria-hidden="true"></i></span>
                                    <div class="lesson-text">
                                        <b>{{ $lesson->title }}</b>
                                        @if ($lesson->summary)
                                            <p>{{ Str::limit($lesson->summary, 100) }}</p>
                                        @endif
                                    </div>
                                    <span class="lesson-type">{{ $typeLabel }}</span>
                                    @unless (in_array($lesson->content_type, ['file', 'url'], true))
                                        @perm('contents.update')
                                            <a href="{{ route('lessons.videos.edit', $lesson) }}" class="btn-lms-soft" aria-label="{{ __('កែវីដេអូរបស់') }} {{ $lesson->title }}">
                                                <i class="fas fa-video" aria-hidden="true"></i> {{ __('វីដេអូ') }} ({{ count($lesson->linkedVideos()) + (int) $lesson->hasUploadedVideo() }})
                                            </a>
                                        @endperm
                                    @endunless
                                </div>
                            @empty
                                <div class="module-none">{{ __('មិនទាន់មានមេរៀននៅក្នុងម៉ូឌុលនេះទេ។') }}</div>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>

@perm('chapters.create')
<div class="modal fade" id="createModuleModal" tabindex="-1" role="dialog" aria-labelledby="createModuleTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form action="{{ route('courses.modules.store', $course) }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="createModuleTitle">{{ __('បង្កើតម៉ូឌុល') }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('បិទ') }}"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                @if ($errors->any())<div class="alert alert-danger py-2">{{ $errors->first() }}</div>@endif
                <div class="form-group">
                    <label for="module_number">{{ __('លេខរៀងម៉ូឌុល') }} <span class="text-danger">*</span></label>
                    <input type="number" name="module_number" id="module_number" class="form-control" value="{{ old('module_number', $modules->max('module_number') + 1) }}" required min="1">
                </div>
                <div class="form-group">
                    <label for="module_title">{{ __('ចំណងជើង') }} <span class="text-danger">*</span></label>
                    <input type="text" name="title" id="module_title" class="form-control" value="{{ old('title') }}" required maxlength="255">
                </div>
                <div class="form-group mb-0">
                    <label for="module_description">{{ __('ការពិពណ៌នា') }}</label>
                    <textarea name="description" id="module_description" class="form-control" rows="3">{{ old('description') }}</textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-lms-soft" data-dismiss="modal">{{ __('បោះបង់') }}</button>
                <button type="submit" class="btn-lms"><i class="fas fa-save" aria-hidden="true"></i> {{ __('រក្សាទុក') }}</button>
            </div>
        </form>
    </div>
</div>
@if ($errors->any())
    @push('scripts')
        <script>$(function () { $('#createModuleModal').modal('show'); });</script>
    @endpush
@endif
@endperm
@endsection
