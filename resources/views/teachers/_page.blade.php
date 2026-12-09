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
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">ផ្ទាំងគ្រប់គ្រង</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('teachers.index') }}">គ្រូបង្រៀន</a></li>
                        <li class="breadcrumb-item active">{{ $isEdit ? 'កែប្រែ' : 'បង្កើតថ្មី' }}</li>
                    </ol>
                    <h1 class="tp-title">{{ $isEdit ? 'កែប្រែគ្រូបង្រៀន' : 'បង្កើតគ្រូបង្រៀន' }}</h1>
                    <p class="tp-subtitle">
                        {{ $isEdit ? 'កែប្រែព័ត៌មាន ទំនាក់ទំនង និងគណនីរបស់គ្រូ។' : 'បញ្ចូលព័ត៌មានគ្រូថ្មី ហើយបង្កើតគណនីចូលប្រព័ន្ធក្នុងពេលតែមួយ។' }}
                    </p>
                </div>
                <a href="{{ route('teachers.index') }}" class="btn btn-outline-secondary tp-back">
                    <i class="fas fa-arrow-left mr-1" aria-hidden="true"></i>ត្រឡប់ក្រោយ
                </a>
            </div>
        </div>
    </section>

    @if($errors->any())
        <div class="alert alert-danger tp-alert" role="alert">
            <i class="fas fa-exclamation-triangle mr-2" aria-hidden="true"></i>
            មានចំណុច {{ $errors->count() }} ត្រូវកែ។ សូមពិនិត្យប្រអប់ដែលមានពណ៌ក្រហមខាងក្រោម។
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
    .tp-subtitle { margin: 0; color: #64748b; font-size: .9rem; line-height: 1.6; }
    .tp-back { height: 2.5rem; padding: 0 1.1rem; border-radius: .5rem; font-weight: 500; }
    .tp-alert { border-radius: .6rem; }

    @media (max-width: 575.98px) {
        .tp-title { font-size: 1.4rem; }
        .tp-back { width: 100%; }
    }
</style>
@endpush
