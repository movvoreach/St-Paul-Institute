<?php

namespace App\Http\Controllers\Api\Notification;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

/** The signed-in user's own notifications (bell). Nobody can read or change anyone else's. */
class NotificationApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate(['unread' => ['nullable', 'boolean'], 'per_page' => ['nullable', 'integer', 'min:5', 'max:50']]);
        $user = $request->user();

        $page = $user->notifications()
            ->when($request->boolean('unread'), fn ($q) => $q->whereNull('read_at'))
            ->paginate($request->integer('per_page') ?: 15);

        return response()->json([
            'data' => $page->getCollection()->map(fn (DatabaseNotification $n) => self::present($n))->values(),
            'unread_count' => $user->unreadNotifications()->count(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    public function read(Request $request, string $id): JsonResponse
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        return response()->json(['data' => self::present($notification), 'unread_count' => $request->user()->unreadNotifications()->count()]);
    }

    public function readAll(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return response()->json(['unread_count' => 0]);
    }

    public static function present(DatabaseNotification $n): array
    {
        $d = $n->data;

        return [
            'id' => $n->id,
            'kind' => $d['kind'] ?? 'general',
            'title' => $d['title'] ?? '',
            'body' => $d['body'] ?? '',
            'icon' => $d['icon'] ?? 'fa-bell',
            'link' => $d['portal'] ?? $d['link'] ?? null,
            'read' => $n->read_at !== null,
            'created_at' => $n->created_at?->toIso8601String(),
        ];
    }
}
