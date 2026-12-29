@php
    $inst = \App\Models\Setting::institution();
    $c = $certificate;
    $state = ! $c ? 'missing' : ($c->isValid() ? 'valid' : 'revoked');
@endphp
<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Certificate verification · {{ $inst['name_en'] }}</title>
    <link rel="icon" type="image/png" href="{{ asset($inst['logo']) }}">
    <link href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px; background: linear-gradient(160deg, #eef5fb, #f8fafc); font-family: 'Kantumruy Pro', Arial, sans-serif; color: #1f2937; }
        .card { width: 100%; max-width: 520px; background: #fff; border-radius: 20px; box-shadow: 0 20px 50px rgba(15, 23, 42, .12); overflow: hidden; }
        .head { display: flex; align-items: center; gap: 12px; padding: 18px 22px; border-bottom: 1px solid #eef0f4; }
        .head img { height: 40px; }
        .head b { display: block; color: #1b2a6b; }
        .head small { color: #64748b; }
        .status { padding: 26px 22px 8px; text-align: center; }
        .badge { width: 74px; height: 74px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 12px; font-size: 38px; font-weight: 800; color: #fff; }
        .valid .badge { background: #16a34a; box-shadow: 0 0 0 8px #dcfce7; }
        .revoked .badge { background: #dc2626; box-shadow: 0 0 0 8px #fee2e2; }
        .missing .badge { background: #94a3b8; box-shadow: 0 0 0 8px #f1f5f9; }
        h1 { margin: 6px 0 4px; font-size: 22px; }
        .valid h1 { color: #15803d; } .revoked h1 { color: #b91c1c; } .missing h1 { color: #475569; }
        .sub { color: #64748b; font-size: 14px; }
        dl { margin: 18px 22px 24px; display: grid; grid-template-columns: 140px 1fr; gap: 10px 12px; font-size: 14.5px; }
        dt { color: #64748b; }
        dd { margin: 0; font-weight: 600; }
        .mono { font-family: ui-monospace, Menlo, monospace; }
        .foot { padding: 14px 22px; background: #f8fafc; color: #94a3b8; font-size: 12px; text-align: center; }
    </style>
</head>
<body>
    <main class="card {{ $state }}">
        <div class="head">
            <img src="{{ asset($inst['logo']) }}" alt="">
            <div><b>{{ $inst['name_en'] }}</b><small>{{ $inst['name_kh'] }} · Certificate verification</small></div>
        </div>
        <div class="status">
            <div class="badge" aria-hidden="true">{{ $state === 'valid' ? '✓' : ($state === 'revoked' ? '✕' : '?') }}</div>
            @if ($state === 'valid')
                <h1>{{ __('វិញ្ញាបនបត្រត្រឹមត្រូវ · Valid certificate') }}</h1>
                <div class="sub">This certificate was issued by {{ $inst['name_en'] }}.</div>
            @elseif ($state === 'revoked')
                <h1>{{ __('វិញ្ញាបនបត្របានដកហូត · Revoked') }}</h1>
                <div class="sub">This certificate is no longer valid (revoked {{ $c->revoked_at?->format('d M Y') }}).</div>
            @else
                <h1>{{ __('រកមិនឃើញ · Not found') }}</h1>
                <div class="sub">No certificate matches the code <span class="mono">{{ $code }}</span>. Check the code and try again.</div>
            @endif
        </div>
        @if ($c)
            <dl>
                <dt>Certificate No.</dt><dd class="mono">{{ $c->certificate_no }}</dd>
                <dt>Student</dt><dd>{{ $c->student_name }}</dd>
                <dt>Course</dt><dd>{{ $c->course_name }} <span class="mono" style="color:#64748b">({{ $c->course_code }})</span></dd>
                <dt>Completed</dt><dd>{{ ($c->completed_at ?? $c->issued_at)->format('d M Y') }}</dd>
                <dt>Issued</dt><dd>{{ $c->issued_at->format('d M Y') }}</dd>
            </dl>
        @endif
        <div class="foot">Verified {{ now()->format('d M Y H:i') }}</div>
    </main>
</body>
</html>
