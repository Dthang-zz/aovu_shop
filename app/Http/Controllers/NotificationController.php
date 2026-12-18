<?php

namespace App\Http\Controllers;

use App\Models\UserNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class NotificationController extends Controller
{
    public function poll(Request $request): JsonResponse
    {
        $unreadCount = 0;
        $items = [];

        if (Auth::check() && Schema::hasTable('user_notifications')) {
            $accountId = (int) Auth::id();
            $unreadCount = UserNotification::query()
                ->where('tai_khoan_id', $accountId)
                ->where('is_read', false)
                ->count();

            $items = UserNotification::query()
                ->where('tai_khoan_id', $accountId)
                ->orderByDesc('id')
                ->limit(10)
                ->get()
                ->map(fn (UserNotification $n): array => [
                    'id' => (int) $n->id,
                    'type' => $n->type,
                    'title' => $n->title,
                    'message' => $n->message,
                    'url' => $n->url,
                    'is_read' => (bool) $n->is_read,
                    'time_ago' => $n->created_at?->diffForHumans() ?? 'Vừa xong',
                ])
                ->all();
        }

        $recentPurchase = null;
        if (Schema::hasTable('don_hangs') && Schema::hasTable('chi_tiet_don_hangs')) {
            $latestOrder = DB::table('don_hangs')
                ->whereNotNull('ngay_dat')
                ->orderByDesc('id')
                ->first(['id', 'ten_nguoi_nhan', 'ngay_dat']);

            if ($latestOrder) {
                $firstProduct = DB::table('chi_tiet_don_hangs')
                    ->where('don_hang_id', $latestOrder->id)
                    ->value('ten_san_pham');

                if ($firstProduct) {
                    $nameParts = preg_split('/\s+/u', trim((string) ($latestOrder->ten_nguoi_nhan ?: 'Khách hàng'))) ?: [];
                    $shortName = $nameParts !== [] ? end($nameParts) : 'Khách hàng';
                    $recentPurchase = [
                        'order_id' => (int) $latestOrder->id,
                        'text' => 'Khách hàng '.$shortName.' vừa đặt mua '.$firstProduct,
                        'time_ago' => Carbon::parse($latestOrder->ngay_dat)->diffForHumans(),
                    ];
                }
            }
        }

        return response()->json([
            'unread_count' => $unreadCount,
            'notifications' => $items,
            'recent_purchase' => $recentPurchase,
        ]);
    }

    public function markRead(int $notification): JsonResponse
    {
        $record = UserNotification::query()
            ->where('id', $notification)
            ->where('tai_khoan_id', (int) Auth::id())
            ->firstOrFail();

        $record->update(['is_read' => true]);

        return response()->json(['success' => true]);
    }

    public function markAllRead(): JsonResponse
    {
        if (Schema::hasTable('user_notifications')) {
            UserNotification::query()
                ->where('tai_khoan_id', (int) Auth::id())
                ->where('is_read', false)
                ->update(['is_read' => true]);
        }

        return response()->json(['success' => true]);
    }
}
