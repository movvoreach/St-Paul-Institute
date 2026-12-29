<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesCourseAccess;
use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\Department;
use App\Models\Semester;
use App\Services\ReportService;
use App\Support\XlsxWriter;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Reports hub: on-screen preview (paginated), Excel / CSV download, and a print view to save as PDF. */
class ReportController extends Controller
{
    use ScopesCourseAccess;

    /** Exports larger than this are refused (narrow the filters instead). */
    public const MAX_EXPORT_ROWS = 20000;

    public function __construct(private readonly ReportService $reports) {}

    public function index(Request $request)
    {
        return view('reports.index', ['types' => ReportService::TYPES, 'canExport' => $request->user()->hasPermission('reports.export')]);
    }

    public function show(Request $request, string $type)
    {
        [$f, $scope, $personal] = $this->context($request, $type);
        $report = $this->reports->build($type, $f, $scope, $personal);

        if (isset($report['query'])) {
            $page = $report['query']->paginate(50)->withQueryString();
            $rows = isset($report['mapMany']) ? $report['mapMany']($page->getCollection()) : $page->getCollection()->map($report['map']);
            $paginator = new LengthAwarePaginator($rows, $page->total(), $page->perPage(), $page->currentPage(), ['path' => $request->url(), 'query' => $request->query()]);
        } else {
            $paginator = null;
            $rows = $report['rows'];
        }

        return view('reports.show', [
            'type' => $type, 'meta' => ReportService::TYPES[$type], 'filters' => $f, 'report' => $report,
            'rows' => $rows, 'paginator' => $paginator, 'canExport' => $request->user()->hasPermission('reports.export'),
        ] + $this->options($scope));
    }

    public function export(Request $request, string $type)
    {
        $format = $request->validate(['format' => ['required', 'in:xlsx,csv']])['format'];
        [$f, $scope, $personal] = $this->context($request, $type);
        $report = $this->reports->build($type, $f, $scope, $personal);
        if (! empty($report['needs'])) {
            return back()->withErrors(['course_id' => __('សូមជ្រើសរើសវគ្គសិក្សាមុននឹងទាញយក។ (Choose a course first.)')]);
        }

        $total = $report['summary']['total'] ?? 0;
        if ($total > self::MAX_EXPORT_ROWS) {
            return back()->withErrors(['format' => __('ទិន្នន័យច្រើនពេក (').number_format($total).__(' ជួរ) — សូមបង្រួមតម្រង។ (Too many rows; narrow the filters.)')]);
        }

        $meta = ReportService::TYPES[$type];
        $file = 'SPI-'.$meta['en'].'-report-'.now()->format('Ymd-Hi').'.'.$format;
        AuditLog::record('report.exported', null, "{$meta['en']} report exported as {$format} ({$total} rows) — ".$this->reports->describeFilters($f), null, null, $request->user());

        if ($format === 'csv') {
            return $this->csv($file, $report);
        }

        $tmp = tempnam(sys_get_temp_dir(), 'rpt');
        XlsxWriter::write($tmp, $meta['en'], $report['columns'], $this->rowStream($report), [
            \App\Models\Setting::institution()['name_en'].' — '.$meta['en'].' report',
            $this->reports->describeFilters($f).' · Generated '.now()->format('d/m/Y H:i').' by '.$request->user()->name,
        ]);

        return response()->download($tmp, $file, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend();
    }

    /** A4 landscape page that the browser prints / saves as PDF (keeps Khmer text shaping correct). */
    public function print(Request $request, string $type)
    {
        [$f, $scope, $personal] = $this->context($request, $type);
        $report = $this->reports->build($type, $f, $scope, $personal);
        abort_if(! empty($report['needs']), 422, 'Choose a course first.');
        abort_if(($report['summary']['total'] ?? 0) > 5000, 422, 'Too many rows to print; narrow the filters or download Excel.');

        $meta = ReportService::TYPES[$type];
        AuditLog::record('report.exported', null, "{$meta['en']} report printed (".($report['summary']['total'] ?? 0).' rows) — '.$this->reports->describeFilters($f), null, null, $request->user());

        return view('reports.print', [
            'meta' => $meta, 'report' => $report, 'rows' => collect(iterator_to_array($this->rowStream($report), false)),
            'filterText' => $this->reports->describeFilters($f), 'institution' => \App\Models\Setting::institution(),
        ]);
    }

    // ----------------------------------------------------------------

    /** Validated filters, course scope, and whether personal contact details may be shown. */
    private function context(Request $request, string $type): array
    {
        abort_unless(isset(ReportService::TYPES[$type]), 404);
        $f = $request->validate([
            'course_id' => ['nullable', 'integer'],
            'department_id' => ['nullable', 'integer'],
            'year_level' => ['nullable', 'integer', 'between:1,5'],
            'academic_year_id' => ['nullable', 'integer'],
            'semester_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'string', 'in:active,inactive,archived,studying,completed,dropped,needs_review'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $scope = $this->scopedCourseIds($request->user());
        if ($scope !== null && ! empty($f['course_id']) && ! $scope->contains((int) $f['course_id'])) {
            abort(403, 'This is not one of your courses.');
        }

        return [$f, $scope, $scope === null];
    }

    private function options(?Collection $scope): array
    {
        return [
            'courses' => Course::query()->when($scope !== null, fn ($q) => $q->whereIn('course_id', $scope))->orderBy('course_code')->get(['course_id', 'course_code', 'course_name']),
            'programs' => Department::orderBy('department_name')->get(['department_id', 'department_name']),
            'years' => AcademicYear::orderByDesc('start_date')->get(['academic_year_id', 'year_name']),
            'semesters' => Semester::with('academicYear:academic_year_id,year_name')->orderByDesc('start_date')->get(),
        ];
    }

    /** Rows one chunk at a time, so big exports do not load every model at once. */
    private function rowStream(array $report): iterable
    {
        if (isset($report['rows'])) {
            yield from $report['rows'];

            return;
        }
        $page = 1;
        do {
            $chunk = (clone $report['query'])->forPage($page++, 1000)->get();
            $mapped = isset($report['mapMany']) ? $report['mapMany']($chunk) : $chunk->map($report['map']);
            yield from $mapped;
        } while ($chunk->count() === 1000);
    }

    private function csv(string $file, array $report): StreamedResponse
    {
        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows Khmer correctly
            fputcsv($out, $report['columns']);
            foreach ($this->rowStream($report) as $row) {
                fputcsv($out, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'".$v : $v, $row));
            }
            fclose($out);
        }, Str::ascii($file), ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
