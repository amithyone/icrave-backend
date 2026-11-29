<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WalletTopup extends Model
{
    protected $fillable = [
        'user_id',
        'wallet_id',
        'transaction_id',
        'amount',
        'amount_to_pay',
        'account_number',
        'account_name',
        'bank_name',
        'payment_method',
        'status',
        'expires_at',
        'credited_at',
        'meta',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'amount_to_pay' => 'decimal:2',
        'expires_at' => 'datetime',
        'credited_at' => 'datetime',
        'meta' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function wallet()
    {
        return $this->belongsTo(Wallet::class);
    }
}
