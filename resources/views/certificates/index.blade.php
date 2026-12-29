@extends('layouts.master')

@section('title', __('វិញ្ញាបនបត្រ | LMS'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
    <style>
        .cert-page .lms-filter { margin-bottom: 1rem; }
        .cert-page .lms-filter .select2-container { width: 100% !important; }
        .cert-page .lms-filter .select2-selection--single { display: flex; align-items: center; height: 40px !important; }
        .cert-page .lms-filter .select2-selection--single .select2-selection__rendered { flex: 1; min-width: 0; padding: 0 2rem 0 .75rem; line-height: 1.6 !important; }
        .cert-page .lms-filter .select2-selection--single .select2-selection__arrow { top: 0; height: 100%; }
        .cert-page .lms-filter .form-control { height: 40px; }
        .cert-page .lms-filter .btn-lms-soft { height: 42px; }
        .cert-page .table-responsive { margin: 0; }
        .cert-page .table :is(th,td) { vertical-align: middle; white-space: nowrap; }
        .cert-page .table thead th { background: #f8fafc; }
        .cert-page .table td.cert-course { min-width: 13rem; white-space: normal; overflow-wrap: anywhere; }
        .cert-page .table form { margin: 0; }
        .cert-page .cert-sub { color: #64748b; font-size: .85rem; }
        .cert-no { font-weight: 600; font-variant-numeric: tabular-nums; }
        .cert-page .cert-status { display: inline-block; padding: .2rem .65rem; border-radius: 1rem; font-size: .85rem; font-weight: 600; }
        .cert-page .cert-status.valid { background: #dcfce7; color: #156641; }
        .cert-page .cert-status.revoked { background: #fff0f1; color: #ac2634; }
        .cert-page .cert-actions { display: inline-flex; gap: .4rem; }
        .cert-page .cert-actions .btn-lms-soft { width: 38px; padding: 0; justify-content: center; }
        .cert-page .cert-footer { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .6rem; padding: .85rem 1.25rem; border-top: 1px solid #eef2f6; }
        .cert-page .cert-footer .pagination { flex-wrap: wrap; margin: 0; }
    </style>
@endpush

@section('content')
<div class="lms-page cert-page">
    @include('partials.lms.head', ['icon' => 'fa-award', 'title' => __('វិញ្ញាបនបត្រ'), 'subtitle' => __('គ្រប់គ្រងវិញ្ញាបនបត្របញ្ចប់វគ្គសិក្សា (Certificates)')])

    <div class="lms-stats">
        <div class="lms-stat hero"><span class="ico"><i class="fas fa-award" aria-hidden="true"></i></span><div class="label">{{ __('ចេញសរុប') }}</div><div class="value">{{ $stats['total'] }}</div></div>
        <div class="lms-stat ok"><span class="ico"><i class="fas fa-check" aria-hidden="true"></i></span><div class="label">{{ __('មានសុពលភាព') }}</div><div class="value">{{ $stats['valid'] }}</div></div>
        <div class="lms-stat bad"><span class="ico"><i class="fas fa-ban" aria-hidden="true"></i></span><div class="label">{{ __('បានដកហូត') }}</div><div class="value">{{ $stats['revoked'] }}</div></div>
        <div class="lms-stat info"><span class="ico"><i class="fas fa-calendar" aria-hidden="true"></i></span><div class="label">{{ __('ខែនេះ') }}</div><div class="value">{{ $stats['month'] }}</div></div>
    </div>

    @if ($waiting->isNotEmpty())
        <div class="lms-card mb-3">
            <div class="lms-card-head">
                <h3 id="waiting-title"><i class="fas fa-hourglass-half text-primary" aria-hidden="true"></i> {{ __('រង់ចាំចេញវិញ្ញាបនបត្រ') }} <span class="lms-code">{{ $waiting->count() }}</span></h3>
                @perm('certificates.create')
                <form method="POST" action="{{ route('certificates.issue') }}">@csrf
                    <button type="submit" class="btn-lms"><i class="fas fa-stamp" aria-hidden="true"></i> {{ __('ចេញទាំងអស់') }}</button>
                </form>
                @endperm
            </div>
            <div class="table-responsive">
                <table class="table table-hover w-100 mb-0" aria-labelledby="waiting-title">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('ល.រ') }}</th>
                            <th scope="col">{{ __('កូដ') }}</th>
                            <th scope="col">{{ __('និស្សិត') }}</th>
                            <th scope="col">{{ __('វគ្គសិក្សា') }}</th>
                            <th scope="col">{{ __('ថ្ងៃចុះឈ្មោះ') }}</th>
                            @perm('certificates.create')<th scope="col" class="text-right">{{ __('សកម្មភាព') }}</th>@endperm
                        </tr>
                    </thead>
                    <tbody>
                    @foreach ($waiting as $e)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td><span class="lms-code">{{ $e->student?->student_code }}</span></td>
                            <td>
                                <div class="lms-person">
                                    <span class="lms-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($e->student?->khmer_name ?: $e->student?->latin_name ?: '?', 0, 1)) }}</span>
                                    <div>
                                        <div class="kh">{{ $e->student?->khmer_name ?: '—' }}</div>
                                        <div class="latin">{{ $e->student?->latin_name ?: '—' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="cert-course">{{ $e->course?->course_name }}<div class="cert-sub">{{ $e->course?->course_code }}</div></td>
                            <td>{{ $e->enrollment_date ? \Illuminate\Support\Carbon::parse($e->enrollment_date)->format('Y-m-d') : '—' }}</td>
                            @perm('certificates.create')
                            <td class="text-right">
                                <form method="POST" action="{{ route('certificates.issue') }}">@csrf
                                    <input type="hidden" name="enrollment_id" value="{{ $e->enrollment_id }}">
                                    <button type="submit" class="btn-lms-soft" aria-label="{{ __('ចេញវិញ្ញាបនបត្រឱ្យ') }} {{ $e->student?->student_code }}"><i class="fas fa-stamp" aria-hidden="true"></i> {{ __('ចេញ') }}</button>
                                </form>
                            </td>
                            @endperm
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <form method="GET" class="lms-card lms-filter" role="search">
        @include('partials.lms.course-select')
        <div class="field">
            <label for="status">{{ __('ស្ថានភាព') }}</label>
            <select name="status" id="status" class="form-control" onchange="this.form.submit()">
                <option value="">{{ __('ទាំងអស់') }}</option>
                <option value="valid" @selected(($filters['status'] ?? '') === 'valid')>{{ __('មានសុពលភាព') }}</option>
                <option value="revoked" @selected(($filters['status'] ?? '') === 'revoked')>{{ __('បានដកហូត') }}</option>
            </select>
        </div>
        <div class="field grow"><label for="q">{{ __('ស្វែងរក') }}</label><input type="search" name="q" id="q" class="form-control" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('ឈ្មោះ លេខកូដនិស្សិត ឬលេខវិញ្ញាបនបត្រ…') }}"></div>
        <button type="submit" class="btn-lms"><i class="fas fa-search" aria-hidden="true"></i> {{ __('ស្វែងរក') }}</button>
        @if (array_filter($filters))<a href="{{ route('certificates.index') }}" class="btn-lms-soft">{{ __('សម្អាត') }}</a>@endif
    </form>

    <div class="lms-card">
        <div class="lms-card-head">
            <h3 id="certificates-title"><i class="fas fa-award text-primary" aria-hidden="true"></i> {{ __('បញ្ជីវិញ្ញាបនបត្រ') }}</h3>
        </div>
        <div class="table-responsive">
            <table class="table table-hover w-100 mb-0" aria-labelledby="certificates-title">
                <thead>
                    <tr>
                        <th scope="col">{{ __('ល.រ') }}</th>
                        <th scope="col">{{ __('លេខវិញ្ញាបនបត្រ') }}</th>
                        <th scope="col">{{ __('និស្សិត') }}</th>
                        <th scope="col">{{ __('វគ្គសិក្សា') }}</th>
                        <th scope="col">{{ __('ថ្ងៃចេញ') }}</th>
                        <th scope="col">{{ __('ស្ថានភាព') }}</th>
                        <th scope="col" class="text-right">{{ __('សកម្មភាព') }}</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($certificates as $c)
                    <tr>
                        <td>{{ $certificates->firstItem() + $loop->index }}</td>
                        <td><span class="cert-no">{{ $c->certificate_no }}</span><div class="cert-sub">{{ $c->verification_code }}</div></td>
                        <td>
                            <div class="lms-person">
                                <span class="lms-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($c->student_name ?: '?', 0, 1)) }}</span>
                                <div>
                                    <div class="kh">{{ $c->student_name }}</div>
                                    <div class="latin">{{ $c->student_code }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="cert-course">{{ $c->course_name }}<div class="cert-sub">{{ $c->course_code }}</div></td>
                        <td>{{ $c->issued_at->format('Y-m-d') }}<div class="cert-sub">{{ $c->issued_by ? __('ដោយដៃ') : __('ស្វ័យប្រវត្តិ') }}</div></td>
                        <td>
                            <span class="cert-status {{ $c->status }}">{{ $c->isValid() ? __('មានសុពលភាព') : __('បានដកហូត') }}</span>
                            @if (! $c->isValid() && $c->revoke_reason)<div class="cert-sub" title="{{ $c->revoke_reason }}">{{ \Illuminate\Support\Str::limit($c->revoke_reason, 40) }}</div>@endif
                        </td>
                        <td class="text-right">
                            <div class="cert-actions">
                                <a href="{{ route('certificates.show', $c) }}" class="btn-lms-soft" title="{{ __('មើល / បោះពុម្ព') }}" aria-label="{{ __('មើល ឬបោះពុម្ព') }} {{ $c->certificate_no }}"><i class="fas fa-print" aria-hidden="true"></i></a>
                                <a href="{{ $c->verifyUrl() }}" target="_blank" rel="noopener" class="btn-lms-soft" title="{{ __('ទំព័រផ្ទៀងផ្ទាត់') }}" aria-label="{{ __('ផ្ទៀងផ្ទាត់') }} {{ $c->certificate_no }}"><i class="fas fa-qrcode" aria-hidden="true"></i></a>
                                @perm('certificates.create')
                                    @if ($c->isValid())
                                        <button type="button" class="btn-lms-soft text-danger" title="{{ __('ដកហូត') }}" aria-label="{{ __('ដកហូត') }} {{ $c->certificate_no }}" data-toggle="modal" data-target="#revokeModal"
                                            data-action="{{ route('certificates.revoke', $c) }}" data-no="{{ $c->certificate_no }}"><i class="fas fa-ban" aria-hidden="true"></i></button>
                                    @else
                                        <form method="POST" action="{{ route('certificates.reinstate', $c) }}" onsubmit="return confirm(@js(__('ស្ដារវិញ្ញាបនបត្រនេះវិញ?')))">@csrf
                                            <button type="submit" class="btn-lms-soft text-success" title="{{ __('ស្ដារវិញ') }}" aria-label="{{ __('ស្ដារ') }} {{ $c->certificate_no }} {{ __('វិញ') }}"><i class="fas fa-undo" aria-hidden="true"></i></button>
                                        </form>
                                    @endif
                                @endperm
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="lms-empty"><i class="fas fa-award" aria-hidden="true"></i> {{ array_filter($filters) ? __('រកមិនឃើញវិញ្ញាបនបត្រ។') : __('មិនទាន់មានវិញ្ញាបនបត្រ។') }}</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($certificates->total() > 0)
            <div class="cert-footer">
                <span class="cert-sub">{{ __('បង្ហាញ') }} {{ $certificates->firstItem() ?? 0 }}–{{ $certificates->lastItem() ?? 0 }} {{ __('នៃ') }} {{ $certificates->total() }}</span>
                {{ $certificates->onEachSide(1)->links('pagination::bootstrap-4') }}
            </div>
        @endif
    </div>
</div>

@perm('certificates.create')
<div class="modal fade" id="revokeModal" tabindex="-1" role="dialog" aria-labelledby="revokeTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form method="POST" class="modal-content" id="revokeForm">
            @csrf
            <div class="modal-header"><h5 class="modal-title" id="revokeTitle">{{ __('ដកហូតវិញ្ញាបនបត្រ') }} <span id="revokeNo" class="cert-no"></span></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div>
            <div class="modal-body">
                <p class="small lms-muted">{{ __('ទំព័រផ្ទៀងផ្ទាត់ (QR) នឹងបង្ហាញថា "បានដកហូត"។ វិញ្ញាបនបត្រមិនត្រូវបានលុបទេ ហើយអាចស្ដារវិញបាន។') }}</p>
                <label for="revokeReason">{{ __('មូលហេតុ') }} <span class="text-danger">*</span></label>
                <textarea name="reason" id="revokeReason" class="form-control" rows="3" required minlength="5" maxlength="500"></textarea>
            </div>
            <div class="modal-footer"><button type="button" class="btn-lms-soft" data-dismiss="modal">{{ __('បោះបង់') }}</button><button type="submit" class="btn btn-danger"><i class="fas fa-ban" aria-hidden="true"></i> {{ __('ដកហូត') }}</button></div>
        </form>
    </div>
</div>
@endperm
@endsection

@push('scripts')
<script>
$('#revokeModal').on('show.bs.modal', function (e) {
    const b = $(e.relatedTarget);
    $('#revokeForm').attr('action', b.data('action'));
    $('#revokeNo').text(b.data('no'));
    $('#revokeReason').val('');
});
</script>
@endpush
