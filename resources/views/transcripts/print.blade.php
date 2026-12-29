@php
    $inst = config('academic.institution');
    $count = $transcripts->count();
@endphp
<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $fileName }}</title>
    <link rel="icon" type="image/png" href="{{ asset($inst['logo']) }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@400;500;600;700&family=Moul&family=EB+Garamond:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('backend/plugins/fontawesome-free/css/all.min.css') }}">
    <style>
        :root {
            --navy: #1b2a6b;      /* wordmark navy of the institute's landscape logo */
            --navy-2: #24378a;
            --gold: #b8892b;
            --gold-soft: #f5ecd7;
            --sky: #1e9be0;       /* logo blue */
            --leaf: #5fae3a;      /* logo green */
            --ink: #1f2937;
            --muted: #6b7280;
            --line: #d7dbe7;
        }
        * { box-sizing: border-box; }
        html, body { margin: 0; }
        body { background: #e9ecf3; color: var(--ink); font-family: 'Inter', 'Kantumruy Pro', system-ui, sans-serif; font-size: 10.5pt; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .kh, .t-head .kh, .t-title .kh { font-family: 'Moul', 'Kantumruy Pro', serif; font-weight: 400; }

        /* ---------- Toolbar (screen only) ---------- */
        .t-toolbar { position: sticky; top: 0; z-index: 10; display: flex; flex-wrap: wrap; align-items: center; gap: 10px; padding: 12px 20px; background: rgba(255,255,255,.96); border-bottom: 1px solid var(--line); box-shadow: 0 6px 20px -12px rgba(15,23,42,.35); backdrop-filter: blur(6px); }
        .t-toolbar .info { display: flex; align-items: center; gap: 10px; margin-right: auto; font-weight: 600; color: var(--navy); }
        .t-toolbar .info img { width: 34px; height: 34px; border-radius: 8px; }
        .t-toolbar .info small { display: block; font-weight: 500; color: var(--muted); }
        .t-btn { display: inline-flex; align-items: center; gap: 8px; height: 40px; padding: 0 16px; border-radius: 8px; border: 1px solid var(--line); background: #fff; color: var(--ink); font: 600 14px 'Inter', 'Kantumruy Pro', sans-serif; text-decoration: none; cursor: pointer; transition: all .15s ease; }
        .t-btn:hover { border-color: var(--navy); color: var(--navy); }
        .t-btn.primary { background: var(--navy); border-color: var(--navy); color: #fff; }
        .t-btn.primary:hover { background: var(--navy-2); color: #fff; }
        .t-btn.gold { background: var(--gold); border-color: var(--gold); color: #fff; }
        .t-btn:disabled { opacity: .6; cursor: progress; }
        .t-hint { display: none; flex-basis: 100%; padding: 8px 12px; border-radius: 8px; background: var(--gold-soft); color: #6b4e12; font-size: 13px; }
        .t-hint.show { display: block; }
        .t-loading { text-align: center; padding: 10px; color: var(--muted); font-size: 13px; }

        /* ---------- A4 sheet ---------- */
        .t-stack { padding: 24px 12px 48px; }
        .t-sheet { width: 210mm; min-height: 297mm; margin: 0 auto 24px; padding: 11mm 12mm; background: #fff; box-shadow: 0 10px 30px -12px rgba(15,23,42,.35); }
        .t-frame { position: relative; min-height: calc(297mm - 22mm); padding: 5mm 6mm 4mm; border: 1.6pt solid var(--navy); outline: .6pt solid var(--gold); outline-offset: -4pt; -webkit-box-decoration-break: clone; box-decoration-break: clone; }
        @media (max-width: 860px) {
            .t-sheet { width: 100%; min-height: 0; padding: 4vw; }
            .t-frame { min-height: 0; padding: 4vw; }
        }

        .t-head { display: grid; grid-template-columns: 20mm 1fr 20mm; align-items: center; gap: 4mm; }
        .t-logo { width: 18mm; height: 18mm; object-fit: contain; border-radius: 3mm; }
        .t-inst { text-align: center; }
        .t-inst .kh { font-size: 15pt; color: var(--navy); line-height: 1.45; }
        .t-inst .en { font-family: 'EB Garamond', Georgia, serif; font-size: 13.5pt; font-weight: 700; letter-spacing: .12em; color: var(--navy); }
        .t-inst .addr { font-size: 8.5pt; color: var(--muted); margin-top: 1mm; }
        .t-photo { width: 18mm; height: 22.5mm; justify-self: end; display: flex; flex-direction: column; align-items: center; justify-content: center; border: .8pt solid var(--line); border-radius: 1.5mm; background: #f8fafc; color: #94a3b8; overflow: hidden; text-align: center; }
        .t-photo img { width: 100%; height: 100%; object-fit: cover; }
        .t-photo span { font: 700 18pt 'Inter', sans-serif; color: #cbd5e1; }
        .t-photo small { font-size: 7pt; line-height: 1.2; }
        .t-rule { height: 3pt; margin: 2mm 0 1.6mm; border-top: 1.4pt solid var(--navy); border-bottom: .6pt solid var(--gold); }

        .t-title { text-align: center; margin-bottom: 2.5mm; }
        .t-title h1 { margin: 0; font-size: 13pt; color: var(--navy); line-height: 1.45; }
        .t-title h2 { margin: 0; font-family: 'EB Garamond', Georgia, serif; font-size: 12.5pt; letter-spacing: .32em; color: var(--gold); font-weight: 700; }
        .t-docno { margin-top: 1mm; font-size: 8pt; color: var(--muted); letter-spacing: .04em; }

        .t-info { width: 100%; border-collapse: collapse; margin-bottom: 2.5mm; font-size: 8.6pt; line-height: 1.35; }
        .t-info th, .t-info td { padding: 1mm 2mm; border: .5pt solid var(--line); text-align: left; vertical-align: top; }
        .t-info th { width: 21%; background: #f4f6fb; color: #475569; font-weight: 600; font-size: 7.4pt; }
        .t-info td { width: 29%; }
        .t-info .strong { font-weight: 700; color: var(--navy); }
        .t-info .sub { font-size: 8pt; color: var(--muted); font-weight: 500; letter-spacing: .03em; }
        .t-focus-row td { background: #fffaf0; }

        .t-year { margin-top: 2mm; }
        .t-year-head { padding: 1.2mm 3mm; background: var(--navy); color: #fff; font-weight: 600; font-size: 9.5pt; letter-spacing: .02em; border-left: 3pt solid var(--gold); break-after: avoid; page-break-after: avoid; }
        .t-year-head .kh { font-size: 8.5pt; margin-right: 2mm; color: #e8d6a8; }
        .t-sem { margin-top: 1mm; }
        .t-results { width: 100%; border-collapse: collapse; font-size: 8.3pt; line-height: 1.3; }
        .t-results thead { display: table-header-group; }
        .t-results .t-sem-title th { padding: .9mm 2mm; background: #eef3fb; color: var(--navy); font-weight: 700; text-align: left; border: .5pt solid var(--line); }
        .t-results th, .t-results td { padding: .8mm 1.6mm; border: .5pt solid var(--line); }
        .t-results thead tr:last-child th { background: #f8fafc; color: #475569; font-size: 7.8pt; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; }
        .t-results tbody tr:nth-child(even) td { background: #fbfcfe; }
        .t-results tr { break-inside: avoid; page-break-inside: avoid; }
        .t-results .c-no { width: 7mm; text-align: center; color: var(--muted); }
        .t-results .c-code { width: 19mm; font-weight: 600; white-space: nowrap; }
        .t-results .c-num { width: 13mm; text-align: center; font-variant-numeric: tabular-nums; }
        .t-results .c-res { width: 24mm; font-size: 7.6pt; white-space: nowrap; }
        .t-results .strong { font-weight: 700; color: var(--navy); }
        .t-results tr.is-focus td { background: #fff6dd !important; box-shadow: inset 0 0 0 .4pt var(--gold); }
        .t-results tfoot td { padding: .8mm 2mm; background: #f4f6fb; font-size: 8.3pt; color: #475569; }
        .t-results tfoot span { margin-right: 6mm; }
        .t-results tfoot b { color: var(--navy); }
        .t-pass { font-weight: 700; }
        .t-pass.ok { color: #15803d; }
        .t-pass.bad { color: #b91c1c; }
        .t-empty { margin: 6mm 0; padding: 6mm; text-align: center; color: var(--muted); border: .6pt dashed var(--line); border-radius: 2mm; }

        .t-summary { margin-top: 3mm; padding: 2mm 3mm; border: .8pt solid var(--gold); border-radius: 1.5mm; background: #fffdf7; break-inside: avoid; page-break-inside: avoid; }
        .t-sum-grid { display: grid; grid-template-columns: repeat(6, 1fr); gap: 2mm; text-align: center; }
        .t-sum-grid span { display: block; font-size: 7.5pt; color: var(--muted); text-transform: uppercase; letter-spacing: .05em; }
        .t-sum-grid b { font-size: 11pt; color: var(--navy); }
        .t-sum-grid .hl b { color: var(--gold); }
        .t-final { margin-top: 1.2mm; text-align: center; font-size: 9.5pt; }
        .t-final .kh { font-size: 8.5pt; color: var(--navy); margin-right: 1.5mm; }
        .t-note { margin-top: 1.5mm; text-align: center; font-size: 7.5pt; color: var(--muted); font-style: italic; }
        .t-key { margin-top: 1.2mm; font-size: 7pt; color: var(--muted); line-height: 1.5; }

        .t-sign { margin-top: 3mm; break-inside: avoid; page-break-inside: avoid; }
        .t-issued { text-align: right; font-size: 8.4pt; line-height: 1.45; }
        .t-sign-row { display: grid; grid-template-columns: 1fr 23mm 1fr; align-items: end; gap: 6mm; margin-top: 1mm; }
        .t-sig { text-align: center; font-size: 8.5pt; font-weight: 600; color: var(--navy); }
        .t-sig .line { height: 10mm; border-bottom: .7pt solid var(--ink); margin-bottom: 1.5mm; }
        .t-seal { width: 21mm; height: 21mm; margin: 0 auto; border: 1pt dashed var(--gold); border-radius: 50%; display: flex; align-items: center; justify-content: center; text-align: center; color: #c9a75d; font-size: 7.5pt; font-weight: 700; letter-spacing: .1em; }
        .t-valid { margin-top: 2mm; padding-top: 1.2mm; border-top: .5pt solid var(--line); text-align: center; font-size: 7pt; color: var(--muted); }

        /* ---------- Print: A4, one student per page set, no admin UI ---------- */
        @page { size: A4 portrait; margin: 9mm; }
        @media print {
            body { background: #fff; font-size: 10pt; }
            .no-print { display: none !important; }
            .t-stack { padding: 0; }
            .t-sheet { width: auto; min-height: 0; margin: 0; padding: 0; box-shadow: none; }
            /* Fill the page but stay 2mm under the printable height so rounding never spills a blank page. */
            .t-frame { min-height: calc(297mm - 18mm - 2mm); }
            .t-sheet + .t-sheet { break-before: page; page-break-before: always; }
        }
    </style>
</head>
<body>
    <div class="t-toolbar no-print" role="toolbar" aria-label="Transcript actions">
        <div class="info">
            <img src="{{ asset($inst['logo']) }}" alt="">
            <div>{{ $heading }}<small>{{ $count }} {{ $count === 1 ? 'transcript' : 'transcripts' }} · A4 · {{ $issuedAt->format('d M Y') }}</small></div>
        </div>
        <a href="{{ $backUrl }}" class="t-btn"><i class="fas fa-arrow-left"></i> {{ __('ត្រឡប់ (Back)') }}</a>
        <button type="button" class="t-btn primary" id="btnPrint"><i class="fas fa-print"></i> {{ __('បោះពុម្ព (Print)') }}</button>
        <button type="button" class="t-btn gold" id="btnPdf"><i class="fas fa-file-pdf"></i> {{ __('ទាញយក PDF (Download PDF)') }}</button>
        <div class="t-hint" id="pdfHint"><i class="fas fa-info-circle"></i> In the print dialog choose <b>Destination → Save as PDF</b>, paper <b>A4</b>, and turn on <b>Background graphics</b>. The file name is filled in for you.</div>
    </div>
    <div class="t-loading no-print" id="loading"><i class="fas fa-spinner fa-spin"></i> Preparing fonts for printing…</div>

    <main class="t-stack">
        @foreach ($transcripts as $t)
            <x-transcript.document :t="$t" :issued="$issuedAt" />
        @endforeach
    </main>

    <script>
        (function () {
            const ready = (document.fonts && document.fonts.ready) ? document.fonts.ready : Promise.resolve();
            const buttons = [document.getElementById('btnPrint'), document.getElementById('btnPdf')];
            buttons.forEach(b => b.disabled = true);
            ready.then(function () {
                document.getElementById('loading').remove();
                buttons.forEach(b => b.disabled = false);
                @if ($autoPrint) setTimeout(() => window.print(), 300); @endif
            });
            document.getElementById('btnPrint').addEventListener('click', () => window.print());
            document.getElementById('btnPdf').addEventListener('click', function () {
                document.getElementById('pdfHint').classList.add('show');
                window.print(); // the page title is the PDF file name
            });
        })();
    </script>
</body>
</html>
