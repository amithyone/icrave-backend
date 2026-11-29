<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BankTransferPayment;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Restaurant;
use App\Models\User;
use App\Models\WalletTopup;
use App\Services\CheckoutNowService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class StorefrontApiController extends Controller
{
    protected function resolveUser(Request $request): ?User
    {
        $header = (string) $request->header('Authorization', '');
        if (! str_starts_with($header, 'Bearer ')) {
            return null;
        }

        $plain = trim(substr($header, 7));
        if ($plain === '') {
            return null;
        }

        $hash = hash('sha256', $plain);
        $record = DB::table('storefront_tokens')
            ->where('token_hash', $hash)
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->first();

        if (! $record) {
            return null;
        }

        DB::table('storefront_tokens')
            ->where('id', $record->id)
            ->update(['last_used_at' => now()]);

        return User::find($record->user_id);
    }

    protected function issueToken(User $user, string $name = 'icrave-web'): string
    {
        $plain = Str::random(60);
        DB::table('storefront_tokens')->insert([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $plain),
            'name' => $name,
            'expires_at' => now()->addDays(60),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $plain;
    }

    protected function formatUser(User $user): array
    {
        $wallet = $user->getWalletOrCreate();

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone_number' => $user->phone_number,
            'default_address' => $user->default_address,
            'wallet_balance' => (float) $wallet->balance,
            'wallet_formatted' => $wallet->formatted_balance,
            'wallet_points' => (int) ($wallet->points ?? 0),
        ];
    }

    protected function getPrimaryRestaurant(): Restaurant
    {
        return Restaurant::where('slug', config('restaurant.slug', 'icrave'))
            ->orWhere('is_active', true)
            ->orderByRaw("CASE WHEN slug = ? THEN 0 ELSE 1 END", [config('restaurant.slug', 'icrave')])
            ->firstOrFail();
    }

    public function bootstrap(Request $request)
    {
        $restaurant = $this->getPrimaryRestaurant();
        $user = $this->resolveUser($request);

        $categories = $restaurant->categories()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
                'description' => $c->description,
            ])
            ->values();

        $items = $restaurant->menuItems()
            ->with('category')
            ->where('is_available', true)
            ->orderBy('category_id')
            ->orderBy('name')
            ->get()
            ->map(fn (MenuItem $item) => [
                'id' => $item->id,
                'category_id' => $item->category_id,
                'category_name' => $item->category?->name ?? 'Menu',
                'name' => $item->name,
                'description' => $item->description,
                'price' => (float) $item->price,
                'image_url' => $item->image_url,
                'is_available' => (bool) $item->is_available,
                'is_featured' => (bool) ($item->is_featured ?? false),
                'preparation_time' => $item->preparation_time ?? '15-25 mins',
                'ingredients' => $item->ingredients,
                'allergens' => $item->allergens,
            ])
            ->values();

        $stories = method_exists($restaurant, 'stories')
            ? $restaurant->stories()->active()->ordered()->get()->map(fn ($s) => [
                'id' => $s->id,
                'title' => $s->title,
                'subtitle' => $s->subtitle,
                'type' => $s->type,
                'emoji' => $s->emoji,
                'content' => $s->content ?? $s->description ?? '',
                'color_gradient' => $s->color_gradient ?? 'orange',
            ])->values()
            : collect();

        return response()->json([
            'success' => true,
            'restaurant' => [
                'id' => $restaurant->id,
                'name' => $restaurant->name,
                'slug' => $restaurant->slug,
                'description' => $restaurant->description,
                'address' => $restaurant->address ?: 'AMAC, Abuja',
                'phone_number' => $restaurant->phone_number,
                'whatsapp_number' => $restaurant->whatsapp_number,
                'logo_url' => $restaurant->logo_url,
                'currency' => $restaurant->currency ?? '₦',
                'delivery_fee' => (float) ($restaurant->delivery_fee ?? 500),
                'is_open' => true,
            ],
            'categories' => $categories,
            'menu_items' => $items,
            'stories' => $stories,
            'user' => $user ? $this->formatUser($user) : null,
        ]);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', strtolower(trim($data['email'])))->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid email or password.',
            ], 422);
        }

        $token = $this->issueToken($user);

        return response()->json([
            'success' => true,
            'token' => $token,
            'user' => $this->formatUser($user),
        ]);
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|min:2|max:120',
            'email' => 'required|email|unique:users,email',
            'phone_number' => 'nullable|string|max:30',
            'password' => 'required|string|min:6',
        ]);

        $user = User::create([
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'phone_number' => $data['phone_number'] ?? null,
            'password' => Hash::make($data['password']),
            'email_verified_at' => now(),
        ]);

        $user->getWalletOrCreate();
        $token = $this->issueToken($user);

        return response()->json([
            'success' => true,
            'token' => $token,
            'user' => $this->formatUser($user),
        ], 201);
    }

    public function logout(Request $request)
    {
        $header = (string) $request->header('Authorization', '');
        if (str_starts_with($header, 'Bearer ')) {
            $hash = hash('sha256', trim(substr($header, 7)));
            DB::table('storefront_tokens')->where('token_hash', $hash)->delete();
        }

        return response()->json(['success' => true]);
    }

    public function me(Request $request)
    {
        $user = $this->resolveUser($request);
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        return response()->json([
            'success' => true,
            'user' => $this->formatUser($user),
        ]);
    }

    public function updateProfile(Request $request)
    {
        $user = $this->resolveUser($request);
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $data = $request->validate([
            'name' => 'required|string|min:2|max:120',
            'phone_number' => 'nullable|string|max:30',
            'default_address' => 'nullable|string|max:255',
        ]);

        $user->update($data);

        return response()->json([
            'success' => true,
            'user' => $this->formatUser($user->fresh()),
        ]);
    }

    public function createOrder(Request $request, CheckoutNowService $checkout)
    {
        $data = $request->validate([
            'order_type' => 'required|in:delivery,restaurant,pickup',
            'payment_method' => 'required|in:transfer,wallet',
            'customer_name' => 'required|string|min:2|max:120',
            'phone_number' => 'required|string|min:7|max:30',
            'email' => 'nullable|email',
            'delivery_address' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:500',
            'items' => 'required|array|min:1',
            'items.*.menu_item_id' => 'required|integer|exists:menu_items,id',
            'items.*.quantity' => 'required|integer|min:1|max:50',
        ]);

        $restaurant = $this->getPrimaryRestaurant();
        $user = $this->resolveUser($request);

        if ($data['payment_method'] === 'wallet' && ! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Please sign in to pay with your wallet.',
            ], 401);
        }

        if ($data['order_type'] === 'delivery' && empty(trim((string) ($data['delivery_address'] ?? '')))) {
            return response()->json([
                'success' => false,
                'message' => 'Please enter your delivery street address in AMAC, Abuja.',
            ], 422);
        }

        $menuItemsById = MenuItem::whereIn('id', collect($data['items'])->pluck('menu_item_id'))
            ->get()
            ->keyBy('id');

        $subtotal = 0;
        $orderLines = [];
        foreach ($data['items'] as $line) {
            $mi = $menuItemsById->get($line['menu_item_id']);
            if (! $mi || ! $mi->is_available) {
                return response()->json([
                    'success' => false,
                    'message' => 'One of the selected items is currently unavailable.',
                ], 422);
            }
            $qty = (int) $line['quantity'];
            $lineTotal = (float) $mi->price * $qty;
            $subtotal += $lineTotal;
            $orderLines[] = [
                'menu_item' => $mi,
                'quantity' => $qty,
                'unit_price' => (float) $mi->price,
                'total_price' => $lineTotal,
            ];
        }

        $deliveryFee = $data['order_type'] === 'delivery' ? (float) ($restaurant->delivery_fee ?? 500) : 0.0;
        $totalAmount = $subtotal + $deliveryFee;

        if ($data['payment_method'] === 'wallet') {
            $wallet = $user->getWalletOrCreate();
            if ((float) $wallet->balance < $totalAmount) {
                return response()->json([
                    'success' => false,
                    'message' => 'Insufficient wallet balance. Please top up your wallet or pay via Bank Transfer.',
                ], 422);
            }
        }

        $order = DB::transaction(function () use ($data, $restaurant, $user, $orderLines, $subtotal, $deliveryFee, $totalAmount) {
            $orderNumber = 'ICR-' . strtoupper(Str::random(8));
            $address = $data['order_type'] === 'delivery'
                ? trim($data['delivery_address']) . ', AMAC, Abuja'
                : 'Grab & Go — I Crave';

            $isWallet = $data['payment_method'] === 'wallet';

            $order = Order::create([
                'restaurant_id' => $restaurant->id,
                'user_id' => $user?->id,
                'order_number' => $orderNumber,
                'customer_name' => trim($data['customer_name']),
                'phone_number' => trim($data['phone_number']),
                'delivery_address' => $address,
                'subtotal' => $subtotal,
                'delivery_fee' => $deliveryFee,
                'total_amount' => $totalAmount,
                'status' => $isWallet ? 'confirmed' : 'pending',
                'notes' => $data['notes'] ?? null,
                'order_type' => $data['order_type'] === 'delivery' ? 'delivery' : 'pickup',
                'payment_method' => $data['payment_method'],
                'payment_status' => $isWallet ? 'completed' : 'pending',
                'paid_at' => $isWallet ? now() : null,
            ]);

            foreach ($orderLines as $line) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'menu_item_id' => $line['menu_item']->id,
                    'item_name' => $line['menu_item']->name,
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'total_price' => $line['total_price'],
                ]);
            }

            if ($isWallet && $user) {
                $wallet = $user->getWalletOrCreate();
                $wallet->debit($totalAmount, "Order #{$order->order_number}", $order->id);
            }

            return $order;
        });

        $bankTransferPayload = null;

        if ($data['payment_method'] === 'transfer') {
            $customerEmail = $data['email'] ?? $user?->email ?? 'orders@icrave.com';
            $transfer = $checkout->createBankTransfer(
                amount: $totalAmount,
                payerName: null,
                email: $customerEmail,
                service: 'order_' . $order->order_number,
            );

            $payment = BankTransferPayment::create([
                'order_id' => $order->id,
                'user_id' => $user?->id,
                'restaurant_id' => $restaurant->id,
                'payment_reference' => $transfer['transaction_id'],
                'amount' => $totalAmount,
                'amount_paid' => 0,
                'amount_remaining' => $totalAmount,
                'virtual_account_number' => $transfer['account_number'],
                'bank_name' => $transfer['bank_name'],
                'account_name' => $transfer['account_name'],
                'status' => 'pending',
                'expires_at' => ! empty($transfer['expires_at'])
                    ? Carbon::parse($transfer['expires_at'])
                    : now()->addMinutes(30),
                'gateway_response' => $transfer['raw'] ?? [],
                'reward_points_rate' => 1,
                'reward_points_threshold' => 100,
                'service_charge_rate' => 0,
                'service_charge_amount' => 0,
            ]);

            $bankTransferPayload = $this->formatBankTransfer($payment);
        }

        $order->load(['orderItems.menuItem', 'bankTransferPayment']);

        return response()->json([
            'success' => true,
            'order' => $this->formatOrder($order),
            'bank_transfer' => $bankTransferPayload,
            'user' => $user ? $this->formatUser($user->fresh()) : null,
        ], 201);
    }

    public function orders(Request $request)
    {
        $user = $this->resolveUser($request);
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $orders = Order::where('user_id', $user->id)
            ->with(['orderItems.menuItem', 'bankTransferPayment'])
            ->latest()
            ->limit(30)
            ->get()
            ->map(fn (Order $o) => $this->formatOrder($o))
            ->values();

        return response()->json([
            'success' => true,
            'orders' => $orders,
        ]);
    }

    public function showOrder(Request $request, string $orderNumber)
    {
        $order = Order::where('order_number', $orderNumber)
            ->orWhere('id', is_numeric($orderNumber) ? (int) $orderNumber : 0)
            ->with(['orderItems.menuItem', 'bankTransferPayment'])
            ->firstOrFail();

        return response()->json([
            'success' => true,
            'order' => $this->formatOrder($order),
        ]);
    }

    public function submitOrderPayerName(Request $request, int $paymentId, CheckoutNowService $checkout)
    {
        $request->validate([
            'payer_name' => 'required|string|min:2|max:120',
        ]);

        $payment = BankTransferPayment::with('order')->findOrFail($paymentId);
        $remote = $checkout->updatePayerName($payment->payment_reference, trim((string) $request->payer_name));
        $remoteStatus = strtolower((string) ($remote['status'] ?? 'pending'));

        if (in_array($remoteStatus, ['approved', 'completed', 'paid', 'success'], true)) {
            $this->markOrderPaymentPaid($payment, $remote);

            return response()->json([
                'success' => true,
                'status' => 'completed',
                'paid' => true,
                'message' => 'Payment confirmed! Your order is now being prepared.',
            ]);
        }

        return response()->json([
            'success' => true,
            'status' => $remoteStatus,
            'paid' => false,
            'message' => 'Sender name saved! Checking for your bank transfer...',
        ]);
    }

    public function orderPaymentStatus(Request $request, int $paymentId, CheckoutNowService $checkout)
    {
        $payment = BankTransferPayment::with('order')->findOrFail($paymentId);

        if ($payment->status === 'completed') {
            return response()->json([
                'success' => true,
                'status' => 'completed',
                'paid' => true,
            ]);
        }

        try {
            $remote = $checkout->getPaymentStatus($payment->payment_reference);
            $remoteStatus = strtolower((string) ($remote['status'] ?? 'pending'));
            if (in_array($remoteStatus, ['approved', 'completed', 'paid', 'success'], true)) {
                $this->markOrderPaymentPaid($payment, $remote);

                return response()->json([
                    'success' => true,
                    'status' => 'completed',
                    'paid' => true,
                ]);
            }
        } catch (\Throwable $e) {
            // Fall back to local status
        }

        return response()->json([
            'success' => true,
            'status' => $payment->status,
            'paid' => false,
        ]);
    }

    public function regenerateOrderAccount(Request $request, string $orderNumber, CheckoutNowService $checkout)
    {
        $order = Order::where('order_number', $orderNumber)
            ->orWhere('id', is_numeric($orderNumber) ? (int) $orderNumber : 0)
            ->with('bankTransferPayment')
            ->firstOrFail();

        $user = $this->resolveUser($request);
        $email = $user?->email ?? 'orders@icrave.com';

        $transfer = $checkout->createBankTransfer(
            amount: (float) $order->total_amount,
            payerName: null,
            email: $email,
            service: 'order_' . $order->order_number,
        );

        $payment = $order->bankTransferPayment;
        $attrs = [
            'payment_reference' => $transfer['transaction_id'],
            'amount' => (float) $order->total_amount,
            'amount_paid' => 0,
            'amount_remaining' => (float) $order->total_amount,
            'virtual_account_number' => $transfer['account_number'],
            'bank_name' => $transfer['bank_name'],
            'account_name' => $transfer['account_name'],
            'status' => 'pending',
            'expires_at' => ! empty($transfer['expires_at'])
                ? Carbon::parse($transfer['expires_at'])
                : now()->addMinutes(30),
            'gateway_response' => $transfer['raw'] ?? [],
        ];

        if ($payment) {
            $payment->update($attrs);
        } else {
            $payment = BankTransferPayment::create(array_merge($attrs, [
                'order_id' => $order->id,
                'user_id' => $order->user_id,
                'restaurant_id' => $order->restaurant_id,
            ]));
        }

        return response()->json([
            'success' => true,
            'bank_transfer' => $this->formatBankTransfer($payment->fresh()),
        ]);
    }

    public function wallet(Request $request)
    {
        $user = $this->resolveUser($request);
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $wallet = $user->getWalletOrCreate();
        $transactions = $wallet->transactions()
            ->latest()
            ->limit(25)
            ->get()
            ->map(fn ($t) => [
                'id' => $t->id,
                'type' => $t->type,
                'amount' => (float) $t->amount,
                'description' => $t->description,
                'status' => $t->status ?? 'completed',
                'created_at' => optional($t->created_at)->toISOString(),
            ])
            ->values();

        return response()->json([
            'success' => true,
            'wallet' => [
                'balance' => (float) $wallet->balance,
                'formatted_balance' => $wallet->formatted_balance,
                'points' => (int) ($wallet->points ?? 0),
            ],
            'transactions' => $transactions,
        ]);
    }

    public function initWalletTopup(Request $request, CheckoutNowService $checkout)
    {
        $user = $this->resolveUser($request);
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $data = $request->validate([
            'amount' => 'required|numeric|min:500|max:1000000',
        ]);

        $wallet = $user->getWalletOrCreate();
        $transfer = $checkout->createBankTransfer(
            amount: (float) $data['amount'],
            payerName: null,
            email: $user->email,
            service: 'wallet_topup',
        );

        $topup = WalletTopup::create([
            'user_id' => $user->id,
            'wallet_id' => $wallet->id,
            'transaction_id' => $transfer['transaction_id'],
            'amount' => (float) $data['amount'],
            'amount_to_pay' => (float) ($transfer['amount'] ?? $data['amount']),
            'account_number' => $transfer['account_number'],
            'bank_name' => $transfer['bank_name'],
            'account_name' => $transfer['account_name'],
            'status' => 'pending',
            'expires_at' => ! empty($transfer['expires_at'])
                ? Carbon::parse($transfer['expires_at'])
                : now()->addMinutes(30),
            'meta' => $transfer['raw'] ?? [],
        ]);

        return response()->json([
            'success' => true,
            'topup' => [
                'transaction_id' => $topup->transaction_id,
                'amount' => (float) $topup->amount,
                'account_number' => $topup->account_number,
                'bank_name' => $topup->bank_name,
                'account_name' => $topup->account_name,
                'expires_at' => optional($topup->expires_at)->toISOString(),
            ],
        ]);
    }

    public function submitWalletPayerName(Request $request, string $transactionId, CheckoutNowService $checkout)
    {
        $user = $this->resolveUser($request);
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $request->validate([
            'payer_name' => 'required|string|min:2|max:120',
        ]);

        $topup = WalletTopup::where('transaction_id', $transactionId)
            ->where('user_id', $user->id)
            ->firstOrFail();

        if ($topup->status === 'approved' && $topup->credited_at) {
            return response()->json([
                'success' => true,
                'status' => 'approved',
                'credited' => true,
                'message' => 'Wallet already funded!',
                'user' => $this->formatUser($user->fresh()),
            ]);
        }

        $remote = $checkout->updatePayerName($transactionId, trim((string) $request->payer_name));
        $remoteStatus = strtolower((string) ($remote['status'] ?? 'pending'));

        if (in_array($remoteStatus, ['approved', 'completed', 'paid', 'success'], true)) {
            $this->creditTopupOnce($topup, $remote);

            return response()->json([
                'success' => true,
                'status' => 'approved',
                'credited' => true,
                'message' => 'Payment confirmed! Your wallet has been credited.',
                'user' => $this->formatUser($user->fresh()),
            ]);
        }

        return response()->json([
            'success' => true,
            'status' => $remoteStatus,
            'credited' => false,
            'message' => 'Sender name saved! Checking for your bank transfer...',
        ]);
    }

    public function walletTopupStatus(Request $request, string $transactionId, CheckoutNowService $checkout)
    {
        $user = $this->resolveUser($request);
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $topup = WalletTopup::where('transaction_id', $transactionId)
            ->where('user_id', $user->id)
            ->firstOrFail();

        if ($topup->status === 'approved' && $topup->credited_at) {
            return response()->json([
                'success' => true,
                'status' => 'approved',
                'credited' => true,
                'user' => $this->formatUser($user->fresh()),
            ]);
        }

        try {
            $remote = $checkout->getPaymentStatus($transactionId);
            $remoteStatus = strtolower((string) ($remote['status'] ?? 'pending'));
            if (in_array($remoteStatus, ['approved', 'completed', 'paid', 'success'], true)) {
                $this->creditTopupOnce($topup, $remote);

                return response()->json([
                    'success' => true,
                    'status' => 'approved',
                    'credited' => true,
                    'user' => $this->formatUser($user->fresh()),
                ]);
            }
        } catch (\Throwable $e) {
            // keep pending
        }

        return response()->json([
            'success' => true,
            'status' => $topup->status,
            'credited' => false,
        ]);
    }

    protected function markOrderPaymentPaid(BankTransferPayment $payment, array $remote = []): void
    {
        DB::transaction(function () use ($payment, $remote) {
            $locked = BankTransferPayment::whereKey($payment->id)->lockForUpdate()->first();
            if (! $locked || $locked->status === 'completed') {
                return;
            }

            $locked->update([
                'status' => 'completed',
                'amount_paid' => $locked->amount,
                'amount_remaining' => 0,
                'paid_at' => now(),
                'gateway_response' => array_merge($locked->gateway_response ?? [], ['verified' => $remote]),
            ]);

            if ($locked->order) {
                $locked->order->update([
                    'payment_status' => 'completed',
                    'status' => $locked->order->status === 'pending' ? 'confirmed' : $locked->order->status,
                    'paid_at' => now(),
                ]);
            }
        });
    }

    protected function creditTopupOnce(WalletTopup $topup, array $remote = []): bool
    {
        return DB::transaction(function () use ($topup, $remote) {
            $locked = WalletTopup::whereKey($topup->id)->lockForUpdate()->first();
            if (! $locked || $locked->credited_at) {
                return false;
            }

            $wallet = $locked->wallet()->lockForUpdate()->first();
            $wallet->credit(
                (float) $locked->amount,
                'Wallet Top-Up via Bank Transfer (' . $locked->transaction_id . ')'
            );

            $locked->update([
                'status' => 'approved',
                'credited_at' => now(),
                'meta' => array_merge($locked->meta ?? [], ['verified' => $remote]),
            ]);

            return true;
        });
    }

    protected function formatBankTransfer(?BankTransferPayment $p): ?array
    {
        if (! $p) {
            return null;
        }

        return [
            'id' => $p->id,
            'payment_reference' => $p->payment_reference,
            'amount' => (float) $p->amount,
            'virtual_account_number' => $p->virtual_account_number,
            'bank_name' => $p->bank_name,
            'account_name' => $p->account_name,
            'status' => $p->status,
            'is_expired' => $p->expires_at ? $p->expires_at->isPast() : false,
            'expires_at' => optional($p->expires_at)->toISOString(),
        ];
    }

    protected function formatOrder(Order $o): array
    {
        return [
            'id' => $o->id,
            'order_number' => $o->order_number,
            'customer_name' => $o->customer_name,
            'phone_number' => $o->phone_number,
            'delivery_address' => $o->delivery_address,
            'order_type' => $o->order_type,
            'payment_method' => $o->payment_method,
            'payment_status' => $o->payment_status,
            'status' => $o->status,
            'subtotal' => (float) $o->subtotal,
            'delivery_fee' => (float) $o->delivery_fee,
            'total_amount' => (float) $o->total_amount,
            'notes' => $o->notes,
            'prep_minutes' => $o->prep_minutes ? (int) $o->prep_minutes : null,
            'ready_at' => $o->ready_at ? Carbon::parse($o->ready_at)->toISOString() : null,
            'created_at' => optional($o->created_at)->toISOString(),
            'items' => $o->orderItems->map(fn ($item) => [
                'id' => $item->id,
                'menu_item_id' => $item->menu_item_id,
                'name' => $item->item_name ?? $item->menuItem?->name ?? 'Item',
                'quantity' => (int) $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'total_price' => (float) $item->total_price,
                'image_url' => $item->menuItem?->image_url,
            ])->values(),
            'bank_transfer' => $this->formatBankTransfer($o->bankTransferPayment),
        ];
    }
}
