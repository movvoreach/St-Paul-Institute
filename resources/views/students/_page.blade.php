{{--
    Shared page for adding and editing a student.
    Expects: $isEdit, $canCreateLogin, and on edit $student + $linkedUser.
--}}
@php
    $isEdit = $isEdit ?? false;
    $student = $student ?? null;
    $linkedUser = $linkedUser ?? null;
    $code = $student->student_code ?? $studentCode ?? '';
@endphp

<div class="tp-page">
    <section class="content-header px-0">
        <div class="container-fluid px-0">
            <div class="tp-header">
                <div class="tp-min0">
                    <ol class="breadcrumb tp-breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('ផ្ទាំងគ្រប់គ្រង') }}</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('students.index') }}">{{ __('និស្សិត') }}</a></li>
                        <li class="breadcrumb-item active">{{ $isEdit ? __('កែប្រែ') : __('បន្ថែមថ្មី') }}</li>
                    </ol>
                    <h1 class="tp-title">{{ $isEdit ? __('កែប្រែនិស្សិត') : __('បន្ថែមនិស្សិត') }}</h1>
                    <p class="tp-subtitle">
                        {{ $isEdit ? __('កែប្រែព័ត៌មាន ទំនាក់ទំនង និងគណនីរបស់និស្សិត។') : __('បញ្ចូលព័ត៌មាននិស្សិតថ្មី ហើយបង្កើតគណនីចូលរៀនក្នុងពេលតែមួយ។') }}
                    </p>
                </div>
                <a href="{{ route('students.index') }}" class="btn btn-outline-secondary tp-back">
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

    <form action="{{ $isEdit ? route('students.update', $student) : route('students.store') }}" method="POST" id="student-form" data-person-form novalidate>
        @if($isEdit)
            @method('PUT')
        @endif
        @include('students._form')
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
