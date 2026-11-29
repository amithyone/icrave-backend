<?php

namespace App\Http\Controllers;

use App\Models\UserReward;
use App\Models\Wallet;
use App\Models\WalletTopup;
use App\Models\WalletTransaction;
use App\Services\CheckoutNowService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WalletController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $wallet = $user->getWalletOrCreate();

        $transactions = $wallet->transactions()
            ->with('order')
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        $rewards = $user->rewards()
            ->with('order')
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('wallet.index', compact('wallet', 'transactions', 'rewards'));
    }

    public function transactions()
    {
        $user = Auth::user();
        $wallet = $user->getWalletOrCreate();

        $transactions = $wallet->transactions()
            ->with('order')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('wallet.transactions', compact('wallet', 'transactions'));
    }

    public function rewards()
    {
        $user = Auth::user();
        $wallet = $user->getWalletOrCreate();

        $rewards = $user->rewards()
            ->with('order')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('wallet.rewards', compact('wallet', 'rewards'));
    }

    public function addFunds(Request $request, CheckoutNowService $checkout)
    {
        $request->validate([
            'amount' => 'required|numeric|min:100|max:5000000',
            'payer_name' => 'nullable|string|min:2|max:120',
            'payment_method' => 'required|in:transfer,card',
        ]);

        if ($request->payment_method === 'card') {
            return response()->json([
                'success' => false,
                'message' => 'Card top-up is coming soon. Please use Bank Transfer for instant wallet funding.',
            ], 422);
        }

        $user = Auth::user();
        $wallet = $user->getWalletOrCreate();
        $amount = (float) $request->amount;
        $payerName = trim((string) $request->input('payer_name', '')) ?: null;

        try {
            $data = $checkout->createBankTransfer(
                $amount,
                $payerName,
                $user->email,
                'wallet_topup'
            );

            $amountToPay = (float) ($data['charges']['amount_to_pay'] ?? $data['amount'] ?? $amount);
            $expiresAt = ! empty($data['expires_at']) ? Carbon::parse($data['expires_at']) : now()->addMinutes(30);

            $topup = WalletTopup::updateOrCreate(
                ['transaction_id' => $data['transaction_id']],
                [
                    'user_id' => $user->id,
                    'wallet_id' => $wallet->id,
                    'amount' => $amount,
                    'amount_to_pay' => $amountToPay,
                    'account_number' => $data['account_number'] ?? null,
                    'account_name' => $data['account_name'] ?? null,
                    'bank_name' => $data['bank_name'] ?? null,
                    'payment_method' => 'transfer',
                    'status' => $data['status'] ?? 'pending',
                    'expires_at' => $expiresAt,
                    'meta' => $data,
                ]
            );

            return response()->json([
                'success' => true,
                'pending' => true,
                'message' => 'Transfer to the account below to fund your wallet.',
                'topup' => [
                    'transaction_id' => $topup->transaction_id,
                    'amount' => (float) $topup->amount,
                    'amount_to_pay' => (float) $topup->amount_to_pay,
                    'account_number' => $topup->account_number,
                    'account_name' => $topup->account_name,
                    'bank_name' => $topup->bank_name,
                    'expires_at' => $topup->expires_at?->toIso8601String(),
                    'status' => $topup->status,
                ],
            ]);
        } catch (\Throwable $e) {
            Log::error('Wallet top-up initiation failed', [
                'user_id' => $user->id,
                'amount' => $amount,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage() ?: 'Failed to generate transfer account. Please try again.',
            ], 500);
        }
    }

    public function checkTopupStatus(Request $request, string $transactionId, CheckoutNowService $checkout)
    {
        $topup = WalletTopup::where('transaction_id', $transactionId)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        if ($topup->status === 'approved' && $topup->credited_at) {
            return response()->json([
                'success' => true,
                'status' => 'approved',
                'credited' => true,
                'message' => 'Wallet funded successfully!',
                'new_balance' => $topup->wallet->fresh()->formatted_balance,
            ]);
        }

        $remote = $checkout->getPaymentStatus($transactionId);
        $remoteStatus = strtolower((string) ($remote['status'] ?? 'pending'));

        if (in_array($remoteStatus, ['approved', 'completed', 'paid', 'success'], true)) {
            $credited = $this->creditTopupOnce($topup, $remote);

            return response()->json([
                'success' => true,
                'status' => 'approved',
                'credited' => $credited,
                'message' => 'Payment confirmed! Your wallet has been credited.',
                'new_balance' => $topup->wallet->fresh()->formatted_balance,
            ]);
        }

        if (in_array($remoteStatus, ['expired', 'failed', 'rejected', 'cancelled'], true)) {
            $topup->update(['status' => $remoteStatus]);
        }

        return response()->json([
            'success' => true,
            'status' => $remoteStatus,
            'credited' => false,
            'message' => 'Waiting for bank transfer confirmation...',
        ]);
    }

    public function submitTopupPayerName(Request $request, string $transactionId, CheckoutNowService $checkout)
    {
        $request->validate([
            'payer_name' => 'required|string|min:2|max:120',
        ]);

        $topup = WalletTopup::where('transaction_id', $transactionId)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        if ($topup->status === 'approved' && $topup->credited_at) {
            return response()->json([
                'success' => true,
                'status' => 'approved',
                'credited' => true,
                'message' => 'Wallet already funded!',
                'new_balance' => $topup->wallet->fresh()->formatted_balance,
            ]);
        }

        try {
            $remote = $checkout->updatePayerName($transactionId, trim((string) $request->payer_name));
            $remoteStatus = strtolower((string) ($remote['status'] ?? 'pending'));

            if (in_array($remoteStatus, ['approved', 'completed', 'paid', 'success'], true)) {
                $credited = $this->creditTopupOnce($topup, $remote);

                return response()->json([
                    'success' => true,
                    'status' => 'approved',
                    'credited' => $credited,
                    'message' => 'Payment confirmed! Your wallet has been credited.',
                    'new_balance' => $topup->wallet->fresh()->formatted_balance,
                ]);
            }

            return response()->json([
                'success' => true,
                'status' => $remoteStatus,
                'credited' => false,
                'message' => 'Sender name saved! Checking for your bank transfer...',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage() ?: 'Unable to submit sender name.',
            ], 422);
        }
    }

    public function checkoutWebhook(Request $request, CheckoutNowService $checkout)
    {
        $payload = $request->all();
        $transactionId = $payload['transaction_id']
            ?? $payload['data']['transaction_id']
            ?? null;

        Log::info('CheckoutNow webhook received', [
            'transaction_id' => $transactionId,
            'event' => $payload['event'] ?? null,
            'status' => $payload['status'] ?? $payload['data']['status'] ?? null,
        ]);

        if (! $transactionId) {
            return response()->json(['success' => false, 'message' => 'Missing transaction_id'], 400);
        }

        $topup = WalletTopup::where('transaction_id', $transactionId)->first();
        if (! $topup) {
            return response()->json(['success' => true, 'message' => 'Unknown transaction ignored']);
        }

        // Verify directly with Checkout Now API before crediting
        $remote = $checkout->getPaymentStatus($transactionId);
        $remoteStatus = strtolower((string) ($remote['status'] ?? 'pending'));

        if (in_array($remoteStatus, ['approved', 'completed', 'paid', 'success'], true)) {
            $this->creditTopupOnce($topup, $remote);
        } elseif (in_array($remoteStatus, ['expired', 'failed', 'rejected', 'cancelled'], true)) {
            $topup->update(['status' => $remoteStatus]);
        }

        return response()->json(['success' => true]);
    }

    protected function creditTopupOnce(WalletTopup $topup, array $remote = []): bool
    {
        return DB::transaction(function () use ($topup, $remote) {
            $locked = WalletTopup::whereKey($topup->id)->lockForUpdate()->first();
            if (! $locked || $locked->credited_at !== null) {
                return false;
            }

            $wallet = Wallet::whereKey($locked->wallet_id)->lockForUpdate()->firstOrFail();
            $amountKobo = (int) round(((float) $locked->amount) * 100);

            $wallet->credit(
                $amountKobo,
                'Wallet top-up via Bank Transfer (' . $locked->transaction_id . ')',
                null,
                [
                    'payment_method' => 'transfer',
                    'provider' => 'checkout_now',
                    'transaction_id' => $locked->transaction_id,
                    'bank_name' => $locked->bank_name,
                    'account_number' => $locked->account_number,
                ]
            );

            $locked->update([
                'status' => 'approved',
                'credited_at' => now(),
                'meta' => array_merge($locked->meta ?? [], ['verified' => $remote]),
            ]);

            return true;
        });
    }

    public function info()
    {
        return $this->getWalletInfo();
    }

    public function getWalletInfo()
    {
        if (! Auth::check()) {
            return response()->json([
                'balance' => 0,
                'formatted_balance' => '₦0.00',
                'points' => 0,
                'points_display' => '0 points',
                'authenticated' => false,
            ]);
        }

        $user = Auth::user();
        $wallet = $user->getWalletOrCreate();

        return response()->json([
            'balance' => $wallet->balance,
            'formatted_balance' => $wallet->formatted_balance,
            'points' => $wallet->points ?? 0,
            'points_display' => ($wallet->points ?? 0) . ' points',
            'authenticated' => true,
        ]);
    }
}
