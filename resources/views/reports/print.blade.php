<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>SPI-{{ $meta['en'] }}-report-{{ now()->format('Ymd') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@400;600;700&family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        @page { size: A4 landscape; margin: 12mm 10mm; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Inter', 'Kantumruy Pro', system-ui, sans-serif; font-size: 9pt; color: #1f2937; background: #e9ecf3; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .bar { position: sticky; top: 0; display: flex; gap: 10px; align-items: center; padding: 10px 18px; background: #fff; border-bottom: 1px solid #d7dbe7; }
        .bar b { margin-right: auto; color: #1b2a6b; }
        .bar button { height: 36px; padding: 0 16px; border-radius: 8px; border: 0; background: #0568a0; color: #fff; font: 600 13px inherit; cursor: pointer; }
        .sheet { max-width: 297mm; margin: 16px auto; padding: 12mm 10mm; background: #fff; box-shadow: 0 10px 30px -15px rgba(15,23,42,.4); }
        header { display: flex; align-items: center; gap: 14px; padding-bottom: 10px; margin-bottom: 10px; border-bottom: 2px solid #1b2a6b; }
        header img { width: 46px; height: 46px; }
        header h1 { margin: 0; font-size: 15pt; color: #1b2a6b; }
        header .meta { margin-left: auto; text-align: right; color: #6b7280; font-size: 8.5pt; line-height: 1.6; }
        .filters { margin: 0 0 8px; color: #475569; }
        .summary { display: flex; flex-wrap: wrap; gap: 14px; margin-bottom: 10px; font-weight: 600; }
        table { width: 100%; border-collapse: collapse; }
        thead { display: table-header-group; }
        th { background: #0568a0; color: #fff; text-align: left; font-weight: 600; padding: 5px 6px; font-size: 8.5pt; }
        td { padding: 4px 6px; border-bottom: 1px solid #e5e7eb; vertical-align: top; }
        tr { page-break-inside: avoid; }
        tbody tr:nth-child(even) td { background: #f8fafc; }
        td.num { text-align: right; font-variant-numeric: tabular-nums; }
        footer { margin-top: 12px; color: #6b7280; font-size: 8pt; display: flex; justify-content: space-between; }
        @media print { body { background: #fff; } .bar { display: none; } .sheet { margin: 0; padding: 0; box-shadow: none; max-width: none; } }
    </style>
</head>
<body>
    <div class="bar"><b>{{ __($meta['kh']) }} · {{ number_format($rows->count()) }} rows</b>
        <span style="color:#6b7280;font-size:13px">{{ __('ជ្រើស «Save as PDF» នៅក្នុងប្រអប់បោះពុម្ព') }}</span>
        <button type="button" onclick="window.print()">{{ __('បោះពុម្ព / PDF') }}</button></div>
    <div class="sheet">
        <header>
            <img src="{{ asset('backend/dist/img/spilogo.png') }}" alt="">
            <div><h1>{{ __($meta['kh']) }} — {{ $meta['en'] }} report</h1><div>{{ $institution['name_en'] ?? '' }}{{ ! empty($institution['name_kh']) ? ' · '.$institution['name_kh'] : '' }}</div></div>
            <div class="meta">Generated {{ now()->format('d/m/Y H:i') }}<br>by {{ auth()->user()->name }}</div>
        </header>
        <p class="filters"><b>Filters:</b> {{ $filterText }}</p>
        @if (! empty($report['summary']))
            <div class="summary">
                @foreach ($report['summary'] as $k => $v)<span>{{ ucfirst(str_replace('_', ' ', $k)) }}: {{ $v ?? '—' }}</span>@endforeach
            </div>
        @endif
        <table>
            <thead><tr>@foreach ($report['columns'] as $col)<th>{{ $col }}</th>@endforeach</tr></thead>
            <tbody>
            @forelse ($rows as $row)
                <tr>@foreach ($row as $v)<td class="{{ is_int($v) || is_float($v) ? 'num' : '' }}">{{ $v === null || $v === '' ? '—' : $v }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="{{ count($report['columns']) }}">No records match these filters.</td></tr>
            @endforelse
            </tbody>
        </table>
        <footer><span>{{ $institution['name_en'] ?? '' }} — LMS</span><span>Confidential: for internal academic use.</span></footer>
    </div>
    <script>window.addEventListener('load', () => setTimeout(() => window.print(), 400));</script>
</body>
</html>
