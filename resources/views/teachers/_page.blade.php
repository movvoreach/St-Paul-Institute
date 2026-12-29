{{--
    Shared page for creating and editing a teacher.
    Expects: $isEdit, $canCreateLogin, and on edit $teacher + $linkedUser.
--}}
@php
    $isEdit = $isEdit ?? false;
    $teacher = $teacher ?? null;
    $linkedUser = $linkedUser ?? null;
    $code = $teacher->teacher_code ?? $teacherCode ?? '';
@endphp

<div class="tp-page">
    <section class="content-header px-0">
        <div class="container-fluid px-0">
            <div class="tp-header">
                <div class="tp-min0">
                    <ol class="breadcrumb tp-breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('ផ្ទាំងគ្រប់គ្រង') }}</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('teachers.index') }}">{{ __('គ្រូបង្រៀន') }}</a></li>
                        <li class="breadcrumb-item active">{{ $isEdit ? __('កែប្រែ') : __('បង្កើតថ្មី') }}</li>
                    </ol>
                    <h1 class="tp-title">{{ $isEdit ? __('កែប្រែគ្រូបង្រៀន') : __('បង្កើតគ្រូបង្រៀន') }}</h1>
                </div>
                <a href="{{ route('teachers.index') }}" class="btn btn-outline-secondary tp-back">
                    <i class="fas fa-arrow-left mr-1" aria-hidden="true"></i>{{ __('ត្រឡប់ក្រោយ') }}
                </a>
            </div>
        </div>
    </section>

    @if($errors->any())
        <div class="alert alert-danger tp-alert" role="alert">
            <i class="fas fa-exclamation-triangle mr-2" aria-hidden="true"></i>
            {{ __('មានចំណុច') }} {{ $errors->count() }} {{ __('ត្រូវកែ។ សូមពិនិត្យប្រអប់ដែលមានពណ៌ក្រហមខាងក្រោម។') }}
        </div>
    @endif

    <form action="{{ $isEdit ? route('teachers.update', $teacher) : route('teachers.store') }}" method="POST" id="teacher-form" data-person-form novalidate>
        @if($isEdit)
            @method('PUT')
        @endif
        @include('teachers._form')
    </form>
</div>

@push('styles')
<style>
    .tp-min0 { min-width: 0; }
    .tp-page .content-header { padding-top: .25rem; padding-bottom: 1.25rem; }

    .tp-header { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 1rem; }
    .tp-breadcrumb { margin: 0 0 .5rem; padding: 0; background: transparent; font-size: .8125rem; }
    .tp-title { margin: 0 0 .25rem; color: #1f2937; font-size: 1.65rem; font-weight: 700; line-height: 1.45; }
    .tp-back { height: 2.5rem; padding: 0 1.1rem; border-radius: .5rem; font-weight: 500; }
    .tp-page .person-form {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 1rem;
        background: transparent;
        border: none;
        box-shadow: none;
        border-radius: 0;
        overflow: visible;
    }
    .tp-page .tp-column { display: grid; align-content: start; gap: 1rem; min-width: 0; }
    .tp-page .tf-card-head { align-items: center; gap: .65rem; padding: .75rem 1rem; }
    .tp-page .tf-card-head h3 { margin: 0; font: 600 1rem/1.7 var(--app-font); }
    .tp-page .tf-card-head i { color: var(--ui-primary); width: 1.25rem; text-align: center; }
    .tp-page .tf-card-body { padding: 1rem; }
    .tp-page .tf-card-body > .row:last-child { margin-bottom: -1rem; }
    .tp-page .tf-switch-row { padding: .5rem 0; background: transparent; border: 0; }
    .tp-page .tf-switch-row-top { padding-top: 0; }
    .tp-page .tf-actions { grid-column: 1 / -1; padding: 0; background: transparent; border: none; }
    .tp-page summary { cursor: pointer; font-weight: 600; color: var(--ui-primary); }
    .tp-page details[open] summary { margin-bottom: .75rem; }
    .tp-page .addr-field label small { display: none; }
    .tp-page .tf-gender-box { justify-content: center; gap: .35rem; padding: 0 .3rem; }
    .tp-page .tf-gender-check { display: none; }
    .tp-page .tf-login-ok { overflow-wrap: anywhere; }
    @media (min-width: 1200px) {
        .tp-page .person-form { grid-template-columns: minmax(0, 3fr) minmax(340px, 2fr); }
        .tp-page .tp-work .form-group { flex: 0 0 100%; max-width: 100%; }
    }
    @media (max-width: 420px) {
        .tp-page .tf-gender-icon { display: none; }
    }
    .tp-alert { border-radius: .6rem; }

    @media (max-width: 575.98px) {
        .tp-title { font-size: 1.4rem; }
        .tp-back { width: 100%; }
    }
</style>
@endpush
