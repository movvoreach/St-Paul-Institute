{{-- Page header + flash messages for the LMS admin pages.
     @include('partials.lms.head', ['icon' => 'fa-tasks', 'title' => '…', 'subtitle' => '…', 'crumbs' => ['label' => url|null]]) --}}
<div class="lms-head">
    <div class="title">
        <span class="icon"><i class="fas {{ $icon }}"></i></span>
        <div>
            <h1>{{ $title }}</h1>
            <p>{{ $subtitle }}</p>
        </div>
    </div>
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('ផ្ទាំងគ្រប់គ្រង') }}</a></li>
        @foreach (($crumbs ?? [$title => null]) as $label => $url)
            @if ($url)
                <li class="breadcrumb-item"><a href="{{ $url }}">{{ $label }}</a></li>
            @else
                <li class="breadcrumb-item active">{{ $label }}</li>
            @endif
        @endforeach
    </ol>
</div>

@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert" style="border-radius:14px">
        <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
        <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
    </div>
@endif
@if ($errors->any())
    <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-radius:14px">
        <i class="fas fa-exclamation-circle mr-1"></i> {{ $errors->first() }}
        <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
    </div>
@endif
