<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class AuctionSettlementService
{
    public function settleEndedAuctionsForUser(User $user): void
    {
        $productIds = $user->bids()
            ->whereHas('product', function ($query) {
                $query->where('category', 'bid')
                    ->whereNotNull('auction_end_time')
                    ->where('auction_end_time', '<=', now())
                    ->whereNull('auction_processed_at');
            })
            ->pluck('product_id')
            ->unique();

        if ($productIds->isEmpty()) {
            return;
        }

        Product::whereIn('id', $productIds)
            ->get()
            ->each(fn (Product $product) => $this->settleAuction($product));
    }

    public function settleAuction(Product $product): Product
    {
        if ($product->category !== 'bid') {
            return $product;
        }

        if (! $product->auction_end_time || now()->lt($product->auction_end_time)) {
            return $product;
        }

        if ($product->auction_processed_at) {
            return $product->loadMissing('auctionWinner');
        }

        $highestBid = $product->bids()
            ->with('user')
            ->orderByDesc('amount')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->first();

        $processedAt = now();

        if (! $highestBid) {
            $product->update([
                'auction_processed_at' => $processedAt,
            ]);
            Cache::forget('public-products-index');

            return $product->fresh();
        }

        $product->update([
            'current_bid' => $highestBid->amount,
            'price' => $highestBid->amount,
            'auction_winner_id' => $highestBid->user_id,
            'auction_processed_at' => $processedAt,
        ]);
        Cache::forget('public-products-index');

        Notification::create([
            'user_id' => $highestBid->user_id,
            'message' => "You won the auction for {$product->name} with a bid of BHD {$highestBid->amount}. You can now proceed to checkout.",
            'action_url' => "/bidding-status?auction={$product->id}&action=checkout",
        ]);

        $losingBidderIds = $product->bids()
            ->where('user_id', '!=', $highestBid->user_id)
            ->pluck('user_id')
            ->unique();

        foreach ($losingBidderIds as $losingBidderId) {
            Notification::create([
                'user_id' => $losingBidderId,
                'message' => "The auction for {$product->name} has ended. You did not win this bidding round.",
                'action_url' => "/bidding-status?auction={$product->id}",
            ]);
        }

        return $product->fresh(['auctionWinner']);
    }
}
