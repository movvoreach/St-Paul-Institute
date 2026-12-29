{{--
    Shared page for creating and editing a course category.
    Expects: $isEdit (bool), $existingCategories, and $courseCategory when editing.
--}}
@php
    $isEdit = $isEdit ?? false;
@endphp

@include('courses._form_page_styles')
<div class="course-form-page cat-page">
    <section class="content-header px-0">
        <div class="container-fluid px-0">
            <div class="course-page-header">
                <div class="course-page-heading">
                    <ol class="breadcrumb course-breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('ផ្ទាំងគ្រប់គ្រង') }}</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('course-categories.index') }}">{{ __('ប្រភេទវគ្គសិក្សា') }}</a></li>
                        <li class="breadcrumb-item active">{{ $isEdit ? __('កែប្រែ') : __('បង្កើតថ្មី') }}</li>
                    </ol>
                    <h1 class="course-page-title">{{ $isEdit ? __('កែប្រែប្រភេទវគ្គសិក្សា') : __('បង្កើតប្រភេទវគ្គសិក្សា') }}</h1>
                    <p class="course-page-subtitle">
                        {{ $isEdit ? __('កែប្រែឈ្មោះ ឬការពិពណ៌នានៃប្រភេទនេះ។') : __('ប្រភេទជួយដាក់វគ្គសិក្សាជាក្រុម ដើម្បីងាយស្រួលស្វែងរក។') }}
                    </p>
                </div>
                <div class="course-page-header-actions">
                    <a href="{{ route('course-categories.index') }}" class="btn btn-outline-secondary">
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
                    <span class="course-form-card-icon"><i class="fas fa-tags" aria-hidden="true"></i></span>
                    <h3 class="card-title">{{ __('ព័ត៌មានប្រភេទវគ្គសិក្សា') }}</h3>
                </div>
                <form action="{{ $isEdit ? route('course-categories.update', $courseCategory) : route('course-categories.store') }}"
                      method="POST" class="category-form" id="category-form" novalidate>
                    @if($isEdit)
                        @method('PUT')
                    @endif
                    @include('course_categories._form')
                </form>
            </div>
        </div>

        <div class="col-xl-4 col-lg-5">
            <aside class="course-side-card">
                <h3>{{ app()->getLocale() === 'en' ? 'Steps to '.($isEdit ? 'edit' : 'create').' a course category' : 'ជំហាន'.($isEdit ? 'កែប្រែ' : 'បង្កើត').'ប្រភេទវគ្គសិក្សា' }}</h3>
                <ol class="course-steps">
                    <li class="is-current">
                        <span class="course-step-num">1</span>
                        <span><b>{{ __('ឈ្មោះប្រភេទ') }}</b><span class="desc" id="preview-name">{{ __('បញ្ចូលឈ្មោះប្រភេទវគ្គសិក្សា។') }}</span></span>
                    </li>
                    <li>
                        <span class="course-step-num">2</span>
                        <span><b>{{ __('ការពិពណ៌នា') }}</b><span class="desc" id="preview-desc">{{ __('បន្ថែមការពិពណ៌នាខ្លីៗ បើចាំបាច់។') }}</span></span>
                    </li>
                    <li>
                        <span class="course-step-num">3</span>
                        <span><b>{{ __('រក្សាទុក') }}</b><span class="desc">{{ __('ពិនិត្យព័ត៌មាន រួចចុចប៊ូតុងរក្សាទុក។') }}</span></span>
                    </li>
                </ol>
                @if($isEdit)
                    <div class="cat-usage">
                        <i class="fas fa-book-open" aria-hidden="true"></i>
                        <span>
                            {{ __('ប្រើក្នុងវគ្គសិក្សា') }} <b>{{ $courseCategory->courses_count }}</b>
                            @if($courseCategory->courses_count > 0)
                                · {{ __('ការប្តូរឈ្មោះនឹងបង្ហាញលើវគ្គទាំងនោះដែរ។') }}
                            @endif
                        </span>
                    </div>
                @endif
            </aside>

            <div class="course-tip">
                <i class="fas fa-lightbulb mt-1" aria-hidden="true"></i>
                <span>{{ __('វាលដែលមានសញ្ញា') }} <b class="text-danger">*</b> {{ __('ត្រូវតែបំពេញ។ កូដប្រភេទត្រូវបានបង្កើតដោយស្វ័យប្រវត្តិ។') }}</span>
            </div>
            <details class="course-side-card mt-3">
                <summary class="cat-side-title">
                    <i class="fas fa-list-ul" aria-hidden="true"></i>
                    {{ $isEdit ? __('ប្រភេទផ្សេងទៀត') : __('ប្រភេទដែលមានស្រាប់') }}
                    <span class="cat-count">{{ $existingCategories->count() }}</span>
                </summary>
                @if($existingCategories->isEmpty())
                    <p class="cat-muted mb-0">{{ __('មិនទាន់មានប្រភេទផ្សេងទៀតទេ។') }}</p>
                @else
                    <ul class="cat-existing" id="existing-list">
                        @foreach($existingCategories as $category)
                            <li data-name="{{ \Illuminate\Support\Str::lower(trim($category->category_name)) }}">
                                <span class="cat-existing-name">{{ $category->category_name }}</span>
                                <span class="cat-existing-meta">{{ $category->courses_count }} {{ __('វគ្គ') }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </details>
        </div>
    </div>
</div>

@push('styles')
<style>
    .cat-page .course-steps .desc { overflow-wrap: anywhere; }
    .cat-page .cat-side-title { cursor: pointer; font-weight: 600; }
    .cat-page details[open] summary { margin-bottom: 1rem; }
    .cat-page .course-page-header-actions a { display: inline-flex; align-items: center; justify-content: center; }
    .cat-count {
        margin-left: auto;
        padding: 1px 9px;
        color: #0568a0;
        background: #eef7fc;
        border-radius: 999px;
        font-size: .75rem;
    }

    .cat-muted { color: #58677a; font-size: .85rem; }

    /* Preview */
    .cat-usage {
        display: flex;
        gap: .6rem;
        margin-top: 1rem;
        padding: .75rem .9rem;
        color: #92400e;
        background: #fffbeb;
        border: 1px solid #fde68a;
        border-radius: .6rem;
        font-size: .84rem;
        line-height: 1.7;
    }

    .cat-usage i { margin-top: .3rem; }

    /* Existing list */
    .cat-existing {
        max-height: 280px;
        margin: 0;
        padding: 0;
        overflow-y: auto;
        list-style: none;
    }

    .cat-existing li {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .75rem;
        padding: .55rem .65rem;
        border-radius: .45rem;
        transition: background .15s ease;
    }

    .cat-existing li + li { border-top: 1px solid #e9ecef; }
    .cat-existing-name { min-width: 0; overflow: hidden; color: #334155; font-size: .88rem; font-weight: 600; text-overflow: ellipsis; white-space: nowrap; }
    .cat-existing-meta { flex: 0 0 auto; color: #58677a; font-size: .76rem; }

    .cat-existing li.is-match { background: #fdecec; }
    .cat-existing li.is-match .cat-existing-name { color: #b3261e; }

</style>
@endpush
