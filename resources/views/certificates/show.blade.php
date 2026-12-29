@php
    $inst = \App\Models\Setting::institution();
    $c = $certificate;
@endphp
<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $c->certificate_no }} · {{ $c->student_name }}</title>
    <link rel="icon" type="image/png" href="{{ asset($inst['logo']) }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@400;600;700&family=Moul&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <style>
        :root { --navy: #1b2a6b; --sky: #1e9be0; --gold: #b8892b; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #e9eef5; font-family: 'Kantumruy Pro', Arial, sans-serif; color: #1f2937; }
        .toolbar { max-width: 1100px; margin: 18px auto 0; display: flex; justify-content: space-between; gap: 10px; padding: 0 16px; }
        .toolbar a, .toolbar button { border: 0; border-radius: 10px; padding: 10px 16px; font: inherit; font-weight: 600; cursor: pointer; text-decoration: none; }
        .toolbar .back { background: #fff; color: #334155; }
        .toolbar .print { background: var(--navy); color: #fff; }
        .sheet { width: 1050px; max-width: calc(100% - 32px); aspect-ratio: 297 / 210; margin: 18px auto 40px; background: #fff; position: relative; padding: 26px; box-shadow: 0 20px 50px rgba(15, 23, 42, .15); }
        .frame { position: absolute; inset: 18px; border: 3px solid var(--navy); }
        .frame::after { content: ""; position: absolute; inset: 7px; border: 1px solid var(--gold); }
        .inner { position: relative; height: 100%; display: flex; flex-direction: column; align-items: center; text-align: center; padding: 34px 60px 26px; }
        .logo { height: 62px; }
        .inst-kh { font-family: 'Moul', serif; color: var(--navy); font-size: 18px; margin-top: 8px; }
        .inst-en { letter-spacing: .18em; text-transform: uppercase; font-size: 12px; color: #475569; }
        h1 { font-family: 'Playfair Display', serif; color: var(--navy); font-size: 40px; margin: 18px 0 2px; letter-spacing: .02em; }
        .kh-title { font-family: 'Moul', serif; color: var(--gold); font-size: 16px; }
        .lead { margin-top: 20px; color: #64748b; font-size: 15px; }
        .name { font-family: 'Playfair Display', serif; font-size: 38px; color: #0f172a; margin: 6px 0 0; border-bottom: 2px solid var(--gold); padding: 0 30px 6px; }
        .course { font-size: 22px; font-weight: 700; color: var(--navy); margin-top: 8px; }
        .meta { color: #64748b; font-size: 13.5px; margin-top: 6px; }
        .bottom { margin-top: auto; width: 100%; display: grid; grid-template-columns: 1fr auto 1fr; align-items: end; gap: 20px; }
        .sign { text-align: center; font-size: 12.5px; color: #475569; }
        .sign .line { border-top: 1px solid #94a3b8; margin: 0 30px 6px; padding-top: 6px; }
        .qr { text-align: center; font-size: 10.5px; color: #64748b; }
        .qr svg { width: 110px; height: 110px; display: block; margin: 0 auto 4px; }
        .no { font-family: ui-monospace, Menlo, monospace; font-weight: 700; color: var(--navy); }
        .revoked { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; pointer-events: none; }
        .revoked span { transform: rotate(-18deg); border: 6px solid #dc2626; color: #dc2626; font-size: 64px; font-weight: 800; padding: 6px 30px; opacity: .55; letter-spacing: .1em; }
        @media print {
            @page { size: A4 landscape; margin: 0; }
            body { background: #fff; }
            .toolbar { display: none; }
            .sheet { width: 297mm; height: 210mm; max-width: none; margin: 0; box-shadow: none; aspect-ratio: auto; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('certificates.index') }}" class="back">← {{ __('ត្រឡប់ក្រោយ') }}</a>
        <button type="button" class="print" onclick="window.print()">{{ __('បោះពុម្ព / រក្សាទុកជា PDF') }}</button>
    </div>

    <div class="sheet">
        <div class="frame"></div>
        <div class="inner">
            <img src="{{ asset($inst['logo']) }}" alt="" class="logo">
            <div class="inst-kh">{{ $inst['name_kh'] }}</div>
            <div class="inst-en">{{ $inst['name_en'] }}</div>

            <h1>Certificate of Completion</h1>
            <div class="kh-title">{{ __('វិញ្ញាបនបត្របញ្ចប់វគ្គសិក្សា') }}</div>

            <div class="lead">{{ __('This is to certify that · សូមបញ្ជាក់ថា') }}</div>
            <div class="name">{{ $c->student_name }}</div>
            <div class="lead">{{ __('has successfully completed the course · បានបញ្ចប់វគ្គសិក្សា') }}</div>
            <div class="course">{{ $c->course_name }}</div>
            <div class="meta">{{ $c->course_code }}@if ($c->student_code) · {{ $c->student_code }}@endif · {{ ($c->completed_at ?? $c->issued_at)->format('d F Y') }}</div>

            <div class="bottom">
                <div class="sign"><div class="line"></div>{{ $inst['registrar_title'] }}</div>
                <div class="qr">
                    {!! $qr !!}
                    <div class="no">{{ $c->certificate_no }}</div>
                    Scan to verify · {{ $c->verification_code }}
                </div>
                <div class="sign"><div class="line"></div>{{ $inst['director_title'] }}</div>
            </div>
        </div>
        @unless ($c->isValid())
            <div class="revoked"><span>REVOKED</span></div>
        @endunless
    </div>
</body>
</html>
