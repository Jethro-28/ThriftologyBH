<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\AuctionSettlementService;
use Illuminate\Support\Facades\Cache;

class ProductController extends Controller
{
    public function __construct(
        protected AuctionSettlementService $auctionSettlementService
    ) {
    }

    public function index()
    {
        $cacheKey = 'public-products-index';

        if (Cache::has($cacheKey)) {
            return response()->json(Cache::get($cacheKey));
        }

        Product::where('category', 'bid')
            ->whereNotNull('auction_end_time')
            ->where('auction_end_time', '<=', now())
            ->whereNull('auction_processed_at')
            ->limit(25)
            ->get()
            ->each(fn (Product $product) => $this->auctionSettlementService->settleAuction($product));

        $columns = [
            'id',
            'name',
            'description',
            'price',
            'starting_price',
            'current_bid',
            'category',
            'image',
            'sizes',
            'quantity',
            'auction_end_time',
            'auction_winner_id',
            'auction_processed_at',
            'created_at',
        ];

        $payload = [
            'sellProducts' => Product::select($columns)->where('category', 'sell')->latest()->get(),
            'biddingProducts' => Product::select($columns)->where('category', 'bid')->latest()->get(),
        ];

        Cache::put($cacheKey, $payload, now()->addSeconds(30));

        return response()->json($payload);
    }

    public function show(Product $product)
    {
        return response()->json($product);
    }
}
