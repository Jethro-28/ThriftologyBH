<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $sellingProducts = [
            [
                'name' => 'Thrift Dress - Rose Pleated Midi',
                'description' => 'Preloved rose-toned pleated midi dress with soft lining and a relaxed vintage silhouette.',
                'price' => 18.500,
                'image' => 'products/thrift-dress-rose.svg',
            ],
            [
                'name' => 'Thrift Dress - Sage Cottage Maxi',
                'description' => 'Lightweight sage maxi thrift dress with floral movement and long sleeves.',
                'price' => 22.000,
                'image' => 'products/thrift-dress-sage.svg',
            ],
            [
                'name' => 'Thrift Dress - Cocoa Ribbon Shift',
                'description' => 'Structured thrift shift dress in cocoa brown with ribbon accents and a clean neckline.',
                'price' => 16.750,
                'image' => 'products/thrift-dress-cocoa.svg',
            ],
            [
                'name' => 'Thrift Dress - Sky Ruffle Daydress',
                'description' => 'Soft blue thrift daydress with layered ruffles and an easy everyday fit.',
                'price' => 17.250,
                'image' => 'products/thrift-dress-sky.svg',
            ],
            [
                'name' => 'Thrift Dress - Noir Satin Slip',
                'description' => 'Minimal black thrift slip dress with satin sheen for evening styling.',
                'price' => 21.500,
                'image' => 'products/thrift-dress-noir.svg',
            ],
            [
                'name' => 'Thrift Dress - Amber Belted Midi',
                'description' => 'Warm amber thrift midi dress with a matching belt and soft gathered waist.',
                'price' => 19.900,
                'image' => 'products/thrift-dress-amber.svg',
            ],
            [
                'name' => 'Thrift Dress - Lavender Sunday Dress',
                'description' => 'Lavender preloved Sunday dress with puff sleeves and a flowy hem.',
                'price' => 20.250,
                'image' => 'products/thrift-dress-rose.svg',
            ],
            [
                'name' => 'Thrift Dress - Pearl Button Tea Dress',
                'description' => 'Cream tea dress with pearly front buttons and a softly tailored waistline.',
                'price' => 18.800,
                'image' => 'products/thrift-dress-sage.svg',
            ],
            [
                'name' => 'Thrift Dress - Terracotta Wrap Dress',
                'description' => 'Terracotta thrift wrap dress with a flattering drape and day-to-dinner feel.',
                'price' => 23.400,
                'image' => 'products/thrift-dress-cocoa.svg',
            ],
            [
                'name' => 'Thrift Dress - Midnight Polka Midi',
                'description' => 'Navy blue thrift midi dress with subtle polka dots and vintage charm.',
                'price' => 17.950,
                'image' => 'products/thrift-dress-noir.svg',
            ],
        ];

        $auctionProducts = [
            [
                'name' => 'Auction Dress - Vintage Ruby Lace',
                'description' => 'Statement ruby thrift lace dress with collectible detailing and strong occasion appeal.',
                'starting_price' => 24.000,
                'current_bid' => 31.500,
                'auction_end_time' => now()->addHours(8),
                'image' => 'auctions/thrift-auction-ruby.svg',
            ],
            [
                'name' => 'Auction Dress - Emerald Heirloom Gown',
                'description' => 'Preloved emerald gown with ornate trims and a dramatic formal silhouette.',
                'starting_price' => 28.500,
                'current_bid' => 37.250,
                'auction_end_time' => now()->addHours(10),
                'image' => 'auctions/thrift-auction-emerald.svg',
            ],
            [
                'name' => 'Auction Dress - Champagne Beaded Midi',
                'description' => 'Elegant thrift midi with beadwork across the bodice and a refined drape.',
                'starting_price' => 26.000,
                'current_bid' => 34.750,
                'auction_end_time' => now()->addHours(12),
                'image' => 'auctions/thrift-auction-champagne.svg',
            ],
            [
                'name' => 'Auction Dress - Indigo Retro Pleats',
                'description' => 'Retro indigo thrift dress with fine pleats and collector-friendly vintage styling.',
                'starting_price' => 21.500,
                'current_bid' => 29.000,
                'auction_end_time' => now()->addHours(14),
                'image' => 'auctions/thrift-auction-indigo.svg',
            ],
            [
                'name' => 'Auction Dress - Blush Occasion Maxi',
                'description' => 'Blush thrift maxi dress with a romantic drape and elevated special-event finish.',
                'starting_price' => 30.000,
                'current_bid' => 41.500,
                'auction_end_time' => now()->addHours(16),
                'image' => 'auctions/thrift-auction-blush.svg',
            ],
            [
                'name' => 'Auction Dress - Onyx Velvet Column',
                'description' => 'Vintage onyx velvet column dress with luxe texture and timeless formal energy.',
                'starting_price' => 32.000,
                'current_bid' => 45.000,
                'auction_end_time' => now()->addHours(18),
                'image' => 'auctions/thrift-auction-onyx.svg',
            ],
            [
                'name' => 'Auction Dress - Coral Garden Party',
                'description' => 'Coral thrift party dress with soft volume and standout movement in the skirt.',
                'starting_price' => 23.500,
                'current_bid' => 30.250,
                'auction_end_time' => now()->addHours(20),
                'image' => 'auctions/thrift-auction-ruby.svg',
            ],
            [
                'name' => 'Auction Dress - Dusty Blue Satin Flow',
                'description' => 'Dusty blue satin thrift dress with elegant shine and a smooth sweeping line.',
                'starting_price' => 27.000,
                'current_bid' => 36.800,
                'auction_end_time' => now()->addHours(22),
                'image' => 'auctions/thrift-auction-indigo.svg',
            ],
            [
                'name' => 'Auction Dress - Gold Trim Heritage Dress',
                'description' => 'Heritage-inspired thrift dress finished with gold trim and evening-ready details.',
                'starting_price' => 29.500,
                'current_bid' => 40.250,
                'auction_end_time' => now()->addDay(),
                'image' => 'auctions/thrift-auction-champagne.svg',
            ],
            [
                'name' => 'Auction Dress - Forest Layered Evening',
                'description' => 'Layered forest green thrift evening dress with dramatic sleeves and soft structure.',
                'starting_price' => 31.000,
                'current_bid' => 42.300,
                'auction_end_time' => now()->addDay()->addHours(6),
                'image' => 'auctions/thrift-auction-emerald.svg',
            ],
        ];

        foreach ($sellingProducts as $product) {
            Product::updateOrCreate(
                ['name' => $product['name']],
                [
                    'description' => $product['description'],
                    'price' => $product['price'],
                    'starting_price' => null,
                    'current_bid' => null,
                    'category' => 'sell',
                    'image' => $product['image'],
                    'auction_end_time' => null,
                ]
            );
        }

        foreach ($auctionProducts as $product) {
            Product::updateOrCreate(
                ['name' => $product['name']],
                [
                    'description' => $product['description'],
                    'price' => null,
                    'starting_price' => $product['starting_price'],
                    'current_bid' => $product['current_bid'],
                    'category' => 'bid',
                    'image' => $product['image'],
                    'auction_end_time' => $product['auction_end_time'],
                ]
            );
        }
    }
}
