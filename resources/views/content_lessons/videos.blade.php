@extends('layouts.master')

@section('title', __('វីដេអូមេរៀន | LMS'))

@push('styles')
<link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
@endpush

@section('content')
@php $back = route('courses.modules.index', $lesson->course_id); @endphp
<div class="lms-page">
    @include('partials.lms.head', [
        'icon' => 'fa-video',
        'title' => __('វីដេអូមេរៀន'),
        'subtitle' => $lesson->title,
        'crumbs' => [__('វគ្គសិក្សា') => route('courses.index'), __('ម៉ូឌុល') => $back, __('វីដេអូ') => null],
    ])
    <form method="POST" action="{{ route('lessons.videos.update', $lesson) }}" class="lms-card">
        @csrf
        @method('PUT')
        <div class="lms-card-head"><h3><i class="fas fa-video text-primary" aria-hidden="true"></i> {{ __('បញ្ជីវីដេអូ') }}</h3></div>
        <div class="p-3 p-md-4">
            <p class="text-muted">{{ __('និស្សិតមើលវីដេអូតាមលំដាប់នេះ ហើយត្រូវមើលវីដេអូនីមួយៗឲ្យបាន 90% ដើម្បីបញ្ចប់មេរៀនវីដេអូ។') }}</p>
            @error('videos')<div class="alert alert-danger py-2">{{ $message }}</div>@enderror
            @if ($hasUpload)
                <div class="alert alert-light border"><i class="fas fa-file-video mr-1" aria-hidden="true"></i> {{ __('វីដេអូដែលបានផ្ទុកឡើង បង្ហាញមុនគេ។ វីដេអូខាងក្រោមបង្ហាញបន្ទាប់។') }}</div>
            @endif
            @include('content_lessons._video_rows', ['rows' => old('videos', $rows)])
            <div class="mt-4 d-flex justify-content-end">
                <a href="{{ $back }}" class="btn-lms-soft mr-2">{{ __('បោះបង់') }}</a>
                <button type="submit" class="btn-lms"><i class="fas fa-save" aria-hidden="true"></i> {{ __('រក្សាទុក') }}</button>
            </div>
        </div>
    </form>
</div>
@endsection
