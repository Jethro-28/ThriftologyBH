<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserVoucher;
use App\Models\Voucher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VoucherController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $mine = $user->vouchers()
            ->with('voucher')
            ->latest('collected_at')
            ->get();

        $collectedVoucherIds = $mine->pluck('voucher_id')->all();

        $available = Voucher::available()
            ->withCount([
                'userVouchers as used_count' => fn ($query) => $query->whereNotNull('used_at'),
                'userVouchers as collected_count',
            ])
            ->latest()
            ->get()
            ->filter(fn (Voucher $voucher) => $voucher->usage_limit === null || $voucher->used_count < $voucher->usage_limit)
            ->values()
            ->map(function (Voucher $voucher) use ($collectedVoucherIds) {
                $voucher->is_collected = in_array($voucher->id, $collectedVoucherIds, true);
                return $voucher;
            });

        return response()->json([
            'available' => $available,
            'mine' => $mine,
        ]);
    }

    public function collect(Request $request, Voucher $voucher): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($voucher->isAvailable(), 422, 'This voucher is not available.');

        $collectedCount = $user->vouchers()
            ->where('voucher_id', $voucher->id)
            ->count();

        abort_if($collectedCount >= $voucher->per_customer_limit, 422, 'You already collected this voucher.');

        $userVoucher = UserVoucher::create([
            'user_id' => $user->id,
            'voucher_id' => $voucher->id,
            'collected_at' => now(),
        ]);

        return response()->json([
            'message' => 'Voucher collected successfully.',
            'data' => $userVoucher->load('voucher'),
        ], 201);
    }
}
