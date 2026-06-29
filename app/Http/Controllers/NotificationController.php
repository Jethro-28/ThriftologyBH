<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\User;
use App\Services\AuctionSettlementService;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct(
        protected AuctionSettlementService $auctionSettlementService
    ) {
    }

    public function index(Request $request)
    {
        /** @var User $user */
        $user = $request->user();

        $this->auctionSettlementService->settleEndedAuctionsForUser($user);

        $notifications = $user->notifications()
            ->select(['id', 'user_id', 'message', 'read', 'action_url', 'created_at'])
            ->latest()
            ->limit(30)
            ->get();

        $unreadCount = $user->notifications()
            ->where('read', false)
            ->count();

        return response()->json([
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
        ]);
    }

    public function markAsRead(Notification $notification)
    {
        $this->authorize('update', $notification);

        $notification->update(['read' => true]);

        return response()->json(['success' => true]);
    }

    public function markAllAsRead(Request $request)
    {
        /** @var User $user */
        $user = $request->user();

        $user->notifications()
            ->where('read', false)
            ->update(['read' => true]);

        return response()->json(['success' => true]);
    }
}
