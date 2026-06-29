<?php

namespace App\Http\Controllers;

use App\Models\Bid;
use App\Models\ActionLog;
use App\Models\LoginLog;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Voucher;
use App\Services\ActionLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BackofficeDataController extends Controller
{
    protected function createOrderTrackingNotification(Order $order, string $message): void
    {
        Notification::create([
            'user_id' => $order->user_id,
            'message' => $message,
            'action_url' => '/tracking',
        ]);
    }

    protected function formatOrderStatus(string $status): string
    {
        return match ($status) {
            'ready_to_pickup' => 'Ready to Pickup',
            'out_for_delivery' => 'Out for Delivery',
            default => str($status)->replace('_', ' ')->title()->toString(),
        };
    }

    protected function formatPaymentStatus(string $status): string
    {
        return match ($status) {
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            default => str($status)->replace('_', ' ')->title()->toString(),
        };
    }

    protected function formatDeliveryStatus(string $status): string
    {
        return match ($status) {
            'in_transit' => 'In Transit',
            default => str($status)->replace('_', ' ')->title()->toString(),
        };
    }

    protected function logAction(Request $request, string $action, string $description, $subject = null): void
    {
        ActionLogService::record($request->user(), $action, $description, $subject);
    }

    protected function forgetPublicProductsCache(): void
    {
        Cache::forget('public-products-index');
    }

    public function stats(): JsonResponse
    {
        $ordersToday = Order::whereDate('created_at', today())->count();
        $revenue = Order::where('payment_status', 'approved')->sum('total_amount');

        return response()->json([
            'totalUsers' => User::count(),
            'totalProducts' => Product::where('category', 'sell')->count(),
            'activeAuctions' => Product::where('category', 'bid')
                ->where(function ($query) {
                    $query->whereNull('auction_end_time')
                        ->orWhere('auction_end_time', '>', now());
                })
                ->count(),
            'ordersToday' => $ordersToday,
            'revenue' => round((float) $revenue, 3),
        ]);
    }

    public function usersIndex(Request $request): JsonResponse
    {
        $users = User::query()
            ->when($request->string('search')->toString(), function ($query, $search) {
                $query->where(function ($nested) use ($search) {
                    $nested->where('name', 'like', "%{$search}%")
                        ->orWhere('fullname', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($request->string('status')->toString(), fn ($query, $role) => $query->where('role', $role))
            ->latest()
            ->get();

        return response()->json(['data' => $users]);
    }

    public function usersStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'fullname' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:1000'],
            'contact_no' => ['required', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(['customer', 'admin', 'finance', 'logistics'])],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $validated['password'] = Hash::make($validated['password']);

        $user = User::create($validated);

        $this->logAction(
            $request,
            'user.created',
            sprintf('Created user %s with role %s.', $user->name, $user->role),
            $user
        );

        return response()->json(['message' => 'User created successfully.', 'data' => $user], 201);
    }

    public function usersUpdate(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'fullname' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:1000'],
            'contact_no' => ['required', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(['customer', 'admin', 'finance', 'logistics'])],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        if (! empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);

        $this->logAction(
            $request,
            'user.updated',
            sprintf('Updated user %s.', $user->name),
            $user
        );

        return response()->json(['message' => 'User updated successfully.', 'data' => $user]);
    }

    public function usersDestroy(User $user): JsonResponse
    {
        $actor = request();
        $userName = $user->name;
        $user->delete();

        $this->logAction(
            $actor,
            'user.deleted',
            sprintf('Deleted user %s.', $userName)
        );

        return response()->json(['message' => 'User deleted successfully.']);
    }

    public function productsIndex(Request $request): JsonResponse
    {
        $products = Product::query()
            ->where('category', 'sell')
            ->when($request->string('search')->toString(), function ($query, $search) {
                $query->where('name', 'like', "%{$search}%");
            })
            ->when($request->string('status')->toString(), fn ($query, $category) => $query->where('category', $category))
            ->latest()
            ->get();

        return response()->json(['data' => $products]);
    }

    public function productsStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'category' => ['required', Rule::in(['sell', 'bid'])],
            'sizes' => ['nullable', 'array'],
            'sizes.*' => ['string', Rule::in(['S', 'M', 'L', 'XL'])],
            'quantity' => ['required', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'max:2048'],
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('products', 'public');
        }

        $product = Product::create($validated);
        $this->forgetPublicProductsCache();

        $this->logAction(
            $request,
            'product.created',
            sprintf('Created product %s.', $product->name),
            $product
        );

        return response()->json(['message' => 'Product created successfully.', 'data' => $product], 201);
    }

    public function productsUpdate(Request $request, Product $product): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'category' => ['required', Rule::in(['sell', 'bid'])],
            'sizes' => ['nullable', 'array'],
            'sizes.*' => ['string', Rule::in(['S', 'M', 'L', 'XL'])],
            'quantity' => ['required', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'max:2048'],
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('products', 'public');
        }

        $product->update($validated);
        $this->forgetPublicProductsCache();

        $this->logAction(
            $request,
            'product.updated',
            sprintf('Updated product %s.', $product->name),
            $product
        );

        return response()->json(['message' => 'Product updated successfully.', 'data' => $product]);
    }

    public function productsDestroy(Product $product): JsonResponse
    {
        $request = request();
        $productName = $product->name;
        $product->delete();
        $this->forgetPublicProductsCache();

        $this->logAction(
            $request,
            'product.deleted',
            sprintf('Deleted product %s.', $productName)
        );

        return response()->json(['message' => 'Product deleted successfully.']);
    }

    public function auctionsIndex(Request $request): JsonResponse
    {
        $auctions = Product::query()
            ->with('auctionWinner')
            ->where('category', 'bid')
            ->when($request->string('search')->toString(), function ($query, $search) {
                $query->where('name', 'like', "%{$search}%");
            })
            ->latest()
            ->get();

        return response()->json(['data' => $auctions]);
    }

    public function auctionsStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'starting_price' => ['required', 'numeric', 'min:0'],
            'sizes' => ['nullable', 'array'],
            'sizes.*' => ['string', Rule::in(['S', 'M', 'L', 'XL'])],
            'auction_end_time' => ['required', 'date'],
            'image' => ['nullable', 'image', 'max:2048'],
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('auctions', 'public');
        }

        $validated['category'] = 'bid';
        $validated['current_bid'] = $validated['starting_price'];

        $auction = Product::create($validated);
        $this->forgetPublicProductsCache();

        $this->logAction(
            $request,
            'auction.created',
            sprintf('Created auction %s.', $auction->name),
            $auction
        );

        return response()->json(['message' => 'Auction created successfully.', 'data' => $auction], 201);
    }

    public function auctionsUpdate(Request $request, Product $product): JsonResponse
    {
        abort_unless($product->category === 'bid', 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'starting_price' => ['required', 'numeric', 'min:0'],
            'sizes' => ['nullable', 'array'],
            'sizes.*' => ['string', Rule::in(['S', 'M', 'L', 'XL'])],
            'auction_end_time' => ['required', 'date'],
            'image' => ['nullable', 'image', 'max:2048'],
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('auctions', 'public');
        }

        if ((float) $product->current_bid < (float) $validated['starting_price']) {
            $validated['current_bid'] = $validated['starting_price'];
        }

        $product->update($validated);
        $this->forgetPublicProductsCache();

        $this->logAction(
            $request,
            'auction.updated',
            sprintf('Updated auction %s.', $product->name),
            $product
        );

        return response()->json(['message' => 'Auction updated successfully.', 'data' => $product]);
    }

    public function auctionsDestroy(Product $product): JsonResponse
    {
        abort_unless($product->category === 'bid', 404);
        $request = request();
        $auctionName = $product->name;
        $product->delete();
        $this->forgetPublicProductsCache();

        $this->logAction(
            $request,
            'auction.deleted',
            sprintf('Deleted auction %s.', $auctionName)
        );

        return response()->json(['message' => 'Auction deleted successfully.']);
    }

    public function vouchersIndex(Request $request): JsonResponse
    {
        $vouchers = Voucher::with('creator')
            ->withCount([
                'userVouchers as collected_count',
                'userVouchers as used_count' => fn ($query) => $query->whereNotNull('used_at'),
            ])
            ->when($request->string('search')->toString(), function ($query, $search) {
                $query->where(function ($nested) use ($search) {
                    $nested->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->when($request->string('status')->toString(), function ($query, $status) {
                if ($status === 'active') {
                    $query->where('is_active', true);
                } elseif ($status === 'inactive') {
                    $query->where('is_active', false);
                }
            })
            ->latest()
            ->get();

        return response()->json(['data' => $vouchers]);
    }

    public function vouchersStore(Request $request): JsonResponse
    {
        $validated = $this->validateVoucher($request);
        $validated['created_by'] = $request->user()->id;
        $validated['code'] = $this->normalizeVoucherCode($validated['code'] ?? null);
        $validated = $this->withLegacyVoucherFields($validated);

        $voucher = Voucher::create($validated);

        $this->logAction(
            $request,
            'voucher.created',
            sprintf('Created voucher %s.', $voucher->code),
            $voucher
        );

        return response()->json(['message' => 'Voucher created successfully.', 'data' => $voucher], 201);
    }

    public function vouchersUpdate(Request $request, Voucher $voucher): JsonResponse
    {
        $validated = $this->validateVoucher($request, $voucher);
        $validated['code'] = $this->normalizeVoucherCode($validated['code'] ?? null, $voucher);
        $validated = $this->withLegacyVoucherFields($validated);

        $voucher->update($validated);

        $this->logAction(
            $request,
            'voucher.updated',
            sprintf('Updated voucher %s.', $voucher->code),
            $voucher
        );

        return response()->json(['message' => 'Voucher updated successfully.', 'data' => $voucher]);
    }

    public function vouchersDestroy(Request $request, Voucher $voucher): JsonResponse
    {
        $code = $voucher->code;
        $voucher->delete();

        $this->logAction(
            $request,
            'voucher.deleted',
            sprintf('Deleted voucher %s.', $code)
        );

        return response()->json(['message' => 'Voucher deleted successfully.']);
    }

    protected function validateVoucher(Request $request, ?Voucher $voucher = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:40', Rule::unique('vouchers', 'code')->ignore($voucher?->id)],
            'type' => ['required', Rule::in(['fixed', 'percent'])],
            'value' => ['required', 'numeric', 'min:0.001', $request->input('type') === 'percent' ? 'max:100' : 'max:999999'],
            'minimum_spend' => ['nullable', 'numeric', 'min:0'],
            'maximum_discount' => ['nullable', 'numeric', 'min:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'per_customer_limit' => ['required', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['boolean'],
        ]);
    }

    protected function normalizeVoucherCode(?string $code, ?Voucher $voucher = null): string
    {
        $code = strtoupper(preg_replace('/[^A-Z0-9-]/i', '', (string) $code));

        if ($code !== '') {
            return $code;
        }

        do {
            $code = 'TBH-' . strtoupper(Str::random(8));
        } while (Voucher::where('code', $code)->when($voucher, fn ($query) => $query->whereKeyNot($voucher->id))->exists());

        return $code;
    }

    protected function withLegacyVoucherFields(array $validated): array
    {
        $validated['title'] = $validated['name'];
        $validated['discount_type'] = $validated['type'];
        $validated['discount_value'] = $validated['value'];

        return $validated;
    }

    public function ordersIndex(Request $request): JsonResponse
    {
        $limit = $request->integer('limit');

        $orders = Order::with(['user', 'items.product'])
            ->when($request->string('search')->toString(), function ($query, $search) {
                $query->whereHas('user', function ($nested) use ($search) {
                    $nested->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($request->string('status')->toString(), fn ($query, $status) => $query->where('status', $status))
            ->when($request->string('delivery_type')->toString(), fn ($query, $deliveryType) => $query->where('delivery_type', $deliveryType))
            ->latest()
            ->when($limit > 0, fn ($query) => $query->limit(min($limit, 100)))
            ->get();

        return response()->json(['data' => $orders]);
    }

    public function ordersUpdate(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['pending', 'paid', 'preparing', 'ready_to_pickup', 'out_for_delivery', 'completed'])],
        ]);

        $originalStatus = $order->status;

        $order->status = $validated['status'];

        if ($order->payment_method === 'cash' && $order->delivery_type === 'pickup') {
            if (in_array($validated['status'], ['paid', 'completed'], true)) {
                $order->payment_status = 'approved';
            } else {
                $order->payment_status = 'pending';
            }
        }

        $order->save();

        if ($originalStatus !== $order->status) {
            $this->createOrderTrackingNotification(
                $order,
                "Your order #{$order->id} status was updated to {$this->formatOrderStatus($order->status)}."
            );
        }

        $this->logAction(
            $request,
            'order.updated',
            sprintf(
                'Updated order #%d status from %s to %s.',
                $order->id,
                $this->formatOrderStatus($originalStatus),
                $this->formatOrderStatus($order->status)
            ),
            $order
        );

        return response()->json(['message' => 'Order updated successfully.', 'data' => $order->fresh(['user', 'items.product'])]);
    }

    public function paymentsIndex(Request $request): JsonResponse
    {
        $limit = $request->integer('limit');

        $payments = Order::with(['user', 'items.product'])
            ->when($request->string('search')->toString(), function ($query, $search) {
                $query->whereHas('user', function ($nested) use ($search) {
                    $nested->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($request->string('status')->toString(), fn ($query, $status) => $query->where('payment_status', $status))
            ->latest()
            ->when($limit > 0, fn ($query) => $query->limit(min($limit, 100)))
            ->get();

        return response()->json(['data' => $payments]);
    }

    public function paymentsUpdate(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'payment_status' => ['required', Rule::in(['pending', 'approved', 'rejected'])],
        ]);

        $originalPaymentStatus = $order->payment_status;
        $originalStatus = $order->status;

        $order->payment_status = $validated['payment_status'];

        if ($validated['payment_status'] === 'approved' && $order->status === 'pending') {
            $order->status = 'paid';
        }

        if ($validated['payment_status'] === 'rejected' && $order->status === 'paid') {
            $order->status = 'pending';
        }

        $order->save();

        if ($originalPaymentStatus !== $order->payment_status) {
            $message = "Payment update for order #{$order->id}: {$this->formatPaymentStatus($order->payment_status)}.";

            if ($originalStatus !== $order->status) {
                $message .= " Tracking is now {$this->formatOrderStatus($order->status)}.";
            }

            $this->createOrderTrackingNotification($order, $message);
        }

        $this->logAction(
            $request,
            'payment.updated',
            sprintf(
                'Updated payment for order #%d from %s to %s.',
                $order->id,
                $this->formatPaymentStatus($originalPaymentStatus),
                $this->formatPaymentStatus($order->payment_status)
            ),
            $order
        );

        return response()->json(['message' => 'Payment status updated successfully.', 'data' => $order->fresh(['user', 'items.product'])]);
    }

    public function reportsIndex(): JsonResponse
    {
        $salesTotal = Order::where('payment_status', 'approved')->sum('total_amount');
        $paymentsApproved = Order::where('payment_status', 'approved')->count();
        $paymentsPending = Order::where('payment_status', 'pending')->count();
        $completedOrders = Order::where('status', 'completed')->count();

        return response()->json([
            'summary' => [
                'salesTotal' => round((float) $salesTotal, 3),
                'paymentsApproved' => $paymentsApproved,
                'paymentsPending' => $paymentsPending,
                'completedOrders' => $completedOrders,
            ],
            'salesReport' => Order::with('user')->latest()->take(10)->get(),
            'paymentReport' => Order::with('user')->latest()->take(10)->get(),
            'orderReport' => Order::with('user')->latest()->take(10)->get(),
        ]);
    }

    public function deliveryIndex(Request $request): JsonResponse
    {
        $limit = $request->integer('limit');

        $deliveries = Order::with(['user', 'items.product'])
            ->where('delivery_type', 'delivery')
            ->when($request->string('search')->toString(), function ($query, $search) {
                $query->whereHas('user', function ($nested) use ($search) {
                    $nested->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($request->string('status')->toString(), fn ($query, $status) => $query->where('delivery_status', $status))
            ->latest()
            ->when($limit > 0, fn ($query) => $query->limit(min($limit, 100)))
            ->get();

        return response()->json(['data' => $deliveries]);
    }

    public function deliveryUpdate(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'assigned_to' => ['nullable', 'string', 'max:255'],
            'delivery_status' => ['required', Rule::in(['pending', 'assigned', 'in_transit', 'delivered'])],
        ]);

        $originalDeliveryStatus = $order->delivery_status;
        $originalAssignedTo = $order->assigned_to;
        $originalStatus = $order->status;

        $order->fill($validated);

        if ($validated['delivery_status'] === 'in_transit') {
            $order->status = 'out_for_delivery';
        }

        if ($validated['delivery_status'] === 'delivered') {
            $order->status = 'out_for_delivery';
        }

        $order->save();

        if ($originalDeliveryStatus !== $order->delivery_status || $originalAssignedTo !== $order->assigned_to || $originalStatus !== $order->status) {
            $message = "Delivery update for order #{$order->id}: {$this->formatDeliveryStatus($order->delivery_status)}.";

            if ($order->status === 'out_for_delivery' && $order->assigned_to) {
                $message .= " Rider: {$order->assigned_to}.";
            } elseif ($originalAssignedTo !== $order->assigned_to && $order->assigned_to) {
                $message .= " Assigned rider: {$order->assigned_to}.";
            }

            if ($order->delivery_status === 'delivered') {
                $message .= ' Please confirm receipt in your tracking page to complete the order.';
            }

            if ($originalStatus !== $order->status && $order->status !== 'out_for_delivery') {
                $message .= " Tracking is now {$this->formatOrderStatus($order->status)}.";
            }

            $this->createOrderTrackingNotification($order, $message);
        }

        $this->logAction(
            $request,
            'delivery.updated',
            sprintf(
                'Updated delivery for order #%d from %s to %s.',
                $order->id,
                $this->formatDeliveryStatus($originalDeliveryStatus),
                $this->formatDeliveryStatus($order->delivery_status)
            ),
            $order
        );

        return response()->json(['message' => 'Delivery updated successfully.', 'data' => $order->fresh(['user', 'items.product'])]);
    }

    public function loginLogsIndex(Request $request): JsonResponse
    {
        $logs = ActionLog::query()
            ->when($request->string('search')->toString(), function ($query, $search) {
                $query->where(function ($nested) use ($search) {
                    $nested->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('ip_address', 'like', "%{$search}%");
                });
            })
            ->when($request->string('status')->toString(), fn ($query, $role) => $query->where('role', $role))
            ->latest('action_at')
            ->get();

        return response()->json(['data' => $logs]);
    }
}
