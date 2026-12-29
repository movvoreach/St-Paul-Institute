@extends('layouts.master')

@section('title', __('របាយការណ៍ | LMS'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
    <style>
        .rpt-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 16px; }
        .rpt-tile { display: flex; flex-direction: column; gap: 10px; padding: 20px; border-radius: 16px; background: #fff; border: 1px solid #e5e7eb; color: inherit; text-decoration: none; transition: transform .2s, box-shadow .2s, border-color .2s; }
        .rpt-tile:hover { transform: translateY(-3px); border-color: #0568a0; box-shadow: 0 16px 30px -18px rgba(5,104,160,.55); text-decoration: none; color: inherit; }
        .rpt-tile .ico { width: 48px; height: 48px; border-radius: 14px; display: flex; align-items: center; justify-content: center; background: #eef7fc; color: #0568a0; font-size: 20px; }
        .rpt-tile h3 { margin: 0; font-size: 17px; font-weight: 700; color: #0f172a; }
        .rpt-tile p { margin: 0; color: #64748b; font-size: 13.5px; line-height: 1.6; }
        .rpt-tile .go { margin-top: auto; font-weight: 600; color: #0568a0; font-size: 13.5px; }
        .rpt-formats { display: flex; gap: 6px; flex-wrap: wrap; }
        .rpt-formats span { padding: 2px 9px; border-radius: 99px; background: #f1f5f9; color: #475569; font-size: 12px; font-weight: 600; }
    </style>
@endpush

@section('content')
<div class="lms-page">
    @include('partials.lms.head', ['icon' => 'fa-chart-pie', 'title' => __('របាយការណ៍'), 'subtitle' => __('មើល ទាញយកជា Excel ឬបោះពុម្ពជា PDF (Reports & exports)')])

    <div class="rpt-grid">
        @foreach ($types as $key => $t)
            <a href="{{ route('reports.show', $key) }}" class="rpt-tile">
                <span class="ico"><i class="fas {{ $t['icon'] }}"></i></span>
                <h3>{{ __($t['kh']) }} @if (app()->getLocale() !== 'en')<small class="text-muted font-weight-normal">({{ $t['en'] }})</small>@endif</h3>
                <p>{{ __($t['desc']) }}</p>
                <div class="rpt-formats"><span>{{ __('មើលលើអេក្រង់') }}</span>@if ($canExport)<span>Excel</span><span>CSV</span><span>PDF</span>@endif</div>
                <span class="go">{{ __('បើករបាយការណ៍') }} <i class="fas fa-arrow-right ml-1"></i></span>
            </a>
        @endforeach
    </div>

    @unless ($canExport)
        <p class="lms-muted mt-3"><i class="fas fa-info-circle"></i> {{ __('គណនីរបស់អ្នកអាចមើលរបាយការណ៍បាន ប៉ុន្តែមិនអាចទាញយកទេ (reports.export)។') }}</p>
    @endunless
</div>
@endsection
