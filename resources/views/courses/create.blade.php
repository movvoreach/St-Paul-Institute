@extends('layouts.master')

@section('title', __('បង្កើតវគ្គសិក្សា | LMS'))

@section('content')

@include('courses._form_page_styles')

<div class="course-form-page">

<section class="content-header px-0">
    <div class="container-fluid px-0">
        <div class="course-page-header">
            <div class="course-page-heading">
                <ol class="breadcrumb course-breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('ផ្ទាំងគ្រប់គ្រង') }}</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('courses.index') }}">{{ __('វគ្គសិក្សា') }}</a></li>
                    <li class="breadcrumb-item active">{{ __('បង្កើតថ្មី') }}</li>
                </ol>
                <h1 class="course-page-title">{{ __('បង្កើតវគ្គសិក្សា') }}</h1>
                <p class="course-page-subtitle">{{ __('បញ្ចូលព័ត៌មានវគ្គសិក្សាថ្មី។') }}</p>
            </div>
            <div class="course-page-header-actions">
                <a href="{{ route('courses.index') }}" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left mr-1" aria-hidden="true"></i>{{ __('ត្រឡប់ក្រោយ (Back)') }}
                </a>
            </div>
        </div>
    </div>
</section>

<div class="row">
    <div class="col-xl-8 col-lg-7">
        <div class="card course-form-card">
            <div class="card-header">
                <span class="course-form-card-icon"><i class="fas fa-book-open" aria-hidden="true"></i></span>
                <h3 class="card-title">{{ __('ព័ត៌មានវគ្គសិក្សា') }}</h3>
            </div>
            <form action="{{ route('courses.store') }}" method="POST">
                <div class="card-body">
                    @include('courses._form')
                </div>
            </form>
        </div>
    </div>

    <div class="col-xl-4 col-lg-5">
        <aside class="course-side-card">
            <h3>{{ __('ជំហានបង្កើតវគ្គសិក្សា') }}</h3>
            <ol class="course-steps">
                <li class="is-current">
                    <span class="course-step-num">1</span>
                    <span><b>{{ __('ព័ត៌មានវគ្គសិក្សា') }}</b><span class="desc">{{ __('ឈ្មោះ ប្រភេទ ដេប៉ាតឺម៉ង់ និងការពិពណ៌នា។') }}</span></span>
                </li>
                <li>
                    <span class="course-step-num">2</span>
                    <span><b>{{ __('បន្ថែមមេរៀន') }}</b><span class="desc">{{ __('បង្កើតជំពូក និងមេរៀន (វីដេអូ ឯកសារ តេស្ត)។') }}</span></span>
                </li>
                <li>
                    <span class="course-step-num">3</span>
                    <span><b>{{ __('ចាត់តាំងគ្រូបង្រៀន') }}</b><span class="desc">{{ __('ជ្រើសរើសគ្រូដែលទទួលខុសត្រូវវគ្គនេះ។') }}</span></span>
                </li>
                <li>
                    <span class="course-step-num">4</span>
                    <span><b>{{ __('ចុះឈ្មោះសិស្ស') }}</b><span class="desc">{{ __('បន្ថែមសិស្សចូលរៀនក្នុងវគ្គសិក្សា។') }}</span></span>
                </li>
            </ol>
        </aside>

        <div class="course-tip">
            <i class="fas fa-lightbulb mt-1" aria-hidden="true"></i>
            <span>{{ __('វាលដែលមានសញ្ញា') }} <b class="text-danger">*</b> {{ __('ត្រូវតែបំពេញ។ កូដវគ្គសិក្សាត្រូវបានបង្កើតដោយស្វ័យប្រវត្តិ។') }}</span>
        </div>
    </div>
</div>

</div>{{-- /.course-form-page --}}
@endsection