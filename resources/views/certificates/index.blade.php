@extends('layouts.master')

@section('title', 'វិញ្ញាបនបត្រ | LMS')

@push('styles')
    <link rel="stylesheet" href="{{ asset('backend/dist/css/admin-pages.css') }}?v={{ filemtime(public_path('backend/dist/css/admin-pages.css')) }}">
    <style>
        .cert-no { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-weight: 700; color: #045280; }
        .cert-status { display: inline-flex; align-items: center; gap: 5px; padding: 3px 10px; border-radius: 99px; font-size: 12px; font-weight: 700; }
        .cert-status.valid { background: #dcfce7; color: #15803d; }
        .cert-status.revoked { background: #fee2e2; color: #b91c1c; }
        .cert-actions { display: flex; gap: 6px; justify-content: flex-end; flex-wrap: wrap; }
        .cert-actions form { margin: 0; }
    </style>
@endpush

@section('content')
<div class="lms-page">
    @include('partials.lms.head', ['icon' => 'fa-award', 'title' => 'វិញ្ញាបនបត្រ', 'subtitle' => 'វិញ្ញាបនបត្របញ្ចប់វគ្គសិក្សា — មានលេខ និង QR សម្រាប់ផ្ទៀងផ្ទាត់ (Certificates)'])

    <div class="lms-stats">
        <div class="lms-stat hero"><span class="ico"><i class="fas fa-award"></i></span><div class="label">ចេញសរុប</div><div class="value">{{ $stats['total'] }}</div></div>
        <div class="lms-stat ok"><span class="ico"><i class="fas fa-check"></i></span><div class="label">មានសុពលភាព</div><div class="value">{{ $stats['valid'] }}</div></div>
        <div class="lms-stat bad"><span class="ico"><i class="fas fa-ban"></i></span><div class="label">បានដកហូត</div><div class="value">{{ $stats['revoked'] }}</div></div>
        <div class="lms-stat info"><span class="ico"><i class="fas fa-calendar"></i></span><div class="label">ខែនេះ</div><div class="value">{{ $stats['month'] }}</div></div>
    </div>

    @if ($waiting->isNotEmpty())
        <div class="lms-card">
            <div class="lms-card-head">
                <h3><i class="fas fa-hourglass-half text-warning mr-1" aria-hidden="true"></i> បានបញ្ចប់ តែមិនទាន់ចេញវិញ្ញាបនបត្រ <span class="lms-code ml-1">{{ $waiting->count() }}</span></h3>
                @perm('certificates.create')
                <form method="POST" action="{{ route('certificates.issue') }}">@csrf
                    <button class="btn-lms"><i class="fas fa-stamp" aria-hidden="true"></i> ចេញទាំងអស់</button>
                </form>
                @endperm
            </div>
            <div class="table-responsive">
                <table class="lms-table">
                    <thead><tr><th>និស្សិត</th><th>វគ្គសិក្សា</th><th>ថ្ងៃចុះឈ្មោះ</th><th class="text-right"></th></tr></thead>
                    <tbody>
                    @foreach ($waiting as $e)
                        <tr>
                            <td><b>{{ $e->student?->latin_name ?: $e->student?->full_name }}</b> <span class="lms-code">{{ $e->student?->student_code }}</span></td>
                            <td><span class="lms-code">{{ $e->course?->course_code }}</span> {{ $e->course?->course_name }}</td>
                            <td>{{ \Illuminate\Support\Carbon::parse($e->enrollment_date)->format('d/m/Y') }}</td>
                            <td class="text-right">
                                @perm('certificates.create')
                                <form method="POST" action="{{ route('certificates.issue') }}">@csrf
                                    <input type="hidden" name="enrollment_id" value="{{ $e->enrollment_id }}">
                                    <button class="btn-lms-soft"><i class="fas fa-stamp" aria-hidden="true"></i> ចេញ</button>
                                </form>
                                @endperm
                            </td>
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
            <label for="status">ស្ថានភាព</label>
            <select name="status" id="status" class="form-control" onchange="this.form.submit()">
                <option value="">ទាំងអស់</option>
                <option value="valid" @selected(($filters['status'] ?? '') === 'valid')>មានសុពលភាព</option>
                <option value="revoked" @selected(($filters['status'] ?? '') === 'revoked')>បានដកហូត</option>
            </select>
        </div>
        <div class="field grow"><label for="q">ស្វែងរក</label><input type="search" name="q" id="q" class="form-control" value="{{ $filters['q'] ?? '' }}" placeholder="ឈ្មោះ លេខកូដនិស្សិត ឬលេខវិញ្ញាបនបត្រ…"></div>
        <button type="submit" class="btn-lms" style="height:42px"><i class="fas fa-search" aria-hidden="true"></i></button>
        @if (array_filter($filters))<a href="{{ route('certificates.index') }}" class="btn-lms-soft" style="height:42px">សម្អាត</a>@endif
    </form>

    <div class="lms-card">
        <div class="table-responsive">
            <table class="lms-table">
                <thead><tr><th>លេខ</th><th>និស្សិត</th><th>វគ្គសិក្សា</th><th>ថ្ងៃចេញ</th><th>ស្ថានភាព</th><th class="text-right">សកម្មភាព</th></tr></thead>
                <tbody>
                @forelse ($certificates as $c)
                    <tr>
                        <td><span class="cert-no">{{ $c->certificate_no }}</span><div class="lms-muted small">{{ $c->verification_code }}</div></td>
                        <td><b>{{ $c->student_name }}</b> <span class="lms-code">{{ $c->student_code }}</span></td>
                        <td><span class="lms-code">{{ $c->course_code }}</span> {{ $c->course_name }}</td>
                        <td>{{ $c->issued_at->format('d/m/Y') }}<div class="lms-muted small">{{ $c->issued_by ? 'ដោយដៃ' : 'ស្វ័យប្រវត្តិ' }}</div></td>
                        <td>
                            <span class="cert-status {{ $c->status }}">{{ $c->isValid() ? 'មានសុពលភាព' : 'បានដកហូត' }}</span>
                            @if (! $c->isValid() && $c->revoke_reason)<div class="lms-muted small" title="{{ $c->revoke_reason }}">{{ \Illuminate\Support\Str::limit($c->revoke_reason, 40) }}</div>@endif
                        </td>
                        <td>
                            <div class="cert-actions">
                                <a href="{{ route('certificates.show', $c) }}" class="btn-lms-soft" title="មើល / បោះពុម្ព"><i class="fas fa-print" aria-hidden="true"></i></a>
                                <a href="{{ $c->verifyUrl() }}" target="_blank" rel="noopener" class="btn-lms-soft" title="ទំព័រផ្ទៀងផ្ទាត់"><i class="fas fa-qrcode" aria-hidden="true"></i></a>
                                @perm('certificates.create')
                                    @if ($c->isValid())
                                        <button type="button" class="btn-lms-soft text-danger" title="ដកហូត" data-toggle="modal" data-target="#revokeModal"
                                            data-action="{{ route('certificates.revoke', $c) }}" data-no="{{ $c->certificate_no }}"><i class="fas fa-ban" aria-hidden="true"></i></button>
                                    @else
                                        <form method="POST" action="{{ route('certificates.reinstate', $c) }}" onsubmit="return confirm('ស្ដារវិញ្ញាបនបត្រនេះវិញ?')">@csrf
                                            <button class="btn-lms-soft text-success" title="ស្ដារវិញ"><i class="fas fa-undo" aria-hidden="true"></i></button>
                                        </form>
                                    @endif
                                @endperm
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="lms-empty"><i class="fas fa-award" aria-hidden="true"></i> មិនទាន់មានវិញ្ញាបនបត្រ។ វិញ្ញាបនបត្រចេញដោយស្វ័យប្រវត្តិ នៅពេលនិស្សិតបញ្ចប់មេរៀនទាំងអស់។</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($certificates->hasPages())
            <div class="lms-card-body">{{ $certificates->links('pagination::bootstrap-4') }}</div>
        @endif
    </div>
</div>

@perm('certificates.create')
<div class="modal fade" id="revokeModal" tabindex="-1" role="dialog" aria-labelledby="revokeTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form method="POST" class="modal-content" id="revokeForm" style="border-radius:16px">
            @csrf
            <div class="modal-header"><h5 class="modal-title" id="revokeTitle">ដកហូតវិញ្ញាបនបត្រ <span id="revokeNo" class="cert-no"></span></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div>
            <div class="modal-body">
                <p class="small lms-muted">ទំព័រផ្ទៀងផ្ទាត់ (QR) នឹងបង្ហាញថា "បានដកហូត"។ វិញ្ញាបនបត្រមិនត្រូវបានលុបទេ ហើយអាចស្ដារវិញបាន។</p>
                <label for="revokeReason">មូលហេតុ *</label>
                <textarea name="reason" id="revokeReason" class="form-control" rows="3" required minlength="5" maxlength="500"></textarea>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">បោះបង់</button><button class="btn btn-danger">ដកហូត</button></div>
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
