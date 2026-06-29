<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\UserVoucher;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CheckoutController extends Controller
{
    public function store(Request $request)
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'delivery_type' => 'required|in:pickup,delivery',
            'delivery_address' => 'nullable|string|max:1000|required_if:delivery_type,delivery',
            'user_voucher_id' => 'nullable|integer|exists:user_vouchers,id',
            'payment_method' => [
                'required',
                Rule::in(['cash', 'benefitpay']),
                function (string $attribute, mixed $value, \Closure $fail) use ($request) {
                    $deliveryType = $request->input('delivery_type');

                    if ($deliveryType === 'delivery' && $value !== 'benefitpay') {
                        $fail('Home delivery only supports BenefitPay.');
                    }
                },
            ],
            'proof_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048|required_if:payment_method,benefitpay',
        ]);

        $cartItems = $user->carts()->with('product')->get();

        if ($cartItems->isEmpty()) {
            return response()->json(['error' => 'Cart is empty'], 400);
        }

        $subtotal = $cartItems->sum(function ($item) {
            return $item->product->price * $item->quantity;
        });

        $shippingAmount = $validated['delivery_type'] === 'delivery' ? 2 : 0;
        $userVoucher = null;
        $discountAmount = 0;

        if (! empty($validated['user_voucher_id'])) {
            $userVoucher = UserVoucher::with('voucher')
                ->where('id', $validated['user_voucher_id'])
                ->where('user_id', $user->id)
                ->whereNull('used_at')
                ->first();

            abort_unless($userVoucher && $userVoucher->voucher?->isAvailable(), 422, 'Selected voucher is not available.');

            $discountAmount = $userVoucher->voucher->calculateDiscount((float) $subtotal);
            abort_if($discountAmount <= 0, 422, 'This voucher cannot be applied to the current cart total.');
        }

        $taxableAmount = max(0, $subtotal - $discountAmount);
        $taxAmount = $taxableAmount * 0.10;
        $totalAmount = $taxableAmount + $shippingAmount + $taxAmount;

        $proofImage = null;
        if ($request->hasFile('proof_image')) {
            $proofImage = $request->file('proof_image')->store('proofs', 'public');
        }

        $order = DB::transaction(function () use ($user, $validated, $proofImage, $subtotal, $discountAmount, $shippingAmount, $taxAmount, $totalAmount, $userVoucher, $cartItems) {
            $order = Order::create([
                'user_id' => $user->id,
                'voucher_id' => $userVoucher?->voucher_id,
                'voucher_code' => $userVoucher?->voucher?->code,
                'invoice_number' => null,
                'receipt_number' => null,
                'subtotal_amount' => $subtotal,
                'discount_amount' => $discountAmount,
                'shipping_amount' => $shippingAmount,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'delivery_type' => $validated['delivery_type'],
                'delivery_address' => $validated['delivery_type'] === 'delivery' ? $validated['delivery_address'] : null,
                'payment_method' => $validated['payment_method'],
                'payment_status' => 'pending',
                'proof_image' => $proofImage,
                'assigned_to' => null,
                'delivery_status' => 'pending',
                'status' => 'pending',
            ]);

            $dateStamp = now()->format('Ymd');
            $order->update([
                'invoice_number' => sprintf('INV-%s-%06d', $dateStamp, $order->id),
                'receipt_number' => sprintf('RCT-%s-%06d', $dateStamp, $order->id),
            ]);

            foreach ($cartItems as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item->product_id,
                    'quantity' => $item->quantity,
                    'price' => $item->product->price,
                ]);
            }

            if ($userVoucher) {
                $userVoucher->update([
                    'order_id' => $order->id,
                    'used_at' => now(),
                ]);
            }

            $user->carts()->delete();

            return $order;
        });

        return response()->json(['success' => true, 'order' => $order->fresh()->load('items')]);
    }
}
