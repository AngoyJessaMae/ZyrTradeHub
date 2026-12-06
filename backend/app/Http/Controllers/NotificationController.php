<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['limit' => ['nullable', 'integer', 'min:1', 'max:20']]);
        $user = $request->user();
        $notifications = $user->notifications()->latest()->limit((int) ($filters['limit'] ?? 10))->get();

        return response()->json([
            'unread_count' => $user->unreadNotifications()->count(),
            'notifications' => $notifications->map(fn ($notification) => [
                'id' => $notification->id,
                'kind' => $notification->data['kind'] ?? 'notification',
                'message' => $notification->data['message'] ?? 'You have a new notification.',
                'url' => $this->safeUrl($notification->data['url'] ?? null),
                'read_at' => $notification->read_at?->toIso8601String(),
                'created_at' => $notification->created_at?->toIso8601String(),
            ])->values(),
        ]);
    }

    public function markAsRead(Request $request, string $notification)
    {
        $record = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $record->markAsRead();

        return response()->json(['unread_count' => $request->user()->unreadNotifications()->count()]);
    }

    private function safeUrl(?string $url): ?string
    {
        return $url && Str::startsWith($url, '/') && ! Str::startsWith($url, '//') ? $url : null;
    }
}