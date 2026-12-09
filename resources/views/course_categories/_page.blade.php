{{--
    Shared page for creating and editing a course category.
    Expects: $isEdit (bool), $existingCategories, and $courseCategory when editing.
--}}
@php
    $isEdit = $isEdit ?? false;
@endphp

<div class="cat-page">
    <section class="content-header px-0">
        <div class="container-fluid px-0">
            <div class="cat-page-header">
                <div class="min-w-0">
                    <ol class="breadcrumb cat-breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">ផ្ទាំងគ្រប់គ្រង</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('course-categories.index') }}">ប្រភេទវគ្គសិក្សា</a></li>
                        <li class="breadcrumb-item active">{{ $isEdit ? 'កែប្រែ' : 'បង្កើតថ្មី' }}</li>
                    </ol>
                    <h1 class="cat-page-title">{{ $isEdit ? 'កែប្រែប្រភេទវគ្គសិក្សា' : 'បង្កើតប្រភេទវគ្គសិក្សា' }}</h1>
                    <p class="cat-page-subtitle">
                        {{ $isEdit ? 'កែប្រែឈ្មោះ ឬការពិពណ៌នានៃប្រភេទនេះ។' : 'ប្រភេទជួយដាក់វគ្គសិក្សាជាក្រុម ដើម្បីងាយស្រួលស្វែងរក។' }}
                    </p>
                </div>
                <a href="{{ route('course-categories.index') }}" class="btn btn-outline-secondary cat-back">
                    <i class="fas fa-arrow-left mr-1" aria-hidden="true"></i>ត្រឡប់ក្រោយ
                </a>
            </div>
        </div>
    </section>

    <div class="row">
        <div class="col-xl-8 col-lg-7">
            <div class="card cat-card">
                <div class="card-header">
                    <span class="cat-card-icon"><i class="fas fa-tags" aria-hidden="true"></i></span>
                    <h3 class="card-title">ព័ត៌មានប្រភេទវគ្គសិក្សា</h3>
                </div>
                <form action="{{ $isEdit ? route('course-categories.update', $courseCategory) : route('course-categories.store') }}"
                      method="POST" id="category-form" novalidate>
                    @if($isEdit)
                        @method('PUT')
                    @endif
                    <div class="card-body">
                        @include('course_categories._form')
                    </div>
                </form>
            </div>
        </div>

        <div class="col-xl-4 col-lg-5">
            {{-- Live preview: how the category will look as a label --}}
            <aside class="cat-side">
                <h3 class="cat-side-title"><i class="far fa-eye" aria-hidden="true"></i> មើលជាមុន (Preview)</h3>
                <div class="cat-preview">
                    <span class="cat-preview-icon"><i class="fas fa-tag" aria-hidden="true"></i></span>
                    <div class="min-w-0">
                        <div class="cat-preview-name" id="preview-name">{{ old('category_name', $courseCategory->category_name ?? '') ?: 'ឈ្មោះប្រភេទ' }}</div>
                        <div class="cat-preview-code">{{ $courseCategory->category_code ?? $categoryCode ?? '' }}</div>
                    </div>
                </div>
                <p class="cat-preview-desc" id="preview-desc">{{ \Illuminate\Support\Str::limit(old('description', $courseCategory->description ?? ''), 140) ?: 'ការពិពណ៌នានឹងបង្ហាញនៅទីនេះ។' }}</p>

                @if($isEdit)
                    <div class="cat-usage">
                        <i class="fas fa-book-open" aria-hidden="true"></i>
                        <span>
                            ប្រើក្នុងវគ្គសិក្សា <b>{{ $courseCategory->courses_count }}</b>
                            @if($courseCategory->courses_count > 0)
                                · ការប្តូរឈ្មោះនឹងបង្ហាញលើវគ្គទាំងនោះដែរ។
                            @endif
                        </span>
                    </div>
                @endif
            </aside>

            {{-- Existing categories: avoid creating the same one twice --}}
            <aside class="cat-side">
                <h3 class="cat-side-title">
                    <i class="fas fa-list-ul" aria-hidden="true"></i>
                    {{ $isEdit ? 'ប្រភេទផ្សេងទៀត' : 'ប្រភេទដែលមានស្រាប់' }}
                    <span class="cat-count">{{ $existingCategories->count() }}</span>
                </h3>
                @if($existingCategories->isEmpty())
                    <p class="cat-muted mb-0">មិនទាន់មានប្រភេទផ្សេងទៀតទេ។</p>
                @else
                    <ul class="cat-existing" id="existing-list">
                        @foreach($existingCategories as $category)
                            <li data-name="{{ \Illuminate\Support\Str::lower(trim($category->category_name)) }}">
                                <span class="cat-existing-name">{{ $category->category_name }}</span>
                                <span class="cat-existing-meta">{{ $category->courses_count }} វគ្គ</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </aside>
        </div>
    </div>
