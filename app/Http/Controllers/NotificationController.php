<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $notifications = Notification::query()
            ->where('user_id', $request->user()->id)
            ->select([
                'id',
                'type',
                'title',
                'body',
                'read_at',
                'created_at',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20);

        return response()->json($notifications);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        $count = Notification::query()
            ->where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->count();

        return response()->json([
            'unread_count' => $count,
        ]);
    }

    public function markRead(
        Request $request,
        int $notification
    ): JsonResponse {
        $item = Notification::query()
            ->where('user_id', $request->user()->id)
            ->whereKey($notification)
            ->firstOrFail();

        if ($item->read_at === null) {
            $item->update([
                'read_at' => now(),
            ]);
        }

        return response()->json([
            'message' => 'Notification marked as read.',
            'data' => [
                'id' => $item->id,
                'read_at' => $item->fresh()->read_at,
            ],
        ]);
    }

    public function markUnread(
        Request $request,
        int $notification
    ): JsonResponse {
        $item = Notification::query()
            ->where('user_id', $request->user()->id)
            ->whereKey($notification)
            ->firstOrFail();

        if ($item->read_at !== null) {
            $item->update([
                'read_at' => null,
            ]);
        }

        return response()->json([
            'message' => 'Notification marked as unread.',
            'data' => [
                'id' => $item->id,
                'read_at' => null,
            ],
        ]);
    }
    public function markAllRead(Request $request): JsonResponse
    {
        $updated = Notification::query()
            ->where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update([
                'read_at' => now(),
            ]);

        return response()->json([
            'message' => 'All notifications marked as read.',
            'updated_count' => $updated,
        ]);
    }
}