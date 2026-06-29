<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Product;
use App\Models\User;
use App\Services\AuctionSettlementService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(
        protected AuctionSettlementService $auctionSettlementService
    ) {
    }

    public function index(Request $request)
    {
        /** @var User $user */
        $user = $request->user();

        $cartItems = $user->carts()
            ->with('product')
            ->get();

        $total = $cartItems->sum(function ($item) {
            return $item->product->price * $item->quantity;
        });

        return response()->json([
            'items' => $cartItems,
            'total' => $total,
        ]);
    }

    public function add(Request $request)
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
        ]);

        $product = Product::findOrFail($validated['product_id']);
        $quantity = $validated['quantity'];

        if ($product->category === 'bid') {
            $this->auctionSettlementService->settleAuction($product);
            $product->refresh();

            if (! $product->auction_end_time || now()->lt($product->auction_end_time)) {
                return response()->json(['error' => 'Auction item is not yet available for checkout'], 400);
            }

            if ((int) $product->auction_winner_id !== (int) $user->id) {
                return response()->json(['error' => 'Only the winning bidder can checkout this auction item'], 403);
            }

            $quantity = 1;
        }

        $cartItem = Cart::updateOrCreate(
            [
                'user_id' => $user->id,
                'product_id' => $validated['product_id'],
            ],
            ['quantity' => $quantity]
        );

        return response()->json(['success' => true, 'item' => $cartItem]);
    }

    public function update(Request $request, Cart $cart)
    {
        $this->authorize('update', $cart);

        $validated = $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);

        $cart->update($validated);

        return response()->json(['success' => true, 'item' => $cart]);
    }

    public function remove(Cart $cart)
    {
        $this->authorize('delete', $cart);
        $cart->delete();

        return response()->json(['success' => true]);
    }

    public function clear(Request $request)
    {
        /** @var User $user */
        $user = $request->user();

        $user->carts()->delete();

        return response()->json(['success' => true]);
    }
}
