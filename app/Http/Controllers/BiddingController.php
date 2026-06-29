<?php

namespace App\Http\Controllers;

use App\Models\Bid;
use App\Models\Notification;
use App\Models\Product;
use App\Models\User;
use App\Services\AuctionSettlementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class BiddingController extends Controller
{
    public function __construct(
        protected AuctionSettlementService $auctionSettlementService
    ) {
    }

    public function store(Request $request, Product $product)
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'amount' => 'required|numeric|min:0',
        ]);

        if ($product->category !== 'bid') {
            return response()->json(['error' => 'Product is not an auction item'], 400);
        }

        if ($validated['amount'] <= $product->current_bid) {
            return response()->json(['error' => 'Bid must be higher than current bid'], 400);
        }

        if ($product->auction_end_time && now()->isAfter($product->auction_end_time)) {
            return response()->json(['error' => 'Auction has ended'], 400);
        }

        $bid = Bid::updateOrCreate(
            [
                'user_id' => $user->id,
                'product_id' => $product->id,
            ],
            [
                'amount' => $validated['amount'],
            ]
        );

        $product->update(['current_bid' => $validated['amount']]);
        Cache::forget('public-products-index');

        // Notify user who placed the bid
        Notification::create([
            'user_id' => $user->id,
            'message' => "Your bid of BHD {$validated['amount']} for {$product->name} has been placed!",
            'action_url' => '/bidding-status',
        ]);

        // Check if there was a previous bid and notify the previous bidder
        $previousBid = Bid::where('product_id', $product->id)
            ->where('user_id', '!=', $user->id)
            ->where('amount', '<', $validated['amount'])
            ->latest()
            ->first();

        if ($previousBid) {
            Notification::create([
                'user_id' => $previousBid->user_id,
                'message' => "You have been outbid on {$product->name}! Current bid is BHD {$validated['amount']}.",
                'action_url' => '/bidding-status',
            ]);
        }

        return response()->json(['success' => true, 'bid' => $bid]);
    }

    public function userBids(Request $request)
    {
        /** @var User $user */
        $user = $request->user();

        $this->auctionSettlementService->settleEndedAuctionsForUser($user);

        $bids = $user->bids()
            ->with(['product.auctionWinner'])
            ->latest()
            ->get();

        return response()->json(['bids' => $bids]);
    }
}
