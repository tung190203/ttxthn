<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class GuestNotificationController extends Controller
{
    public function read($id)
    {
        $guest = auth('guest')->user();
        if ($guest) {
            $notification = $guest->notifications()->where('id', $id)->first();
            if ($notification) {
                $notification->markAsRead();
                $url = $notification->data['url'] ?? route('guest.dashboard');
                return redirect($url);
            }
        }
        return redirect()->back();
    }
    
    public function markAllAsRead()
    {
        $guest = auth('guest')->user();
        if ($guest) {
            $guest->unreadNotifications->markAsRead();
        }
        return redirect()->back();
    }

    public function unreadPoll()
    {
        $guest = auth('guest')->user();
        if (!$guest) {
            return response()->json(['enabled' => false, 'notifications' => []]);
        }

        $pushEnabled = $guest->getNotificationPreference('browser_push_enabled', false);
        if (!$pushEnabled) {
            return response()->json(['enabled' => false, 'notifications' => []]);
        }

        $items = $guest->unreadNotifications()
            ->latest()
            ->take(5)
            ->get()
            ->map(fn($n) => [
                'id' => $n->id,
                'title' => $n->data['project_name'] ?? 'Thông báo từ Bản đồ đầu tư Hà Nội',
                'message' => $n->data['message'] ?? 'Bạn có thông báo mới.',
                'url' => route('guest.notifications.read', $n->id),
                'created_at' => optional($n->created_at)->toIso8601String(),
            ])
            ->values();

        return response()->json([
            'enabled' => true,
            'notifications' => $items,
        ]);
    }
}
