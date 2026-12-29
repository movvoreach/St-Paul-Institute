@extends('layouts.master')

@section('title', __('បង្កើតមាតិកាសិក្សាថ្មី | LMS'))

@push('styles')
<link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
<link rel="stylesheet" href="{{ asset('backend/plugins/summernote/summernote-bs4.min.css') }}">
<style>
    .lesson-form { padding-bottom: 90px; }
    .lesson-layout { display: grid; grid-template-columns: minmax(0, 1fr) 340px; gap: 1rem; align-items: start; }
    .lesson-layout .section-panel { border: 0 !important; background: none !important; box-shadow: none !important; }
    .lesson-form .studio-card { margin-bottom: 1rem; scroll-margin-top: 80px; }

    /* Collapsible cards */
    .lesson-form .studio-card-header { display: flex; align-items: center; gap: .6rem; cursor: pointer; user-select: none; }
    .lesson-form .studio-card-header:hover { background: #f8fafc; }
    .lesson-form .studio-card-header:focus-visible { outline: 2px solid var(--ui-primary); outline-offset: -2px; }
    .lesson-form .studio-card-header h2 { display: flex; align-items: center; gap: .5rem; margin: 0; font-family: var(--app-font); font-size: 1.05rem; font-weight: 600; line-height: 1.6; }
    .lesson-form .studio-card-header h2 i { width: 1.25rem; color: var(--ui-primary); text-align: center; }
    .lesson-form .card-toggle { order: 2; margin-left: auto; color: #64748b; font-size: .8rem; transition: transform .15s ease; }
    .lesson-form .studio-card.is-collapsed .card-toggle { transform: rotate(-90deg); }
    .lesson-form .studio-card.is-collapsed .studio-card-body { display: none; }
    .lesson-form .studio-card.is-collapsed .studio-card-header { border-bottom-color: transparent; }
    .lesson-form .studio-card.has-error { border-color: #f1a5a5; }
    .lesson-form .studio-card.has-error .studio-card-header h2 { color: #c62839; }

    /* Fields */
    .lesson-form label { font-size: .9rem; font-weight: 600; color: #334155; }
    .lesson-form .form-control:not(textarea):not([type=file]) { height: 40px !important; }
    .lesson-form input[type=file].form-control { height: auto; padding: .45rem .6rem; }
    .lesson-form .select2-container { width: 100% !important; }
    .lesson-form .select2-container .select2-selection--single { display: flex; align-items: center; height: 40px !important; }
    .lesson-form .select2-container .select2-selection--single .select2-selection__rendered { flex: 1; min-width: 0; padding: 0 2rem 0 .75rem; line-height: 1.6 !important; }
    .lesson-form .select2-container .select2-selection--single .select2-selection__arrow { top: 0; height: 100%; }
    .lesson-form .field-error { display: block; margin-top: 4px; font-size: .85rem; font-weight: 600; color: #c62839; }
    .lesson-form .slug-status { font-size: .85rem; color: #64748b; }
    .lesson-form .slug-status.is-duplicate { color: #c62839; font-weight: 600; }
    .lesson-form .note-editor.note-frame { margin-bottom: 0; border-color: var(--ui-line); border-radius: .25rem; }

    /* Content type */
    .type-grid { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: .6rem; }
    .type-tile { display: flex; flex-direction: column; align-items: center; gap: .3rem; padding: .85rem .4rem; border: 1px solid #ced4da; border-radius: .25rem; background: #fff; color: #334155; font-size: .9rem; font-weight: 600; line-height: 1.6; text-align: center; }
    .type-tile i { font-size: 1.3rem; color: #64748b; }
    .type-tile:hover { background: #f8fafc; }
    .type-tile[aria-pressed="true"] { border-color: var(--ui-primary); background: #edf5ff; color: var(--ui-primary); box-shadow: inset 0 0 0 1px var(--ui-primary); }
    .type-tile[aria-pressed="true"] i { color: var(--ui-primary); }
    .type-tile:focus-visible { outline: 2px solid var(--ui-primary); outline-offset: 2px; }
    .type-desc { margin: .6rem 0 0; color: #64748b; font-size: .9rem; }

    /* Switches */
    .toggle-grid { border: 1px solid var(--ui-line); border-radius: .25rem; }
    .toggle-card { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: .65rem .85rem; }
    .toggle-grid .toggle-card + .toggle-card { border-top: 1px solid #eef2f6; }
    .toggle-card-label { font-size: .9rem; color: #334155; }
    .toggle-card .custom-switch { flex-shrink: 0; min-height: 1.5rem; }
    .toggle-card .custom-control-label { margin: 0; }

    /* Uploads */
    .lesson-form .modern-dropzone { display: block; padding: 1.1rem; border: 1px dashed #b6c2d1; border-radius: .25rem; background: #f8fafc; text-align: center; cursor: pointer; }
    .lesson-form .modern-dropzone:hover { border-color: var(--ui-primary); background: #edf5ff; }
    .lesson-form .modern-dropzone strong { font-weight: 600 !important; }
    .dropzone-icon-circle { margin-bottom: .35rem; color: var(--ui-primary); font-size: 1.4rem; }
    .file-name-display { overflow-wrap: anywhere; }

    /* Quiz builder */
    .md-subhead { margin: 0; font-size: 1rem; font-weight: 600; }
    .quiz-question-card { padding: 1rem; margin-bottom: .75rem; }
    .question-card-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: .75rem; }
    .md-add-row { width: 100%; height: 44px; border: 1px dashed #b6c2d1; border-radius: .25rem; background: #fff; color: var(--ui-primary); font-weight: 600; }
    .md-add-row:hover { border-color: var(--ui-primary); background: #edf5ff; }

    /* Side column: one field per row */
    .lesson-side .row > [class*="col-"] { flex: 0 0 100%; max-width: 100%; }
    .lesson-side .row > .form-group:last-of-type { margin-bottom: 0; }
    .lesson-side .row + .toggle-card { padding: .65rem 0 0; }

    /* Save bar */
    .lesson-bar { position: fixed; right: 0; bottom: 0; left: var(--sb-width, 250px); z-index: 1030; display: flex; align-items: center; justify-content: space-between; gap: .75rem; padding: .7rem 1rem; border-top: 1px solid var(--ui-line); background: #fff; }
    .sidebar-collapse .lesson-bar { left: var(--sb-mini, 4.6rem); }
    .lesson-bar-status, .lesson-bar-buttons { display: flex; align-items: center; gap: .6rem; }
    .lesson-bar .btn-lms-soft { height: 42px; }
    .required-note { font-size: .9rem; font-weight: 600; color: #92400e; }
    .required-note.is-ready { color: #156641; }
    .status-pill { padding: .2rem .65rem; border-radius: 1rem; background: #edf1f5; color: #526173; font-size: .85rem; font-weight: 600; white-space: nowrap; }
    .status-pill.is-published { background: #dcfce7; color: #156641; }

    @media (max-width: 1199.98px) { .lesson-layout { grid-template-columns: minmax(0, 1fr); } }
    @media (max-width: 991.98px) { .lesson-bar, .sidebar-collapse .lesson-bar { left: 0; } }
    @media (max-width: 767.98px) {
        .lesson-form { padding-bottom: 130px; }
        .type-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .lesson-bar { flex-direction: column; align-items: stretch; gap: .45rem; padding: .55rem .75rem; }
        .lesson-bar-status { justify-content: space-between; }
        .lesson-bar-buttons > * { flex: 1 1 auto; justify-content: center; padding-inline: .6rem !important; white-space: nowrap; }
    }
</style>
@endpush

@php
    $activityTypes = [
        'video' => ['kh' => __('វីដេអូ'), 'en' => 'Video', 'icon' => 'fa-play-circle',
            'desc' => __('បង្ហោះវីដេអូ ឬភ្ជាប់ពី YouTube / Vimeo។ អាចកំណត់ភាគរយដែលនិស្សិតត្រូវមើល ទើបរាប់ថាបានបញ្ចប់។')],
        'lesson' => ['kh' => __('ទំព័រអត្ថបទ'), 'en' => 'Page', 'icon' => 'fa-file-alt',
            'desc' => __('ទំព័រមេរៀនដែលមានអត្ថបទ រូបភាព តារាង ឬកូដ សរសេរដោយកម្មវិធីនិពន្ធផ្ទាល់។')],
        'file' => ['kh' => __('ឯកសារ'), 'en' => 'File', 'icon' => 'fa-file-pdf',
            'desc' => __('ចែករំលែកឯកសារ PDF, Word, PowerPoint, Excel ឬ ZIP ឲ្យនិស្សិតមើល ឬទាញយក។')],
        'url' => ['kh' => __('តំណភ្ជាប់'), 'en' => 'URL / Live', 'icon' => 'fa-link',
            'desc' => __('ភ្ជាប់ទៅគេហទំព័រខាងក្រៅ ឬវគ្គផ្សាយផ្ទាល់ (Zoom, Google Meet, Teams)។')],
        'quiz' => ['kh' => __('កម្រងសំណួរ'), 'en' => 'Quiz', 'icon' => 'fa-question-circle',
            'desc' => __('សំណួរពហុជ្រើសរើស ត្រូវ/ខុស ឬចម្លើយខ្លី។ កំណត់ពិន្ទុជាប់ ចំនួនដងសាកល្បង និងពេលវេលា។')],
        'assignment' => ['kh' => __('កិច្ចការ'), 'en' => 'Assignment', 'icon' => 'fa-clipboard-check',
            'desc' => __('និស្សិតដាក់ស្នាដៃ (ឯកសារ ឬអត្ថបទ) មុនថ្ងៃផុតកំណត់ ហើយគ្រូដាក់ពិន្ទុ និងផ្តល់មតិយោបល់។')],
    ];
    $initialType = old('content_type', request('type'));
    $initialType = array_key_exists((string) $initialType, $activityTypes) ? $initialType : null;
@endphp

@section('content')
<div class="lms-page lesson-form">

    <div class="lms-head">
        <div class="title">
            <span class="icon" id="heroTypeIcon"><i class="fas fa-play-circle" aria-hidden="true"></i></span>
            <div>
                <h1>{{ __('បង្កើត') }}@if (app()->getLocale() === 'en') @endif<span id="heroTypeName">{{ __('វីដេអូ') }}</span></h1>
                <p>
                    @if ($selectedCourse && $selectedModule)
                        {{ $selectedCourse->course_code }} · {{ $selectedModule->title }}
                    @else
                        {{ __('ជ្រើសរើសវគ្គសិក្សា និងម៉ូឌុល រួចបំពេញព័ត៌មាន') }}
                    @endif
                </p>
            </div>
        </div>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('ផ្ទាំងគ្រប់គ្រង') }}</a></li>
            <li class="breadcrumb-item"><a href="{{ route('courses.index') }}">{{ __('វគ្គសិក្សា') }}</a></li>
            @if ($selectedCourse)
                <li class="breadcrumb-item"><a href="{{ route('courses.modules.index', $selectedCourse) }}">{{ __('ម៉ូឌុល') }}</a></li>
            @endif
            <li class="breadcrumb-item active">{{ __('បង្កើតមេរៀន') }}</li>
        </ol>
    </div>

    <!-- Alert Notifications -->
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle mr-2"></i> {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    @if (isset($errors) && $errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <div class="font-weight-bold mb-1"><i class="fas fa-exclamation-triangle mr-2"></i>{{ __('សូមពិនិត្យព័ត៌មានដែលមិនទាន់ត្រឹមត្រូវ៖') }}</div>
            <ul class="mb-0 pl-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    <form id="contentForm" action="{{ route('lessons.store') }}" method="POST" enctype="multipart/form-data" novalidate>
        @csrf
        <input type="hidden" name="status" id="statusField" value="{{ old('status', 'draft') }}">

        <div class="lesson-layout">

            <main>

                <section class="section-panel active" data-panel="basic">
                    <div class="studio-card">
                        <div class="studio-card-header">
                            <div>
                                <h2><i class="fas fa-info-circle" aria-hidden="true"></i> {{ __('ព័ត៌មានទូទៅ') }}</h2>
                            </div>
                        </div>
                        <div class="studio-card-body">
                            <div class="form-group">
                                <label id="typeLabel">{{ __('ប្រភេទមេរៀន') }} <span class="text-danger">*</span></label>
                                <div class="type-grid" role="group" aria-labelledby="typeLabel">
                                    @foreach ($activityTypes as $key => $type)
                                        <button type="button" class="type-tile" data-type="{{ $key }}" aria-pressed="false">
                                            <i class="fas {{ $type['icon'] }}" aria-hidden="true"></i> {{ $type['kh'] }}
                                        </button>
                                    @endforeach
                                </div>
                                <p class="type-desc" id="typeDesc" aria-live="polite"></p>
                            </div>

                            <!-- Hidden select for form submission sync -->
                            <select name="content_type" id="contentType" class="d-none" required>
                                <option value="video" @selected(($initialType ?? 'video') === 'video')>video</option>
                                <option value="lesson" @selected($initialType === 'lesson')>lesson</option>
                                <option value="file" @selected($initialType === 'file')>file</option>
                                <option value="quiz" @selected($initialType === 'quiz')>quiz</option>
                                <option value="assignment" @selected($initialType === 'assignment')>assignment</option>
                                <option value="url" @selected($initialType === 'url')>url</option>
                            </select>

                            <!-- General Course, Module & Lesson Identity -->
                            <div class="row">
                                <div class="col-lg-6 form-group">
                                    <label>{{ __('វគ្គសិក្សា') }} <span class="text-danger">*</span></label>
                                    <select name="course_id" id="courseSelect" class="form-control select2bs4" required>
                                        <option value="">-- {{ __('ជ្រើសរើសវគ្គសិក្សា') }} --</option>
                                        @foreach($courses as $course)
                                            <option value="{{ $course->course_id }}" @selected(old('course_id', request('course_id')) == $course->course_id)>
                                                {{ $course->course_name }} ({{ $course->course_code }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-lg-6 form-group">
                                    <label>{{ __('ជំពូក ឬ ម៉ូឌុល') }} <span class="text-danger">*</span></label>
                                    <select name="course_module_id" id="moduleSelect" class="form-control select2bs4" required>
                                        <option value="">-- {{ __('ជ្រើសរើសម៉ូឌុល') }} --</option>
                                        @foreach($modules as $module)
                                            <option value="{{ $module->course_module_id }}" data-course="{{ $module->course_id }}" @selected(old('course_module_id', request('course_module_id')) == $module->course_module_id)>
                                                {{ __('ម៉ូឌុល') }} {{ $module->module_number }}: {{ $module->title }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-lg-8 form-group">
                                    <label>{{ __('ចំណងជើងមាតិកា') }} <span class="text-danger">*</span></label>
                                    <input type="text" name="title" id="titleInput" class="form-control" placeholder="{{ __('ឧ. មេរៀនទី ១៖ សេចក្តីផ្តើម') }}" minlength="3" maxlength="180" value="{{ old('title') }}" required>
                                </div>

                                <div class="col-lg-4 form-group">
                                    <label>{{ __('លំដាប់បង្ហាញ') }} <span class="text-danger">*</span></label>
                                    <input type="number" name="position" class="form-control" min="1" value="{{ old('position', 1) }}" required>
                                </div>

                                <div class="col-12 form-group">
                                    <label>{{ __('ស្លាកតំណសម្គាល់') }}</label>
                                    <input type="text" name="slug" id="slugInput" class="form-control" placeholder="lesson-name" value="{{ old('slug') }}">
                                    <span class="slug-status" id="slugStatus">{{ __('ទុកទទេ ប្រព័ន្ធនឹងបង្កើតឱ្យដោយស្វ័យប្រវត្តិ') }}</span>
                                </div>

                                <div class="col-12 form-group mb-0">
                                    <label>{{ __('សេចក្តីសង្ខេបខ្លី') }}</label>
                                    <textarea name="summary" class="form-control" rows="3" placeholder="{{ __('ពិពណ៌នាខ្លីៗអំពីអ្វីដែលនិស្សិតនឹងទទួលបានពីមេរៀននេះ...') }}" maxlength="1000">{{ old('summary') }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>


                <section class="section-panel" data-panel="type_specific">

                    <!-- TYPE 1: VIDEO SETTINGS -->
                    <div class="studio-card type-section" id="section-video">
                        <div class="studio-card-header">
                            <div>
                                <h2><i class="fas fa-video" aria-hidden="true"></i> {{ __('វីដេអូ') }}</h2>
                            </div>
                        </div>
                        <div class="studio-card-body">
                            <div class="row">
                                <div class="col-lg-4 form-group">
                                    <label>{{ __('ប្រភពវីដេអូ') }}</label>
                                    <select name="video_source" id="videoSource" class="form-control">
                                        <option value="youtube" @selected(old('video_source', 'youtube') === 'youtube')>YouTube</option>
                                        <option value="vimeo" @selected(old('video_source', 'youtube') === 'vimeo')>Vimeo</option>
                                        <option value="upload" @selected(old('video_source', 'youtube') === 'upload')>Upload Video File</option>
                                        <option value="external" @selected(old('video_source', 'youtube') === 'external')>External Direct URL</option>
                                    </select>
                                </div>

                                <div class="col-lg-5 form-group video-url-field">
                                    <label>{{ __('តំណភ្ជាប់វីដេអូ') }} <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="fas fa-link"></i></span>
                                        </div>
                                        <input type="url" name="video_url" id="videoUrl" class="form-control" value="{{ old('video_url') }}" placeholder="https://www.youtube.com/watch?v=...">
                                    </div>
                                </div>

                                <div class="col-lg-3 form-group">
                                    <label>{{ __('រយៈពេលវីដេអូ') }}</label>
                                    <div class="input-group">
                                        <input type="number" name="video_duration" class="form-control" min="0" placeholder="15" value="{{ old('video_duration', 15) }}">
                                        <div class="input-group-append"><span class="input-group-text">{{ __('នាទី') }}</span></div>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group video-upload-field d-none">
                                <label>{{ __('ផ្ទុកឡើងឯកសារវីដេអូ') }}</label>
                                <label class="modern-dropzone w-100 mb-0">
                                    <div class="dropzone-icon-circle">
                                        <i class="fas fa-cloud-upload-alt"></i>
                                    </div>
                                    <strong class="d-block text-dark font-weight-bold">{{ __('អូសទម្លាក់វីដេអូ ឬចុចដើម្បីជ្រើសរើស') }}</strong>
                                    <span class="text-muted small">{{ __('គាំទ្រ MP4, MOV, WEBM (ទំហំរហូតដល់ 500 MB)') }}</span>
                                    <input type="file" name="video_upload" class="d-none" accept="video/mp4,video/quicktime,video/x-msvideo,video/webm">
                                    <div class="mt-2 file-name-display text-primary font-weight-bold small"></div>
                                </label>
                            </div>

                            <div class="form-group mt-3">
                                <h3 class="h6 font-weight-bold">{{ __('វីដេអូបន្ថែម') }}</h3>
                                @include('content_lessons._video_rows', ['rows' => old('videos', [])])
                            </div>

                            <div class="form-group mt-3">
                                <label>{{ __('រូបភាពតំណាងវីដេអូ') }}</label>
                                <input type="file" name="video_thumbnail" class="form-control" accept="image/*">
                            </div>

                            <div class="form-group mb-0">
                                <label>{{ __('អត្ថបទចម្លងនៃវីដេអូ') }}</label>
                                <textarea name="video_transcript" class="form-control" rows="4" placeholder="{{ __('បញ្ចូលអត្ថបទសន្ទនា ឬខ្លឹមសារសង្ខេបនៃវីដេអូ...') }}">{{ old('video_transcript') }}</textarea>
                            </div>
                        </div>
                    </div>

                    <!-- TYPE 2: QUIZ BUILDER -->
                    <div class="studio-card type-section d-none" id="section-quiz">
                        <div class="studio-card-header">
                            <div>
                                <h2><i class="fas fa-question-circle" aria-hidden="true"></i> {{ __('កម្រងសំណួរ') }}</h2>
                            </div>
                        </div>
                        <div class="studio-card-body">
                            <div class="row mb-3">
                                <div class="col-lg-6 form-group">
                                    <label>{{ __('ចំណងជើងតេស្ត') }}</label>
                                    <input name="quiz[title]" class="form-control" placeholder="{{ __('ឧ. តេស្តវាយតម្លៃការយល់ដឹងលើ Figma Components') }}">
                                </div>
                                <div class="col-lg-2 form-group">
                                    <label>{{ __('ពិន្ទុជាប់ (%)') }}</label>
                                    <input type="number" name="quiz[passing_score]" class="form-control" min="0" max="100" value="70">
                                </div>
                                <div class="col-lg-2 form-group">
                                    <label>{{ __('ចំនួនលើកប្រឡង') }}</label>
                                    <input type="number" name="quiz[attempts_allowed]" class="form-control" min="1" value="2">
                                </div>
                                <div class="col-lg-2 form-group">
                                    <label>{{ __('ពេលវេលា (នាទី)') }}</label>
                                    <input type="number" name="quiz[time_limit]" class="form-control" min="0" placeholder="30" value="30">
                                </div>
                                <div class="col-12 form-group">
                                    <label>{{ __('ការណែនាំអំពីការធ្វើតេស្ត') }}</label>
                                    <textarea name="quiz[description]" class="form-control" rows="2" placeholder="{{ __('សូមឆ្លើយសំណួរទាំងអស់ឱ្យបានត្រឹមត្រូវដើម្បីទទួលបានពិន្ទុ...') }}"></textarea>
                                </div>
                            </div>

                            <div class="toggle-grid mb-4">
                                <div class="toggle-card">
                                    <div>
                                        <span class="toggle-card-label">{{ __('ច្របល់លំដាប់សំណួរ') }}</span>
                                    </div>
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="quiz_randomize_questions" name="quiz[randomize_questions]" value="1" checked>
                                        <label class="custom-control-label" for="quiz_randomize_questions"></label>
                                    </div>
                                </div>
                                <div class="toggle-card">
                                    <div>
                                        <span class="toggle-card-label">{{ __('បង្ហាញលទ្ធផលភ្លាមៗ') }}</span>
                                    </div>
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="quiz_show_result" name="quiz[show_result]" value="1" checked>
                                        <label class="custom-control-label" for="quiz_show_result"></label>
                                    </div>
                                </div>
                                <div class="toggle-card">
                                    <div>
                                        <span class="toggle-card-label">{{ __('បង្ហាញចម្លើយត្រឹមត្រូវ') }}</span>
                                    </div>
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="quiz_show_correct_answers" name="quiz[show_correct_answers]" value="1">
                                        <label class="custom-control-label" for="quiz_show_correct_answers"></label>
                                    </div>
                                </div>
                                <div class="toggle-card">
                                    <div>
                                        <span class="toggle-card-label">{{ __('ទាមទារពិន្ទុជាប់') }}</span>
                                    </div>
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="quiz_require_passing_score" name="quiz[require_passing_score]" value="1" checked>
                                        <label class="custom-control-label" for="quiz_require_passing_score"></label>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <h4 class="md-subhead">{{ __('បញ្ជីសំណួរ') }}</h4>
                                <span class="badge badge-light border" id="questionCount">{{ __('1 សំណួរ') }}</span>
                            </div>

                            <div id="questionList"></div>
                            <button type="button" class="md-add-row" id="addQuestion"><i class="fas fa-plus"></i> {{ __('បន្ថែមសំណួរ') }}</button>
                        </div>
                    </div>

                    <!-- TYPE 3: ASSIGNMENT BUILDER -->
                    <div class="studio-card type-section d-none" id="section-assignment">
                        <div class="studio-card-header">
                            <div>
                                <h2><i class="fas fa-tasks" aria-hidden="true"></i> {{ __('កិច្ចការ') }}</h2>
                            </div>
                        </div>
                        <div class="studio-card-body">
                            <div class="row">
                                <div class="col-lg-6 form-group">
                                    <label>{{ __('ចំណងជើងកិច្ចការ') }}</label>
                                    <input name="assignment[title]" class="form-control" placeholder="{{ __('ឧ. រចនា Mobile Screen ចំនួន ៣ ដោយប្រើ Figma') }}">
                                </div>
                                <div class="col-lg-3 form-group">
                                    <label>{{ __('ទម្រង់ប្រគល់កិច្ចការ') }}</label>
                                    <select name="assignment[submission_type]" class="form-control">
                                        <option value="file">{{ __('ផ្ទុកឡើងឯកសារ (File Upload)') }}</option>
                                        <option value="text">{{ __('សរសេរអត្ថបទ (Text Entry)') }}</option>
                                        <option value="file_text">{{ __('ឯកសារ + អត្ថបទ (Both)') }}</option>
                                    </select>
                                </div>
                                <div class="col-lg-3 form-group">
                                    <label>{{ __('ពិន្ទុអតិបរមា') }}</label>
                                    <input type="number" name="assignment[maximum_score]" class="form-control" min="0" value="100">
                                </div>
                                <div class="col-lg-4 form-group">
                                    <label>{{ __('កាលបរិច្ឆេទផុតកំណត់') }}</label>
                                    <input type="date" name="assignment[due_date]" class="form-control">
                                </div>
                                <div class="col-12 form-group">
                                    <label>{{ __('សេចក្តីណែនាំអំពីកិច្ចការ') }}</label>
                                    <textarea name="assignment[instructions]" class="form-control" rows="4" placeholder="{{ __('សូមពន្យល់លម្អិតអំពីលក្ខខណ្ឌ និងតម្រូវការដែលនិស្សិតត្រូវបំពេញ...') }}"></textarea>
                                </div>
                            </div>
                            <div class="toggle-grid">
                                <div class="toggle-card">
                                    <div>
                                        <span class="toggle-card-label">{{ __('អនុញ្ញាតឱ្យកែសម្រួលឡើងវិញ') }}</span>
                                    </div>
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="assignment_allow_resubmission" name="assignment[allow_resubmission]" value="1" checked>
                                        <label class="custom-control-label" for="assignment_allow_resubmission"></label>
                                    </div>
                                </div>
                                <div class="toggle-card">
                                    <div>
                                        <span class="toggle-card-label">{{ __('កិច្ចការជាកំហិត') }}</span>
                                    </div>
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="assignment_required" name="assignment[required]" value="1" checked>
                                        <label class="custom-control-label" for="assignment_required"></label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- TYPE 4: DOCUMENT SETTINGS -->
                    <div class="studio-card type-section d-none" id="section-file">
                        <div class="studio-card-header">
                            <div>
                                <h2><i class="fas fa-file-pdf" aria-hidden="true"></i> {{ __('ឯកសារ') }}</h2>
                            </div>
                        </div>
                        <div class="studio-card-body">
                            <div class="row">
                                <div class="col-lg-6 form-group">
                                    <label>{{ __('ជ្រើសរើសឯកសារ') }}</label>
                                    <input type="file" name="document[document_file]" class="form-control" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip">
                                </div>
                                <div class="col-lg-6 form-group">
                                    <label>{{ __('ឈ្មោះបង្ហាញ') }}</label>
                                    <input name="document[file_name]" class="form-control" placeholder="{{ __('ឧ. Figma_CheatSheet_v2.pdf') }}">
                                </div>
                                <div class="col-lg-4 form-group">
                                    <label>{{ __('ប្រភេទឯកសារ') }}</label>
                                    <input name="document[file_type]" class="form-control" placeholder="PDF, DOCX, PPTX">
                                </div>
                                <div class="col-lg-4 form-group">
                                    <label>{{ __('ទំហំឯកសារ') }}</label>
                                    <input name="document[file_size]" class="form-control" placeholder="{{ __('Auto ឬបញ្ចូលផ្ទាល់') }}">
                                </div>
                                <div class="col-lg-4 form-group">
                                    <label>{{ __('អនុញ្ញាតឱ្យទាញយក') }}</label>
                                    <select name="document[allow_download]" class="form-control">
                                        <option value="1">{{ __('អនុញ្ញាត (Allowed)') }}</option>
                                        <option value="0">{{ __('មើលលើប្រព័ន្ធប៉ុណ្ណោះ (View Only)') }}</option>
                                    </select>
                                </div>
                                <div class="col-12 form-group mb-0">
                                    <label>{{ __('ការពិពណ៌នាអំពីឯកសារ') }}</label>
                                    <textarea name="document[description]" class="form-control" rows="3" placeholder="{{ __('ពិពណ៌នាអំពីខ្លឹមសារដែលមាននៅក្នុងឯកសារនេះ...') }}"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- TYPE 5: URL / LIVE SESSION -->
                    <div class="studio-card type-section d-none" id="section-url">
                        <div class="studio-card-header">
                            <div>
                                <h2><i class="fas fa-link" aria-hidden="true"></i> {{ __('តំណភ្ជាប់') }}</h2>
                            </div>
                        </div>
                        <div class="studio-card-body">
                            <div class="form-group">
                                <label>{{ __('តំណភ្ជាប់') }} <span class="text-danger">*</span></label>
                                <input type="url" name="external_url" class="form-control" value="{{ old('external_url') }}" maxlength="255" required placeholder="https://meet.google.com/xyz-abcd-efg">
                            </div>
                        </div>
                    </div>
                </section>

                <section class="section-panel" data-panel="content">
                    <div class="studio-card">
                        <div class="studio-card-header">
                            <div>
                                <h2><i class="fas fa-align-left" aria-hidden="true"></i> {{ __('ខ្លឹមសារ') }}</h2>
                            </div>
                        </div>
                        <div class="studio-card-body">
                            <div class="form-group">
                                <label>{{ __('ខ្លឹមសារអត្ថបទមេរៀន') }} <span class="text-danger">*</span></label>
                                <textarea name="body" id="bodyEditor" class="rich-editor" required>{{ old('body') }}</textarea>
                            </div>

                        </div>
                    </div>
                </section>


                <section class="section-panel" data-panel="attachments">
                    <div class="studio-card">
                        <div class="studio-card-header">
                            <div>
                                <h2><i class="fas fa-paperclip" aria-hidden="true"></i> {{ __('ឯកសារភ្ជាប់') }}</h2>
                            </div>
                        </div>
                        <div class="studio-card-body">
                            <label class="modern-dropzone w-100 mb-3">
                                <div class="dropzone-icon-circle">
                                    <i class="fas fa-file-export"></i>
                                </div>
                                <strong class="d-block text-dark font-weight-bold">{{ __('អូសទម្លាក់ឯកសារជាច្រើននៅទីនេះ') }}</strong>
                                <span class="text-muted small">{{ __('គាំទ្រគ្រប់ប្រភេទឯកសារ ZIP, PDF, FIG, CODE (ទំហំរហូតដល់ 100 MB ក្នុងមួយឯកសារ)') }}</span>
                                <input type="file" id="attachmentInput" name="attachments[]" class="d-none" multiple>
                            </label>

                            <div class="border rounded d-none" id="attachmentWrapper">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0" id="attachmentTable">
                                        <thead class="thead-light">
                                            <tr>
                                                <th>{{ __('ឈ្មោះឯកសារ') }}</th>
                                                <th>{{ __('ប្រភេទ') }}</th>
                                                <th>{{ __('ទំហំ') }}</th>
                                                <th class="text-right" style="width: 80px;">{{ __('សកម្មភាព') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody id="attachmentList">
                                            <tr id="emptyAttachmentRow">
                                                <td colspan="4" class="text-center text-muted py-4">
                                                    <i class="fas fa-folder-open mr-1"></i> {{ __('មិនទាន់មានឯកសារភ្ជាប់នៅឡើយទេ។') }}
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>


            </main>

            <aside class="lesson-side">
                <section class="section-panel" data-panel="publishing">
                    <div class="studio-card">
                        <div class="studio-card-header">
                            <div>
                                <h2><i class="fas fa-eye" aria-hidden="true"></i> {{ __('ការបង្ហាញ') }}</h2>
                            </div>
                        </div>
                        <div class="studio-card-body">
                            <div class="row">
                                <div class="col-lg-4 form-group">
                                    <label for="statusSelect">{{ __('ភាពមើលឃើញ') }}</label>
                                    <select id="statusSelect" class="form-control">
                                        <option value="published" @selected(old('status', 'draft') === 'published')>{{ __('បង្ហាញដល់និស្សិត (Show)') }}</option>
                                        <option value="draft" @selected(old('status', 'draft') === 'draft')>{{ __('លាក់ពីនិស្សិត — សេចក្តីព្រាង (Hide)') }}</option>
                                        <option value="archived" @selected(old('status') === 'archived')>{{ __('ប័ណ្ណសារ (Archived)') }}</option>
                                    </select>
                                </div>
                                <div class="col-lg-4 form-group publish-when">
                                    <label>{{ __('បង្ហាញចាប់ពីថ្ងៃ') }}</label>
                                    <input type="date" name="publish_date" class="form-control" value="{{ date('Y-m-d') }}">
                                </div>
                                <div class="col-lg-4 form-group publish-when">
                                    <label>{{ __('ម៉ោង') }}</label>
                                    <input type="time" name="publish_time" class="form-control" value="{{ date('H:i') }}">
                                </div>
                                <input type="hidden" name="published_by" value="{{ Auth::user()->name ?? 'Admin' }}">
                            </div>
                        </div>
                    </div>
                </section>
                <section class="section-panel" data-panel="thumbnail">
                    <div class="studio-card">
                        <div class="studio-card-header"><h2><i class="fas fa-image" aria-hidden="true"></i> {{ __('រូបភាពតំណាង') }}</h2></div>
                        <div class="studio-card-body">
                            <div class="form-group mb-0">
                                <label class="modern-dropzone w-100 mb-0">
                                    <div class="dropzone-icon-circle">
                                        <i class="fas fa-image"></i>
                                    </div>
                                    <strong class="d-block text-dark font-weight-bold">{{ __('អូសទម្លាក់រូបភាព ឬចុចដើម្បីជ្រើសរើស') }}</strong>
                                    <span class="text-muted small">{{ __('គាំទ្រប្រភេទ PNG, JPG, WEBP (ទំហំអតិបរមា 4 MB)') }}</span>
                                    <input type="file" name="thumbnail" class="d-none" accept="image/*">
                                    <div class="mt-2 file-name-display text-primary font-weight-bold small"></div>
                                </label>
                            </div>
                        </div>
                    </div>
                </section>
                <section class="section-panel" data-panel="learning">
                    <div class="studio-card">
                        <div class="studio-card-header">
                            <div>
                                <h2><i class="fas fa-check-circle" aria-hidden="true"></i> {{ __('លក្ខខណ្ឌបញ្ចប់') }}</h2>
                            </div>
                        </div>
                        <div class="studio-card-body">
                            <div class="toggle-grid mb-4">
                                <div class="toggle-card">
                                    <div>
                                        <span class="toggle-card-label">{{ __('មេរៀនជាកំហិត') }}</span>
                                    </div>
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="is_required" name="is_required" value="1" checked>
                                        <label class="custom-control-label" for="is_required"></label>
                                    </div>
                                </div>

                                <div class="toggle-card">
                                    <div>
                                        <span class="toggle-card-label">{{ __('តាមដានវឌ្ឍនភាព') }}</span>
                                    </div>
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="track_progress" name="track_progress" value="1" checked>
                                        <label class="custom-control-label" for="track_progress"></label>
                                    </div>
                                </div>

                                <div class="toggle-card">
                                    <div>
                                        <span class="toggle-card-label">{{ __('បញ្ចប់ស្វ័យប្រវត្តិ') }}</span>
                                    </div>
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="auto_complete" name="auto_complete" value="1">
                                        <label class="custom-control-label" for="auto_complete"></label>
                                    </div>
                                </div>

                                <div class="toggle-card">
                                    <div>
                                        <span class="toggle-card-label">{{ __('ដោះសោរមេរៀនបន្ទាប់') }}</span>
                                    </div>
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="unlock_next" name="unlock_next" value="1" checked>
                                        <label class="custom-control-label" for="unlock_next"></label>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-lg-6 form-group">
                                    <label>{{ __('វិធីសាស្ត្រផ្ទៀងផ្ទាត់ការបញ្ចប់') }}</label>
                                    <select name="completion_type" class="form-control">
                                        <option value="manual">{{ __('និស្សិតចុចបញ្ជាក់ដោយដៃ (Manual Click)') }}</option>
                                        <option value="video_watched">{{ __('បានទស្សនាវីដេអូគ្រប់ចំនួន (Video Watched)') }}</option>
                                        <option value="quiz_passed">{{ __('បានប្រឡងតេស្តជាប់ (Quiz Passed)') }}</option>
                                        <option value="assignment_submitted">{{ __('បានប្រគល់កិច្ចការ (Assignment Submitted)') }}</option>
                                        <option value="all_requirements">{{ __('បំពេញគ្រប់លក្ខខណ្ឌទាំងអស់ (All Requirements)') }}</option>
                                    </select>
                                </div>

                                <div class="col-lg-6 form-group video-only-rule">
                                    <label>{{ __('ភាគរយវីដេអូអប្បបរមាដែលត្រូវមើល (%)') }}</label>
                                    <div class="input-group">
                                        <input type="number" name="minimum_watch_percentage" class="form-control" min="0" max="100" value="{{ old('minimum_watch_percentage', 80) }}">
                                        <div class="input-group-append"><span class="input-group-text">%</span></div>
                                    </div>
                                </div>
                            </div>

                            <div class="toggle-grid video-only-rule mt-2">
                                <div class="toggle-card">
                                    <div>
                                        <span class="toggle-card-label">{{ __('ទាមទារមើលចប់ទើបចាត់ទុកថាបានបញ្ចប់') }}</span>
                                    </div>
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="require_watch_before_completion" name="require_watch_before_completion" value="1">
                                        <label class="custom-control-label" for="require_watch_before_completion"></label>
                                    </div>
                                </div>

                                <div class="toggle-card">
                                    <div>
                                        <span class="toggle-card-label">{{ __('ហាមឃាត់ការចុចរំលងវីដេអូ') }}</span>
                                    </div>
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="prevent_skipping" name="prevent_skipping" value="1">
                                        <label class="custom-control-label" for="prevent_skipping"></label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
                <section class="section-panel" data-panel="access">
                    <div class="studio-card">
                        <div class="studio-card-header">
                            <div>
                                <h2><i class="fas fa-lock" aria-hidden="true"></i> {{ __('សិទ្ធិចូលរៀន') }}</h2>
                            </div>
                        </div>
                        <div class="studio-card-body">
                            <div class="row">
                                <div class="col-lg-6 form-group">
                                    <label>{{ __('ក្រុមអ្នកអាចចូលរៀនបាន') }}</label>
                                    <select name="access[type]" class="form-control">
                                        <option value="enrolled">{{ __('និស្សិតដែលបានចុះឈ្មោះក្នុងវគ្គ (Enrolled Only)') }}</option>
                                        <option value="everyone">{{ __('សាធារណៈ (Everyone / Public Preview)') }}</option>
                                        <option value="specific_group">{{ __('ក្រុមជាក់លាក់ (Specific Group)') }}</option>
                                    </select>
                                </div>
                                <div class="col-lg-6 form-group">
                                    <label>{{ __('លក្ខខណ្ឌត្រូវរៀនមុន') }}</label>
                                    <select name="access[prerequisite]" id="prerequisiteSelect" class="form-control">
                                        <option value="none">{{ __('គ្មាន (None - Free Access)') }}</option>
                                        <option value="previous_content">{{ __('ត្រូវបញ្ចប់មេរៀនមុន (Previous Content)') }}</option>
                                        <option value="quiz_passed">{{ __('ត្រូវប្រឡងតេស្តមុនជាប់ (Pass Quiz First)') }}</option>
                                    </select>
                                </div>
                            </div>
                            <div class="toggle-card mt-2">
                                <div>
                                    <span class="toggle-card-label">{{ __('អនុញ្ញាតឱ្យមើលសាកល្បងដោយឥតគិតថ្លៃ') }}</span>
                                </div>
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" class="custom-control-input" id="allowPreview" name="access[allow_preview]" value="1">
                                    <label class="custom-control-label" for="allowPreview"></label>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </aside>
        </div>

        <input type="hidden" name="return_to" id="returnTo" value="course">
        <div class="lesson-bar">
            <div class="lesson-bar-status">
                <span class="required-note" id="requiredNote" aria-live="polite"><i class="fas fa-exclamation-circle" aria-hidden="true"></i> <span id="requiredText"></span></span>
                <span class="status-pill" id="footerStatusText"></span>
            </div>
            <div class="lesson-bar-buttons">
                <a href="{{ $selectedCourse ? route('courses.modules.index', $selectedCourse) : route('courses.index') }}" class="btn-lms-soft">{{ __('បោះបង់') }}</a>
                <button type="submit" class="btn-lms-soft" data-return="another" title="{{ __('រក្សាទុក ហើយបន្ថែមមួយទៀត') }}">{{ __('រក្សាទុក + ថ្មី') }}</button>
                <button type="submit" class="btn-lms" data-return="course"><i class="fas fa-save" aria-hidden="true"></i> {{ __('រក្សាទុក') }}</button>
            </div>
        </div>
    </form>

</div>
@endsection

@push('scripts')
<script src="{{ asset('backend/plugins/summernote/summernote-bs4.min.js') }}"></script>
<script>
$(function () {
    const existingSlugs = new Set(@json($existingSlugs));
    let slugEdited = Boolean($('#slugInput').val());
    let questionIndex = 0;

    // Initialize Summernote with clean modern settings
    $('.rich-editor').summernote({
        height: 260,
        placeholder: @js(__('សរសេរខ្លឹមសារមេរៀននៅទីនេះ...')),
        toolbar: [
            ['style', ['style']],
            ['font', ['bold', 'italic', 'underline', 'clear']],
            ['color', ['color']],
            ['para', ['ul', 'ol', 'paragraph']],
            ['table', ['table']],
            ['insert', ['link', 'picture', 'hr']],
            ['view', ['codeview', 'fullscreen']],
            ['help', ['help']]
        ]
    });

    // Settings card shown for each content type (a text lesson has none).
    const typeSection = { video: '#section-video', file: '#section-file', quiz: '#section-quiz', assignment: '#section-assignment', url: '#section-url' };

    function slugify(value) {
        return value.toString().toLowerCase().trim()
            .replace(/[^a-z0-9\u1780-\u17ff\s-]/g, '')
            .replace(/\s+/g, '-')
            .replace(/-+/g, '-')
            .replace(/^-|-$/g, '');
    }

    // Collapsible cards. Optional ones start closed.
    $('.studio-card').each(function () {
        const card = $(this), header = card.children('.studio-card-header');
        if (!header.length) return;
        header.attr({ role: 'button', tabindex: 0, 'aria-expanded': 'true' })
            .prepend('<span class="card-toggle" aria-hidden="true"><i class="fas fa-chevron-down"></i></span>');
        const panel = card.closest('.section-panel').data('panel');
        if (['learning', 'attachments', 'access'].includes(panel)) card.addClass('is-collapsed');
    });
    function syncAria() { $('.studio-card-header').each(function () { $(this).attr('aria-expanded', String(!$(this).parent().hasClass('is-collapsed'))) }) }
    $(document).on('click keydown', '.studio-card-header', function (e) {
        if (e.type === 'keydown' && !['Enter', ' '].includes(e.key)) return;
        if ($(e.target).closest('a, button, input, select, textarea, label').length) return;
        e.preventDefault();
        $(this).parent().toggleClass('is-collapsed');
        syncAria();
    });
    function isFilled(el) {
        const $el = $(el);
        if ($el.is(':checkbox, :radio')) return $('[name="' + el.name + '"]:checked').length > 0;
        if ($el.hasClass('rich-editor')) return $el.summernote('isEmpty') === false;
        return String($el.val() || '').trim() !== '';
    }
    // Footer: how many required fields are still empty.
    function refreshRequiredNote() {
        const left = $('#contentForm').find('[required]').filter(function () {
            return !$(this).closest('.d-none').length && !$(this).is('[type=hidden]') && !isFilled(this);
        }).length;
        $('#requiredNote').toggleClass('is-ready', left === 0)
            .find('i').attr('class', left === 0 ? 'fas fa-check-circle' : 'fas fa-exclamation-circle');
        $('#requiredText').text(left === 0 ? @js(__('រួចរាល់សម្រាប់រក្សាទុក')) : @js(__('នៅខ្វះ ')) + left + @js(__(' ចំណុចត្រូវបំពេញ')));
    }
    $('#contentForm').on('input change', refreshRequiredNote);
    $('.rich-editor').on('summernote.change', refreshRequiredNote);

    // Server-side errors: open and highlight the sections that contain them.
    function revealErrors() {
        const invalid = $('.is-invalid, .invalid-feedback:visible').closest('.studio-card');
        invalid.removeClass('is-collapsed').addClass('has-error');
        if (invalid.length) setTimeout(() => invalid.get(0).scrollIntoView({ behavior: 'smooth', block: 'start' }), 150);
        syncAria();
    }

    const activityTypes = @json($activityTypes);

    function applyContentType(type) {
        const t = activityTypes[type];
        $('#heroTypeName').text(t.kh);
        $('#heroTypeIcon i').attr('class', 'fas ' + t.icon);
        $('#typeDesc').text(t.desc);
        $('#contentType').val(type);
        $('.type-tile').each(function () { $(this).attr('aria-pressed', String($(this).data('type') === type)) });
        $('.type-section').addClass('d-none');
        if (typeSection[type]) $(typeSection[type]).removeClass('d-none');
        $('.video-only-rule').toggle(type === 'video');
        refreshRequiredNote();
    }

    function updateSlugDisplay() {
        const slug = $('#slugInput').val(), duplicate = Boolean(slug) && existingSlugs.has(slug);
        $('#slugStatus').toggleClass('is-duplicate', duplicate)
            .text(duplicate ? @js(__('ស្លាកនេះមានរួចហើយ សូមប្ដូរ')) : @js(__('ទុកទទេ ប្រព័ន្ធនឹងបង្កើតឱ្យដោយស្វ័យប្រវត្តិ')));
    }

    function refreshVideoSource() {
        const source = $('#videoSource').val();
        $('.video-url-field').toggle(source !== 'upload');
        $('#videoUrl').prop('required', source !== 'upload');
        refreshRequiredNote();
        $('.video-upload-field').toggleClass('d-none', source !== 'upload');
    }

    // Show only the chosen course's modules. Disabled options look the same as
    // enabled ones in select2, so other courses' modules are removed, not disabled.
    const $moduleSelect = $('#moduleSelect');
    const allModuleOptions = $moduleSelect.find('option[data-course]').clone();
    function filterModules() {
        const courseId = String($('#courseSelect').val() || '');
        const current = String($moduleSelect.val() || '');
        $moduleSelect.find('option[data-course]').remove();
        const matching = allModuleOptions.filter(function () {
            return String($(this).data('course')) === courseId;
        }).clone();
        $moduleSelect.append(matching);
        const keep = matching.filter(function () { return this.value === current; }).length;
        // A course with a single module: pick it for the user.
        const value = keep ? current : (matching.length === 1 ? matching.val() : '');
        $moduleSelect.val(value).trigger('change');
    }

    function addQuestion() {
        const index = questionIndex++;
        const cardHtml = `
            <div class="quiz-question-card" draggable="true">
                <div class="question-card-header">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fas fa-grip-vertical text-muted mr-2" style="cursor: grab;"></i>
                        <span class="badge badge-primary">{{ __('សំណួរទី') }} ${index + 1}</span>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-danger delete-question" title="{{ __('លុបសំណួរ') }}">
                        <i class="fas fa-trash-alt"></i>
                    </button>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>{{ __('ខ្លឹមសារសំណួរ') }} <span class="text-danger">*</span></label>
                        <input name="quiz[questions][${index}][question]" class="form-control" placeholder="{{ __('ឧ. តើ Auto Layout ក្នុង Figma ប្រើសម្រាប់គោលបំណងអ្វី?') }}" required>
                    </div>
                    <div class="col-md-4 form-group">
                        <label>{{ __('ប្រភេទសំណួរ') }}</label>
                        <select name="quiz[questions][${index}][type]" class="form-control">
                            <option>Multiple Choice</option>
                            <option>Single Choice</option>
                            <option>True / False</option>
                            <option>Short Answer</option>
                        </select>
                    </div>
                    <div class="col-md-2 form-group">
                        <label>{{ __('ពិន្ទុ') }}</label>
                        <input type="number" name="quiz[questions][${index}][points]" class="form-control" min="1" value="1">
                    </div>
                    <div class="col-12 form-group">
                        <label>{{ __('ជម្រើសចម្លើយ (ខណ្ឌដោយ |)') }}</label>
                        <input name="quiz[questions][${index}][answers]" class="form-control" placeholder="{{ __('ជម្រើស A | ជម្រើស B | ជម្រើស C | ជម្រើស D') }}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>{{ __('ចម្លើយត្រឹមត្រូវ') }}</label>
                        <input name="quiz[questions][${index}][correct_answer]" class="form-control" placeholder="{{ __('បញ្ចូលចម្លើយត្រឹមត្រូវ') }}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>{{ __('ការពន្យល់បន្ថែម') }}</label>
                        <input name="quiz[questions][${index}][explanation]" class="form-control" placeholder="{{ __('ពន្យល់ហេតុផលនៅពេលនិស្សិតឆ្លើយខុស') }}">
                    </div>
                </div>
            </div>`;
        $('#questionList').append(cardHtml);
        $('#questionCount').text($('#questionList .quiz-question-card').length + @js(__(' សំណួរ')));
    }

    // Event Handlers
    $('.type-tile').on('click', function () { applyContentType($(this).data('type')) });

    $('#titleInput').on('input', function () {
        if (!slugEdited) {
            $('#slugInput').val(slugify(this.value));
            updateSlugDisplay();
        }
    });

    $('#slugInput').on('input', function () {
        slugEdited = true;
        updateSlugDisplay();
    });

    $('#videoSource').on('change', refreshVideoSource);
    $('#courseSelect').on('change', filterModules);

    function refreshPublishFields() { $('.publish-when').toggle($('#statusSelect').val() === 'published'); }
    function refreshStatusPill() {
        const val = $('#statusSelect').val();
        $('#footerStatusText')
            .text(val === 'published' ? @js(__('បង្ហាញដល់និស្សិត')) : (val === 'archived' ? @js(__('បណ្ណសារ')) : @js(__('សេចក្តីព្រាង'))))
            .removeClass('is-draft is-published is-archived').addClass('is-' + val);
    }
    refreshPublishFields();
    refreshStatusPill();
    $('#statusSelect').on('change', function () {
        refreshPublishFields();
        refreshStatusPill();
        $('#statusField').val($(this).val());
    });

    $('#addQuestion').on('click', addQuestion);
    $(document).on('click', '.delete-question', function () {
        if (confirm(@js(__('តើអ្នកពិតជាចង់លុបសំណួរនេះមែនទេ?')))) {
            $(this).closest('.quiz-question-card').remove();
            $('#questionCount').text($('#questionList .quiz-question-card').length + @js(__(' សំណួរ')));
        }
    });

    $('#addAttachment').on('click', function () {
        $('#attachmentInput').trigger('click');
    });

    $('#attachmentInput').on('change', function () {
        if (this.files && this.files.length) {
            $('#emptyAttachmentRow').remove();
            $('#attachmentWrapper').removeClass('d-none');
            Array.from(this.files).forEach((file) => {
                const sizeKb = Math.round(file.size / 1024);
                const sizeStr = sizeKb > 1024 ? (sizeKb / 1024).toFixed(1) + ' MB' : sizeKb + ' KB';
                const row = `
                    <tr>
                        <td><strong>${file.name}</strong></td>
                        <td><span class="badge badge-light border">${file.type || '{{ __('ឯកសារ') }}'}</span></td>
                        <td>${sizeStr}</td>
                        <td class="text-right">
                            <button type="button" class="btn btn-sm btn-outline-danger remove-attachment-row"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>`;
                $('#attachmentList').append(row);
            });
        }
    });

    $(document).on('click', '.remove-attachment-row', function () {
        $(this).closest('tr').remove();
        if ($('#attachmentList tr').length === 0) {
            $('#attachmentWrapper').addClass('d-none');
            $('#attachmentList').html(@js(__('<tr id="emptyAttachmentRow"><td colspan="4" class="text-center text-muted py-4"><i class="fas fa-folder-open mr-1"></i> មិនទាន់មានឯកសារភ្ជាប់នៅឡើយទេ។</td></tr>')));
        }
    });

    // Dropzone Visual Feedback
    $('input[type=file]').on('change', function () {
        if (this.files && this.files[0]) {
            const fileName = this.files[0].name;
            $(this).closest('.modern-dropzone').find('.file-name-display').html('<i class="fas fa-check-circle text-success mr-1"></i> ' + fileName);
        }
    });

    // Form buttons: where to go after saving. Visibility comes from the Availability section.
    $('#contentForm button[type=submit]').on('click', function () {
        $('#returnTo').val($(this).data('return') || 'course');
        $('#statusField').val($('#statusSelect').val());
    });

    // Check required fields before sending (the form is novalidate): open the section, focus the field.
    $('#contentForm').on('submit', function (e) {
        $('.field-error.client').remove();
        $('.studio-card').removeClass('has-error');
        $('.is-invalid.client-invalid').removeClass('is-invalid client-invalid');
        const missing = $(this).find('[required]').filter(function () {
            return !$(this).closest('.d-none').length && !$(this).is('[type=hidden]') && !isFilled(this);
        });
        if (missing.length) {
            e.preventDefault();
            missing.each(function () {
                const field = $(this);
                field.addClass('is-invalid client-invalid');
                const label = field.closest('.form-group').find('label').first().text().replace('*', '').trim();
                (field.next('.select2').length ? field.next('.select2') : field).after(@js(__('<span class="field-error client"><i class="fas fa-exclamation-circle"></i> សូមបំពេញ ')) + label + '</span>');
            });
            const cards = missing.closest('.studio-card');
            cards.removeClass('is-collapsed').addClass('has-error');
            syncAria(); refreshRequiredNote();
            cards.get(0).scrollIntoView({ behavior: 'smooth', block: 'start' });
            setTimeout(() => missing.first().trigger('focus'), 350);
            return false;
        }
        $(this).find('button[type=submit]').prop('disabled', true);
        $(document.activeElement).html(@js(__('<i class="fas fa-spinner fa-spin mr-1"></i> កំពុងរក្សាទុក...')));
    });

    // Initial setups
    applyContentType($('#contentType').val() || 'video');
    refreshVideoSource();
    updateSlugDisplay();
    filterModules();
    addQuestion(); // Initial question for convenience
    syncAria(); refreshRequiredNote(); revealErrors();
});
</script>
@endpush
