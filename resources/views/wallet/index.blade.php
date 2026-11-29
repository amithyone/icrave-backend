@extends('layouts.app')

@section('title', 'My Wallet - Abuja Eat')

@section('content')
<div class="container mx-auto px-4 py-6 max-w-md bg-white dark:bg-gray-900 min-h-screen">
    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
        <div class="flex items-center gap-3">
            @php
                // Determine the current restaurant context
                $currentRestaurant = null;
                
                // Check if we're on a restaurant-specific page
                if (isset($restaurant)) {
                    $currentRestaurant = $restaurant;
                } elseif (request()->routeIs('menu.index') && request()->segment(2)) {
                    // We're on a restaurant-specific menu page
                    $currentRestaurant = \App\Models\Restaurant::where('slug', request()->segment(2))->first();
                } elseif (session('qr_restaurant_id')) {
                    // We're in a QR code context
                    $currentRestaurant = \App\Models\Restaurant::find(session('qr_restaurant_id'));
                }
                
                // Determine menu URL
                if ($currentRestaurant) {
                    $menuUrl = route('menu.restaurant', $currentRestaurant->slug);
                } else {
                    $menuUrl = route('menu.index');
                }
            @endphp
            <a href="{{ $menuUrl }}" class="text-gray-600 dark:text-gray-300">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
            </a>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">My Wallet</h1>
        </div>
        <button id="darkModeToggle" class="p-2 rounded-full bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300">
            <i class="fas fa-sun"></i>
        </button>
    </div>

    <!-- Success Message -->
    @if(session('success'))
        <div class="mb-6 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
            {{ session('success') }}
        </div>
    @endif

    <!-- Email Verification Notice -->
    @if(!Auth::user()->hasVerifiedEmail())
        <div class="mb-6 bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded">
            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-triangle mr-2"></i>
                    <span>Please verify your email address to access wallet features.</span>
                </div>
                <a href="{{ route('verification.notice') }}" class="text-yellow-800 hover:text-yellow-900 font-medium">
                    Verify Now
                </a>
            </div>
        </div>
    @endif

    <!-- Wallet Balance Card -->
    <div class="bg-gradient-to-br from-orange-500 to-orange-600 rounded-xl p-6 mb-6 text-white">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-semibold text-white">Wallet Balance</h2>
            <i class="fas fa-wallet text-2xl opacity-80 text-white"></i>
        </div>
        <div class="text-3xl font-bold mb-2 text-white">{{ $wallet->formatted_balance }}</div>
        <div class="text-orange-100 text-sm">{{ $wallet->points_display }}</div>
    </div>

    <!-- Quick Actions -->
    <div class="grid grid-cols-2 gap-4 mb-6">
        <button onclick="showAddFundsModal()" class="bg-orange-500 text-white py-3 px-4 rounded-lg font-semibold hover:bg-orange-600 transition">
            <i class="fas fa-plus mr-2"></i>Add Funds
        </button>
        <a href="{{ route('wallet.transactions') }}" class="bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 py-3 px-4 rounded-lg font-semibold hover:bg-gray-200 dark:hover:bg-gray-700 transition text-center">
            <i class="fas fa-history mr-2"></i>History
        </a>
    </div>

    <!-- Reward Info -->
    <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-4 mb-6">
        <h3 class="text-lg font-semibold text-blue-800 dark:text-white mb-2">🎁 Reward Points</h3>
        <div class="text-blue-700 dark:text-white text-sm space-y-1">
            <p>• Earn 1 point for every ₦100 spent</p>
            <p>• Only available with bank transfer payments</p>
            <p>• Points expire after 6 months</p>
            <p>• Use points for future discounts</p>
        </div>
    </div>

    <!-- Recent Transactions -->
    <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 mb-6">
        <div class="p-4 border-b border-gray-200 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Recent Transactions</h3>
        </div>
        <div class="divide-y divide-gray-200 dark:divide-gray-700">
            @forelse($transactions->take(5) as $transaction)
            <div class="p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="font-medium text-gray-900 dark:text-white">{{ $transaction->description }}</p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ $transaction->created_at->format('M d, Y H:i') }}</p>
                        @if($transaction->points_earned > 0)
                        <p class="text-xs text-green-600 dark:text-green-400">+{{ $transaction->points_earned }} points</p>
                        @endif
                    </div>
                    <div class="text-right">
                        <p class="font-semibold {{ $transaction->type === 'credit' ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                            {{ $transaction->formatted_amount }}
                        </p>
                        <span class="inline-block px-2 py-1 text-xs rounded-full {{ $transaction->type_badge }}">
                            {{ ucfirst($transaction->type) }}
                        </span>
                    </div>
                </div>
            </div>
            @empty
            <div class="p-4 text-center text-gray-500 dark:text-gray-400">
                <i class="fas fa-inbox text-2xl mb-2"></i>
                <p>No transactions yet</p>
            </div>
            @endforelse
        </div>
        @if($transactions->count() > 5)
        <div class="p-4 border-t border-gray-200 dark:border-gray-700">
            <a href="{{ route('wallet.transactions') }}" class="text-orange-500 hover:text-orange-600 text-sm font-medium">
                View all transactions →
            </a>
        </div>
        @endif
    </div>

    <!-- Recent Rewards -->
    <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 mb-20">
        <div class="p-4 border-b border-gray-200 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Recent Rewards</h3>
        </div>
        <div class="divide-y divide-gray-200 dark:divide-gray-700">
            @forelse($rewards->take(5) as $reward)
            <div class="p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="font-medium text-gray-900 dark:text-white">Order #{{ $reward->order_id }}</p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ $reward->created_at->format('M d, Y H:i') }}</p>
                        <p class="text-sm text-gray-600 dark:text-gray-400">{{ $reward->formatted_order_amount }}</p>
                    </div>
                    <div class="text-right">
                        <p class="font-semibold text-green-600 dark:text-green-400">+{{ $reward->points_earned }} points</p>
                        <span class="inline-block px-2 py-1 text-xs rounded-full {{ $reward->status_badge }}">
                            {{ ucfirst($reward->status) }}
                        </span>
                    </div>
                </div>
            </div>
            @empty
            <div class="p-4 text-center text-gray-500 dark:text-gray-400">
                <i class="fas fa-gift text-2xl mb-2"></i>
                <p>No rewards yet</p>
                <p class="text-xs mt-1">Pay with bank transfer to earn points!</p>
            </div>
            @endforelse
        </div>
        @if($rewards->count() > 5)
        <div class="p-4 border-t border-gray-200 dark:border-gray-700">
            <a href="{{ route('wallet.rewards') }}" class="text-orange-500 hover:text-orange-600 text-sm font-medium">
                View all rewards →
            </a>
        </div>
        @endif
    </div>

    <!-- Add Funds Modal -->
    <div id="addFundsModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4 hidden">
        <div class="bg-white dark:bg-gray-800 rounded-2xl p-6 w-full max-w-md">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-bold text-gray-900 dark:text-white">Add Funds</h2>
                <button onclick="closeAddFundsModal()" class="text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <form id="addFundsForm" class="space-y-4">
                <div>
                    <label for="amount" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Amount (₦)</label>
                    <input type="number" id="amount" name="amount" min="100" step="100" required
                           class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent dark:bg-gray-700 dark:text-white"
                           placeholder="Enter amount">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Payment Method</label>
                    <div class="space-y-2">
                        <label class="flex items-center">
                            <input type="radio" name="payment_method" value="transfer" class="mr-2 text-orange-500" checked>
                            <span class="text-gray-700 dark:text-gray-300">Bank Transfer (Instant via Checkout Now)</span>
                        </label>
                    </div>
                </div>
                <div id="addFundsError" class="hidden text-sm text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg p-3"></div>
                <button type="submit" id="addFundsSubmitBtn" class="w-full bg-orange-500 text-white py-3 rounded-lg font-semibold hover:bg-orange-600 transition">
                    Generate Transfer Account
                </button>
            </form>

            <!-- Bank Transfer Virtual Account Step -->
            <div id="transferDetailsBox" class="hidden space-y-4">
                <div class="bg-orange-50 dark:bg-orange-900/20 border border-orange-200 dark:border-orange-700 rounded-xl p-4 space-y-3">
                    <div class="text-center">
                        <p class="text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400">Transfer Exact Amount</p>
                        <p id="vaAmount" class="text-2xl font-bold text-orange-600 dark:text-orange-400">₦0</p>
                    </div>
                    <div class="border-t border-orange-200 dark:border-orange-700 pt-3 space-y-2 text-sm">
                        <div class="flex justify-between items-center">
                            <span class="text-gray-500 dark:text-gray-400">Bank Name</span>
                            <span id="vaBankName" class="font-semibold text-gray-900 dark:text-white">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-500 dark:text-gray-400">Account Number</span>
                            <div class="flex items-center gap-2">
                                <span id="vaAccountNumber" class="font-mono text-base font-bold text-gray-900 dark:text-white">-</span>
                                <button type="button" onclick="copyVaAccount()" class="px-2 py-1 text-xs bg-orange-500 text-white rounded hover:bg-orange-600">
                                    <i class="fas fa-copy mr-1"></i>Copy
                                </button>
                            </div>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-500 dark:text-gray-400">Account Name</span>
                            <span id="vaAccountName" class="font-semibold text-gray-900 dark:text-white text-right">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-500 dark:text-gray-400">Reference</span>
                            <span id="vaReference" class="font-mono text-xs text-gray-600 dark:text-gray-300">-</span>
                        </div>
                    </div>
                </div>

                <div id="vaStatusBanner" class="flex items-center justify-center gap-2 text-sm text-gray-600 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-lg p-3">
                    <i class="fas fa-spinner fa-spin text-orange-500"></i>
                    <span>Waiting for bank transfer confirmation...</span>
                </div>

                <button type="button" id="iHavePaidBtn" onclick="showTopupSenderPrompt()" class="w-full bg-green-600 text-white py-3 rounded-lg font-semibold hover:bg-green-700 transition">
                    <i class="fas fa-check-circle mr-1"></i>I Have Paid
                </button>

                <!-- Deferred Sender Name Prompt (shown after clicking I Have Paid) -->
                <div id="topupSenderPrompt" class="hidden space-y-3 bg-gray-50 dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-xl p-4">
                    <div>
                        <label for="topupDeferredPayerName" class="block text-sm font-medium text-gray-800 dark:text-gray-200 mb-1">
                            Sender's Name (as in your bank) *
                        </label>
                        <input type="text" id="topupDeferredPayerName" value="{{ Auth::user()->name }}"
                               class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-green-500 dark:bg-gray-800 dark:text-white text-sm"
                               placeholder="Enter exact name on the bank account you paid from">
                    </div>
                    <button type="button" id="confirmTopupPayerBtn" onclick="submitTopupPayerName()" class="w-full bg-green-600 text-white py-2.5 rounded-lg font-semibold hover:bg-green-700 transition text-sm" style="padding: 10px 16px;">
                        <i class="fas fa-paper-plane mr-1"></i>Confirm &amp; Check Payment
                    </button>
                </div>

                <button type="button" onclick="resetAddFundsModal()" class="w-full text-sm text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 py-1">
                    Use a different amount
                </button>
            </div>
        </div>
    </div>

    <!-- Bottom Navigation -->
    <x-bottom-nav />

    <script>
        // Dark mode toggle
        const darkModeToggle = document.getElementById('darkModeToggle');
        const themeIcon = document.getElementById('themeIcon');

        function setTheme(dark) {
            if (dark) {
                document.documentElement.classList.add('dark');
                darkModeToggle.innerHTML = '<i class="fas fa-moon text-yellow-400"></i>';
            } else {
                document.documentElement.classList.remove('dark');
                darkModeToggle.innerHTML = '<i class="fas fa-sun text-gray-600"></i>';
            }
        }

        const userPref = localStorage.getItem('theme');
        const systemPref = window.matchMedia('(prefers-color-scheme: dark)').matches;
        setTheme(userPref === 'dark' || (!userPref && systemPref));

        darkModeToggle.addEventListener('click', () => {
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
            setTheme(isDark);
        });

        // Add funds modal
        let activeTopupTxnId = null;
        let topupPollTimer = null;

        function showAddFundsModal() {
            resetAddFundsModal();
            document.getElementById('addFundsModal').classList.remove('hidden');
        }

        function closeAddFundsModal() {
            if (topupPollTimer) {
                clearInterval(topupPollTimer);
                topupPollTimer = null;
            }
            document.getElementById('addFundsModal').classList.add('hidden');
        }

        function resetAddFundsModal() {
            if (topupPollTimer) {
                clearInterval(topupPollTimer);
                topupPollTimer = null;
            }
            activeTopupTxnId = null;
            document.getElementById('addFundsForm').classList.remove('hidden');
            document.getElementById('transferDetailsBox').classList.add('hidden');
            const senderPrompt = document.getElementById('topupSenderPrompt');
            const paidBtn = document.getElementById('iHavePaidBtn');
            if (senderPrompt) senderPrompt.classList.add('hidden');
            if (paidBtn) paidBtn.classList.remove('hidden');
            const errBox = document.getElementById('addFundsError');
            errBox.classList.add('hidden');
            errBox.textContent = '';
        }

        function showTopupSenderPrompt() {
            document.getElementById('iHavePaidBtn').classList.add('hidden');
            document.getElementById('topupSenderPrompt').classList.remove('hidden');
            const input = document.getElementById('topupDeferredPayerName');
            if (input) input.focus();
        }

        function submitTopupPayerName() {
            if (!activeTopupTxnId) return;
            const input = document.getElementById('topupDeferredPayerName');
            const payerName = input ? input.value.trim() : '';
            const banner = document.getElementById('vaStatusBanner');
            const btn = document.getElementById('confirmTopupPayerBtn');

            if (payerName.length < 2) {
                banner.className = 'flex items-center justify-center gap-2 text-sm text-red-700 dark:text-red-300 bg-red-100 dark:bg-red-900/30 rounded-lg p-3';
                banner.innerHTML = '<i class="fas fa-exclamation-circle text-red-600"></i><span>Please enter the sender name as shown in your bank.</span>';
                return;
            }

            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i>Verifying...';

            fetch(`/wallet/topup/${encodeURIComponent(activeTopupTxnId)}/payer-name`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({ payer_name: payerName })
            })
            .then(r => r.json())
            .then(data => {
                if (data.status === 'approved') {
                    if (topupPollTimer) {
                        clearInterval(topupPollTimer);
                        topupPollTimer = null;
                    }
                    banner.className = 'flex items-center justify-center gap-2 text-sm text-green-700 dark:text-green-300 bg-green-100 dark:bg-green-900/30 rounded-lg p-3 font-semibold';
                    banner.innerHTML = `<i class="fas fa-check-circle text-green-600"></i><span>${data.message || 'Wallet funded!'}</span>`;
                    setTimeout(() => location.reload(), 1200);
                } else if (data.success) {
                    banner.className = 'flex items-center justify-center gap-2 text-sm text-gray-600 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-lg p-3';
                    banner.innerHTML = `<i class="fas fa-spinner fa-spin text-orange-500"></i><span>${data.message || 'Sender name saved! Waiting for confirmation...'}</span>`;
                    if (!topupPollTimer) {
                        topupPollTimer = setInterval(checkTopupStatusNow, 6000);
                    }
                } else {
                    banner.className = 'flex items-center justify-center gap-2 text-sm text-red-700 dark:text-red-300 bg-red-100 dark:bg-red-900/30 rounded-lg p-3';
                    banner.innerHTML = `<i class="fas fa-exclamation-circle text-red-600"></i><span>${data.message || 'Unable to verify right now.'}</span>`;
                }
            })
            .catch(() => {
                banner.className = 'flex items-center justify-center gap-2 text-sm text-red-700 dark:text-red-300 bg-red-100 dark:bg-red-900/30 rounded-lg p-3';
                banner.innerHTML = '<i class="fas fa-exclamation-circle text-red-600"></i><span>Network error. Please try again.</span>';
            })
            .finally(() => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-paper-plane mr-1"></i>Confirm &amp; Check Payment';
            });
        }

        function copyVaAccount() {
            const acct = document.getElementById('vaAccountNumber').textContent.trim();
            if (!acct) return;
            navigator.clipboard.writeText(acct).then(() => {
                const banner = document.getElementById('vaStatusBanner');
                banner.innerHTML = '<i class="fas fa-check text-green-500"></i><span>Account number copied! Waiting for transfer...</span>';
            });
        }

        function checkTopupStatusNow() {
            if (!activeTopupTxnId) return;
            const btn = document.getElementById('checkTransferBtn');
            const banner = document.getElementById('vaStatusBanner');
            if (btn) btn.disabled = true;

            fetch(`/wallet/topup/${encodeURIComponent(activeTopupTxnId)}/status`, {
                headers: { 'Accept': 'application/json' }
            })
            .then(r => r.json())
            .then(data => {
                if (data.status === 'approved') {
                    if (topupPollTimer) {
                        clearInterval(topupPollTimer);
                        topupPollTimer = null;
                    }
                    banner.className = 'flex items-center justify-center gap-2 text-sm text-green-700 dark:text-green-300 bg-green-100 dark:bg-green-900/30 rounded-lg p-3 font-semibold';
                    banner.innerHTML = `<i class="fas fa-check-circle text-green-600"></i><span>${data.message || 'Wallet funded!'}</span>`;
                    setTimeout(() => location.reload(), 1200);
                } else if (['expired', 'failed', 'rejected', 'cancelled'].includes(data.status)) {
                    if (topupPollTimer) {
                        clearInterval(topupPollTimer);
                        topupPollTimer = null;
                    }
                    banner.className = 'flex items-center justify-center gap-2 text-sm text-red-700 dark:text-red-300 bg-red-100 dark:bg-red-900/30 rounded-lg p-3';
                    banner.innerHTML = `<i class="fas fa-times-circle text-red-600"></i><span>Transfer ${data.status}. Please try again.</span>`;
                } else {
                    banner.innerHTML = '<i class="fas fa-spinner fa-spin text-orange-500"></i><span>Still waiting for bank transfer confirmation...</span>';
                }
            })
            .catch(() => {})
            .finally(() => {
                if (btn) btn.disabled = false;
            });
        }

        // Add funds form
        document.getElementById('addFundsForm').addEventListener('submit', function(e) {
            e.preventDefault();

            const submitBtn = document.getElementById('addFundsSubmitBtn');
            const errBox = document.getElementById('addFundsError');
            errBox.classList.add('hidden');
            errBox.textContent = '';

            const formData = new FormData(this);
            const amount = formData.get('amount');
            const paymentMethod = formData.get('payment_method');

            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Generating Account...';

            fetch('{{ route("wallet.add-funds") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({
                    amount: amount,
                    payment_method: paymentMethod
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success && data.topup) {
                    const t = data.topup;
                    activeTopupTxnId = t.transaction_id;
                    document.getElementById('vaAmount').textContent = '₦' + Number(t.amount_to_pay).toLocaleString();
                    document.getElementById('vaBankName').textContent = t.bank_name || '-';
                    document.getElementById('vaAccountNumber').textContent = t.account_number || '-';
                    document.getElementById('vaAccountName').textContent = t.account_name || '-';
                    document.getElementById('vaReference').textContent = t.transaction_id || '-';

                    document.getElementById('addFundsForm').classList.add('hidden');
                    document.getElementById('transferDetailsBox').classList.remove('hidden');

                    topupPollTimer = setInterval(checkTopupStatusNow, 6000);
                } else {
                    errBox.textContent = data.message || 'Unable to generate transfer account.';
                    errBox.classList.remove('hidden');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                errBox.textContent = 'Failed to connect to payment gateway. Please try again.';
                errBox.classList.remove('hidden');
            })
            .finally(() => {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Generate Transfer Account';
            });
        });

        // Close modal when clicking outside
        document.getElementById('addFundsModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeAddFundsModal();
            }
        });
    </script>
</div>
@endsection 