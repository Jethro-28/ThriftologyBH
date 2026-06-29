<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        /** @var User $user */
        $user = $request->user();

        $orders = $user->orders()
            ->with('items.product')
            ->latest()
            ->get();

        return response()->json(['orders' => $orders]);
    }

    public function show(Order $order)
    {
        $this->authorize('view', $order);

        return response()->json($order->load('items.product'));
    }

    public function confirmReceipt(Request $request, Order $order): JsonResponse
    {
        $this->authorize('view', $order);

        $validated = $request->validate([
            'customer_rating' => ['required', 'integer', 'between:1,5'],
            'customer_feedback' => ['required', 'string', 'max:1000'],
        ]);

        $canConfirmPickup = $order->delivery_type === 'pickup' && $order->status === 'ready_to_pickup';
        $canConfirmDelivery = $order->delivery_type === 'delivery'
            && $order->status === 'out_for_delivery'
            && $order->delivery_status === 'delivered';

        abort_unless($canConfirmPickup || $canConfirmDelivery, 422, 'This order is not ready for customer confirmation yet.');

        $order->fill([
            'status' => 'completed',
            'customer_rating' => $validated['customer_rating'],
            'customer_feedback' => $validated['customer_feedback'],
            'customer_received_at' => now(),
        ]);

        if ($order->payment_method === 'cash' && $order->delivery_type === 'pickup') {
            $order->payment_status = 'approved';
        }

        $order->save();

        Notification::create([
            'user_id' => $order->user_id,
            'message' => "Your order #{$order->id} has been completed. Thank you for confirming receipt.",
            'action_url' => '/tracking',
        ]);

        return response()->json([
            'message' => 'Order received successfully.',
            'order' => $order->fresh(['items.product']),
        ]);
    }
}
