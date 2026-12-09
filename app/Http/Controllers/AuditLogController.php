<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Read-only list of recorded actions (who did what, when). */
class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->only('action', 'user_id', 'from', 'to', 'q');

        $logs = AuditLog::with('user:id,name,email')
            ->when($filters['action'] ?? null, fn ($q, $a) => $q->where('action', 'like', $a.'%'))
            ->when($filters['user_id'] ?? null, fn ($q, $id) => $q->where('user_id', $id))
            ->when($filters['from'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($filters['to'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->when($filters['q'] ?? null, fn ($q, $s) => $q->where('description', 'like', '%'.$s.'%'))
            ->latest('created_at')->latest('id')
            ->paginate(25)->withQueryString();

        $groups = AuditLog::query()->distinct()->pluck('action')->map(fn ($a) => explode('.', $a)[0])->unique()->sort()->values();
        $actors = User::whereIn('id', AuditLog::query()->whereNotNull('user_id')->distinct()->pluck('user_id'))->orderBy('name')->get(['id', 'name']);

        return view('audit_logs.index', [
            'logs' => $logs,
            'filters' => $filters,
            'groups' => $groups,
            'actors' => $actors,
            'today' => AuditLog::whereDate('created_at', today())->count(),
            'total' => AuditLog::count(),
        ]);
    }
}