</div>

@push('styles')
<style>
    .cat-page .min-w-0 { min-width: 0; }

    .cat-page .content-header { padding-top: .25rem; padding-bottom: 1.25rem; }

    .cat-page-header {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        justify-content: space-between;
        gap: 1rem;
    }

    .cat-breadcrumb { margin: 0 0 .5rem; padding: 0; background: transparent; font-size: .8125rem; }
    .cat-page-title { margin: 0 0 .25rem; color: #1f2937; font-size: 1.65rem; font-weight: 700; line-height: 1.45; }
    .cat-page-subtitle { margin: 0; color: #64748b; font-size: .9rem; line-height: 1.6; }
    .cat-back { height: 2.5rem; padding: 0 1.1rem; border-radius: .5rem; font-weight: 500; }

    .cat-card,
    .cat-side {
        margin-bottom: 1.5rem;
        background: #fff;
        border: 1px solid #e3e8ef;
        border-radius: .75rem;
        box-shadow: 0 1px 2px rgba(16, 24, 40, .05), 0 1px 3px rgba(16, 24, 40, .06);
    }

    .cat-card .card-header {
        display: flex;
        align-items: center;
        gap: .75rem;
        padding: 1rem 1.25rem;
        background: transparent;
        border-bottom: 1px solid #e3e8ef;
    }

    .cat-card-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 2.25rem;
        height: 2.25rem;
        color: #0568a0;
        background: rgba(5, 104, 160, .1);
        border-radius: .6rem;
    }

    .cat-card .card-title { float: none; margin: 0; color: #1f2937; font-size: 1.05rem; font-weight: 600; }
    .cat-card .card-body { padding: 1.5rem 1.25rem; }

    .cat-side { padding: 1.25rem; }

    .cat-side-title {
        display: flex;
        align-items: center;
        gap: .5rem;
        margin: 0 0 1rem;
        color: #1f2937;
        font-size: 1rem;
        font-weight: 600;
    }

    .cat-side-title i { color: #0568a0; }

    .cat-count {
        margin-left: auto;
        padding: 1px 9px;
        color: #0568a0;
        background: #eef7fc;
        border-radius: 999px;
        font-size: .75rem;
    }

    .cat-muted { color: #8a94a6; font-size: .85rem; }

    /* Preview */
    .cat-preview {
        display: flex;
        align-items: center;
        gap: .75rem;
        padding: .85rem 1rem;
        background: #f8fbfd;
        border: 1px dashed #a9d6ef;
        border-radius: .6rem;
    }

    .cat-preview-icon {
        display: inline-flex;
        flex: 0 0 40px;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        color: #fff;
        background: #0568a0;
        border-radius: 10px;
    }

    .cat-preview-name { overflow: hidden; color: #1f2937; font-weight: 700; text-overflow: ellipsis; white-space: nowrap; }
    .cat-preview-name.is-empty { color: #a3adbd; font-weight: 500; }
    .cat-preview-code { color: #8a94a6; font-size: .78rem; font-weight: 600; letter-spacing: .02em; }
    .cat-preview-desc { margin: .75rem 0 0; color: #64748b; font-size: .84rem; line-height: 1.7; word-break: break-word; }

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

    .cat-existing li + li { border-top: 1px dashed #eef1f6; }
    .cat-existing-name { min-width: 0; overflow: hidden; color: #334155; font-size: .88rem; font-weight: 600; text-overflow: ellipsis; white-space: nowrap; }
    .cat-existing-meta { flex: 0 0 auto; color: #94a3b8; font-size: .76rem; }

    .cat-existing li.is-match { background: #fdecec; }
    .cat-existing li.is-match .cat-existing-name { color: #b3261e; }

    @media (max-width: 575.98px) {
        .cat-page-title { font-size: 1.4rem; }
        .cat-back { width: 100%; }
        .cat-card .card-body { padding: 1.1rem 1rem; }
    }
</style>
@endpush
