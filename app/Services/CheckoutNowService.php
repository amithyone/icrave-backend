<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CheckoutNowService
{
    protected string $baseUrl;
    protected string $apiKey;
    protected ?int $websiteId;
    protected string $webhookUrl;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('services.checkout.base_url', 'https://check-outnow.com'), '/');
        $this->apiKey = (string) config('services.checkout.api_key', '');
        $websiteId = config('services.checkout.website_id');
        $this->websiteId = $websiteId ? (int) $websiteId : null;
        $this->webhookUrl = (string) config('services.checkout.webhook_url', url('/api/webhooks/checkout'));
    }

    public function createBankTransfer(float $amount, ?string $payerName = null, ?string $email = null, string $service = 'wallet_topup'): array
    {
        $customerEmail = trim((string) $email);
        if ($customerEmail === '' || ! filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
            $customerEmail = 'orders@icrave.com';
        }

        $cleanPayerName = trim((string) $payerName);
        $payload = array_filter([
            'amount' => $amount,
            'payer_name' => $cleanPayerName !== '' ? $cleanPayerName : null,
            'allow_deferred_payer_name' => $cleanPayerName === '' ? true : null,
            'email' => $customerEmail,
            'business_website_id' => $this->websiteId,
            'webhook_url' => $this->webhookUrl,
            'service' => $service,
            'payment_method' => 'bank_transfer',
        ], static fn ($v) => $v !== null && $v !== '');

        $response = Http::withHeaders([
            'X-API-Key' => $this->apiKey,
            'Accept' => 'application/json',
        ])->timeout(30)->post($this->baseUrl . '/api/v1/payment-request', $payload);

        $json = $response->json() ?? [];

        if (! $response->successful() || empty($json['success'])) {
            Log::error('CheckoutNow createBankTransfer failed', [
                'status' => $response->status(),
                'body' => $json,
            ]);
            throw new \RuntimeException($json['message'] ?? 'Unable to generate bank transfer account. Please try again.');
        }

        return $json['data'] ?? [];
    }

    public function updatePayerName(string $transactionId, string $payerName): array
    {
        $response = Http::withHeaders([
            'X-API-Key' => $this->apiKey,
            'Accept' => 'application/json',
        ])->timeout(30)->patch($this->baseUrl . '/api/v1/payment/' . urlencode($transactionId) . '/payer-name', [
            'payer_name' => trim($payerName),
        ]);

        $json = $response->json() ?? [];

        if (! $response->successful() || empty($json['success'])) {
            Log::error('CheckoutNow updatePayerName failed', [
                'transaction_id' => $transactionId,
                'status' => $response->status(),
                'body' => $json,
            ]);
            throw new \RuntimeException($json['message'] ?? 'Unable to submit sender name. Please try again.');
        }

        return $json['data'] ?? [];
    }

    public function getPaymentStatus(string $transactionId): array
    {
        $response = Http::withHeaders([
            'X-API-Key' => $this->apiKey,
            'Accept' => 'application/json',
        ])->timeout(20)->get($this->baseUrl . '/api/v1/payment/' . urlencode($transactionId));

        $json = $response->json() ?? [];

        if (! $response->successful() || empty($json['success'])) {
            Log::warning('CheckoutNow getPaymentStatus failed', [
                'transaction_id' => $transactionId,
                'status' => $response->status(),
                'body' => $json,
            ]);
            return ['status' => 'pending'];
        }

        return $json['data'] ?? ['status' => 'pending'];
    }
}
