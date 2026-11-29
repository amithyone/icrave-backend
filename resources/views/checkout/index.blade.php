@extends('layouts.app')

@section('title', 'Checkout - iCrave')

@section('content')
<div class="container mx-auto px-4 py-8 max-w-md bg-white dark:bg-gray-900 min-h-screen" style="padding-bottom: 110px;">
    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
        <a href="/cart" class="text-gray-600 dark:text-gray-300">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
            </svg>
        </a>
        <h1 class="text-xl font-bold text-gray-900 dark:text-white">Checkout</h1>
        <button id="themeToggle" class="p-2 rounded-full bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300">
            <i id="themeIcon" class="fas fa-moon"></i>
        </button>
    </div>

    <!-- Order Type Selection -->
    <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-3 mb-4 border border-gray-200 dark:border-gray-700">
        <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-2">Order Type</h3>
        <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.625rem;">
            @php
                // Get the first restaurant's delivery settings (assuming single restaurant orders)
                $deliverySetting = $cartItems[0]['delivery_setting'] ?? null;
                $deliveryFee = $deliverySetting ? $deliverySetting->delivery_fee : 500;
                
                // Check if all items are available for delivery
                $allItemsAvailableForDelivery = true;
                if (!empty($cartItems)) {
                    foreach ($cartItems as $cartItem) {
                        foreach ($cartItem['items'] as $item) {
                            if (!$item['is_available_for_delivery']) {
                                $allItemsAvailableForDelivery = false;
                                break 2;
                            }
                        }
                    }
                }
            @endphp
            
            <!-- Delivery Option -->
            @if((!$deliverySetting || $deliverySetting->delivery_enabled) && $allItemsAvailableForDelivery)
            <label class="flex items-start gap-2 border border-gray-300 dark:border-gray-600 rounded-lg cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors" style="padding: 12px;" id="deliveryOption">
                <input type="radio" name="orderType" value="delivery" id="deliveryRadio" class="mt-1 text-orange-500 focus:ring-orange-500">
                <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between gap-1">
                        <span class="text-sm font-semibold text-gray-900 dark:text-white"><i class="fas fa-motorcycle text-orange-500 mr-1"></i>Delivery</span>
                        <span class="text-xs font-semibold text-orange-600 dark:text-orange-400">₦{{ number_format($deliveryFee, 0) }}</span>
                    </div>
                    <div class="text-xs text-gray-500 dark:text-gray-400 mt-1">To your address</div>
                </div>
            </label>
            @elseif(!$allItemsAvailableForDelivery)
            <div class="flex items-start gap-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-gray-100 dark:bg-gray-700 opacity-50 cursor-not-allowed" style="padding: 12px;" id="deliveryOption">
                <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between gap-1">
                        <span class="text-sm font-semibold text-gray-500 dark:text-gray-400"><i class="fas fa-motorcycle mr-1"></i>Delivery</span>
                        <span class="text-xs font-medium text-gray-500 dark:text-gray-400">₦{{ number_format($deliveryFee, 0) }}</span>
                    </div>
                    <div class="text-xs text-gray-500 dark:text-gray-400 mt-1">Unavailable</div>
                </div>
            </div>
            @endif
            
            <!-- Grab & Go Option -->
            @if(!$deliverySetting || $deliverySetting->in_restaurant_enabled)
            <label class="flex items-start gap-2 border border-gray-300 dark:border-gray-600 rounded-lg cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors" style="padding: 12px;" id="restaurantOption">
                <input type="radio" name="orderType" value="restaurant" id="restaurantRadio" class="mt-1 text-orange-500 focus:ring-orange-500" checked>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between gap-1">
                        <span class="text-sm font-semibold text-gray-900 dark:text-white"><i class="fas fa-shopping-bag text-orange-500 mr-1"></i>Grab &amp; Go</span>
                        <span class="text-xs font-semibold text-green-600 dark:text-green-400">₦0</span>
                    </div>
                    <div class="text-xs text-gray-500 dark:text-gray-400 mt-1">Pick up at iCrave</div>
                </div>
            </label>
            @endif
        </div>

        @if(!$allItemsAvailableForDelivery)
        <div class="mt-2 p-2.5 bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-lg">
            <div class="flex items-start">
                <i class="fas fa-exclamation-triangle text-yellow-600 dark:text-yellow-400 mt-0.5 mr-2"></i>
                <div class="text-xs text-yellow-800 dark:text-yellow-200">
                    <strong>Note:</strong> Some items in your cart are not available for delivery.
                </div>
            </div>
        </div>
        @endif
    </div>

    <form id="checkoutForm" class="space-y-6">
        <!-- Customer Information Section -->
        <div id="customerInfoSection" class="space-y-4 transition-all duration-300 ease-in-out">
            <h2 id="customerInfoTitle" class="text-lg font-semibold text-gray-900 dark:text-white">Customer Information</h2>
            
            <div class="space-y-4">
                <!-- Full form for delivery -->
                <div id="deliveryCustomerForm" style="display: none;">
                    <div>
                        <label for="deliveryName" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Full Name *</label>
                        <input type="text" id="deliveryName" name="deliveryName" required class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent dark:bg-gray-800 dark:text-white">
                    </div>
                    
                    <div>
                        <label for="deliveryPhone" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Phone Number *</label>
                        <input type="tel" id="deliveryPhone" name="deliveryPhone" required class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent dark:bg-gray-800 dark:text-white">
                    </div>
                    
                    <div>
                        <label for="deliveryEmail" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Email (Optional)</label>
                        <input type="email" id="deliveryEmail" name="deliveryEmail" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent dark:bg-gray-800 dark:text-white">
                    </div>
                </div>
                
                <!-- Pickup form - only phone number -->
                <div id="pickupCustomerForm" style="display: none;">
                    <div>
                        <label for="pickupPhoneOnly" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Phone Number *</label>
                        <input type="tel" id="pickupPhoneOnly" name="pickupPhoneOnly" required class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent dark:bg-gray-800 dark:text-white" placeholder="Phone number to contact when order is ready">
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                            <i class="fas fa-info-circle mr-1"></i>
                            Required - to contact you when your order is ready
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Grab & Go Information Section -->
        <div id="restaurantInfoSection" class="transition-all duration-300 ease-in-out" style="display: none;">
            <input type="hidden" id="tableNumber" name="tableNumber" value="Grab & Go">
            <div class="border border-gray-200 dark:border-gray-700 rounded-lg overflow-hidden">
                <button type="button"
                        onclick="const box = document.getElementById('restaurantNotesWrap'); const icon = document.getElementById('restaurantNotesIcon'); box.classList.toggle('hidden'); icon.classList.toggle('fa-chevron-down'); icon.classList.toggle('fa-chevron-up');"
                        style="padding: 12px 16px;"
                        class="w-full flex items-center justify-between px-4 py-3 bg-gray-50 dark:bg-gray-800 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                    <span><i class="fas fa-sticky-note text-orange-500 mr-2"></i>Special Instructions (Optional)</span>
                    <i id="restaurantNotesIcon" class="fas fa-chevron-down text-xs text-gray-400"></i>
                </button>
                <div id="restaurantNotesWrap" class="hidden p-4 bg-white dark:bg-gray-900 border-t border-gray-200 dark:border-gray-700">
                    <textarea id="restaurantNotes" name="restaurantNotes" rows="3" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent dark:bg-gray-800 dark:text-white text-sm" placeholder="Any special requests or instructions..."></textarea>
                </div>
            </div>
        </div>

        <!-- Pickup Information Section -->
        <div id="pickupInfoSection" class="space-y-4 transition-all duration-300 ease-in-out" style="display: none;">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Pickup Information</h2>
            
            <div class="space-y-4">
                <div>
                    <label for="pickupName" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Full Name for Pickup *</label>
                    <input type="text" id="pickupName" name="pickupName" required class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent dark:bg-gray-800 dark:text-white" placeholder="Full name to call when order is ready">
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                        <i class="fas fa-info-circle mr-1"></i>
                        Required - to call your name when order is ready
                    </p>
                </div>
                
                <div>
                    <label for="pickupTime" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Pickup Time *</label>
                    <select id="pickupTime" name="pickupTime" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent dark:bg-gray-800 dark:text-white">
                        <option value="asap">ASAP (Ready in 15-20 minutes)</option>
                        <option value="30min">30 minutes from now</option>
                        <option value="1hour">1 hour from now</option>
                        <option value="custom">Custom time</option>
                    </select>
                </div>
                
                <div id="customPickupTime" class="hidden">
                    <label for="customPickupDateTime" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Custom Pickup Time *</label>
                    <input type="datetime-local" id="customPickupDateTime" name="customPickupDateTime" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent dark:bg-gray-800 dark:text-white">
                </div>
                
                <div>
                    <label for="pickupNotes" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Special Instructions (Optional)</label>
                    <textarea id="pickupNotes" name="pickupNotes" rows="3" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent dark:bg-gray-800 dark:text-white" placeholder="Any special requests or instructions..."></textarea>
                </div>
            </div>
        </div>

        <!-- Delivery Address Section -->
        <div id="addressSection" class="space-y-4 transition-all duration-300 ease-in-out">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Delivery Address</h2>
            
            <div class="space-y-4">
                <div>
                    <label for="address" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Street Address *</label>
                    <input type="text" id="address" name="address" required class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent dark:bg-gray-800 dark:text-white">
                </div>
                
                <input type="hidden" id="city" name="city" value="AMAC, Abuja">
                <input type="hidden" id="state" name="state" value="FCT Abuja">
                <input type="hidden" id="postal_code" name="postal_code" value="">
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    <i class="fas fa-map-marker-alt text-orange-500 mr-1"></i>Delivery available within Abuja (AMAC) only.
                </p>
                
                <div>
                    <label for="instructions" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Delivery Instructions (Optional)</label>
                    <textarea id="instructions" name="instructions" rows="3" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent dark:bg-gray-800 dark:text-white" placeholder="Any special delivery instructions..."></textarea>
                </div>
            </div>
        </div>

        <!-- Order Summary -->
        <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Order Summary</h2>
            <div id="orderItems" class="space-y-3 mb-4">
                @if(empty($cartItems))
                    <p class="text-gray-500 dark:text-gray-400 text-center">No items in cart</p>
                @else
                    @foreach($cartItems as $restaurantGroup)
                        @foreach($restaurantGroup['items'] as $item)
                            <div class="flex justify-between items-center">
                                <div class="flex items-center space-x-3">
                                    <div class="w-10 h-10 bg-orange-100 dark:bg-orange-900/20 rounded-lg flex items-center justify-center">
                                        <span class="text-orange-600 dark:text-orange-400 font-semibold">{{ $item['quantity'] }}</span>
                                    </div>
                                    <div>
                                        <div class="font-medium text-gray-900 dark:text-white">{{ $item['name'] }}</div>
                                        <div class="text-sm text-gray-600 dark:text-gray-400">₦{{ number_format($item['price']) }}</div>
                                    </div>
                                </div>
                                <div class="text-gray-900 dark:text-white font-semibold">₦{{ number_format($item['total']) }}</div>
                            </div>
                        @endforeach
                    @endforeach
                @endif
            </div>
            <div class="border-t border-gray-200 dark:border-gray-700 pt-4 space-y-2">
                <div class="flex justify-between text-sm">
                    <span class="text-gray-600 dark:text-gray-400">Subtotal:</span>
                    <span id="subtotal" class="text-gray-900 dark:text-white">₦{{ number_format($total) }}</span>
                </div>
                <div class="flex justify-between text-sm">
                    <span class="text-gray-600 dark:text-gray-400">Delivery Fee:</span>
                    <span id="deliveryFee" class="text-gray-900 dark:text-white">₦0</span>
                </div>
                <div class="flex justify-between text-lg font-semibold">
                    <span class="text-gray-900 dark:text-white">Total:</span>
                    <span id="total" class="text-orange-600 dark:text-orange-400">₦{{ number_format($total) }}</span>
                </div>
            </div>
        </div>

        <!-- Payment Method -->
        <div class="space-y-4">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Payment Method</h2>
            
            <!-- Wallet Balance Display -->
            <div id="walletBalance" class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-lg p-4 mb-4 hidden">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="font-semibold text-green-800 dark:text-green-200">Wallet Balance</h3>
                        <p class="text-sm text-green-700 dark:text-green-300">Available for payment</p>
                    </div>
                    <div class="text-right">
                        <p class="text-lg font-bold text-green-800 dark:text-green-200" id="walletBalanceAmount">₦0</p>
                        <p class="text-xs text-green-600 dark:text-green-400" id="walletPoints">0 points</p>
                    </div>
                </div>
            </div>
            
            <div class="space-y-3">
                <label class="flex items-center p-3 border border-gray-300 dark:border-gray-600 rounded-lg cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-800">
                    <input type="radio" name="payment_method" value="transfer" class="mr-3 text-orange-500 focus:ring-orange-500" onchange="handleBankTransferSelection()" checked>
                    <div class="flex-1">
                        <div class="flex items-center gap-2">
                            <div class="font-medium text-gray-900 dark:text-white">Bank Transfer</div>
                            <div class="flex items-center gap-1 bg-green-100 dark:bg-green-900/20 px-2 py-1 rounded-full">
                                <i class="fas fa-gift text-green-600 dark:text-green-400 text-xs"></i>
                                <span class="text-xs text-green-600 dark:text-green-400 font-semibold">EARN REWARDS</span>
                            </div>
                        </div>
                        <div class="text-sm text-gray-600 dark:text-gray-400">Pay via bank transfer and earn 1 point per ₦100</div>
                    </div>
                </label>
                
                <label id="walletPaymentOption" class="flex items-center p-3 border border-gray-300 dark:border-gray-600 rounded-lg cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-800 hidden">
                    <input type="radio" name="payment_method" value="wallet" class="mr-3 text-orange-500 focus:ring-orange-500">
                    <div>
                        <div class="font-medium text-gray-900 dark:text-white">Wallet Payment</div>
                        <div class="text-sm text-gray-600 dark:text-gray-400">Pay using your wallet balance</div>
                    </div>
                </label>
            </div>
        </div>

        <!-- Terms and Conditions -->
        <div class="flex items-start space-x-3">
            <input type="checkbox" id="terms" name="terms" required class="mt-1 text-orange-500 focus:ring-orange-500">
            <label for="terms" class="text-sm text-gray-700 dark:text-gray-300">
                I agree to the <a href="#" class="text-orange-500 hover:text-orange-600">Terms and Conditions</a> and <a href="#" class="text-orange-500 hover:text-orange-600">Privacy Policy</a>
            </label>
        </div>

        <!-- Action Buttons -->
        <div class="space-y-3 pt-4">
            <button type="submit" 
                    class="w-full py-3 px-4 rounded-lg font-semibold transition-colors {{ empty($cartItems) ? 'bg-gray-400 cursor-not-allowed' : 'bg-orange-500 hover:bg-orange-600 text-white' }}"
                    {{ empty($cartItems) ? 'disabled' : '' }}>
                {{ empty($cartItems) ? 'No Items in Cart' : 'Place Order' }}
            </button>
            <a href="/cart" class="block w-full bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 py-3 px-4 rounded-lg font-semibold text-center hover:bg-gray-300 dark:hover:bg-gray-600 transition-colors">
                Back to Cart
            </a>
        </div>
    </form>
</div>

<!-- Bottom Navigation -->
<x-bottom-nav />

<!-- Include Bank Transfer Modal -->
@include('components.bank-transfer-modal')

<script>
// Bank Transfer Selection Handler
function handleBankTransferSelection() {
    const transferRadio = document.querySelector('input[name="payment_method"][value="transfer"]');
    const senderBox = document.getElementById('bankTransferSenderBox');
    if (senderBox) {
        senderBox.classList.toggle('hidden', !(transferRadio && transferRadio.checked));
    }
}

document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('input[name="payment_method"]').forEach(r => {
        r.addEventListener('change', handleBankTransferSelection);
    });
    handleBankTransferSelection();
});

// Initialize Bank Transfer Payment
function initializeBankTransferPayment(orderId, amount) {
    // Open the bank transfer modal
    document.getElementById('bankTransferModal').classList.remove('hidden');
    const senderNameInput = document.getElementById('transferSenderName');
    const payerName = senderNameInput ? senderNameInput.value.trim() : '';
    
    // Initialize the payment
    fetch('/bank-transfer/initialize', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        },
        body: JSON.stringify({
            order_id: orderId,
            amount: amount,
            payer_name: payerName
        })
    })
    .then(response => response.json())
    .then(data => {
        console.log('Bank transfer initialization response:', data);
        if (data.success) {
            // Call the modal's display function to show payment details
            if (typeof displayPaymentDetails === 'function') {
                console.log('Calling displayPaymentDetails with data:', data.data);
                displayPaymentDetails(data.data);
                if (data.data.payment_id) {
                    startPaymentStatusCheck(data.data.payment_id);
                }
            } else {
                console.error('displayPaymentDetails function not found');
                showNotification('Payment initialized but display function not available', 'error');
            }
            console.log('Bank transfer payment initialized successfully');
        } else {
            console.error('Bank transfer initialization failed:', data.message);
            showNotification(data.message || 'Failed to initialize payment', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Failed to initialize payment. Please try again.', 'error');
    });
}

// Notification function
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 z-50 p-4 rounded-lg shadow-lg ${
        type === 'success' ? 'bg-green-500 text-white' : 
        type === 'error' ? 'bg-red-500 text-white' : 
        'bg-blue-500 text-white'
    }`;
    notification.textContent = message;
    
    document.body.appendChild(notification);
    
    // Remove notification after 3 seconds
    setTimeout(() => {
        notification.remove();
    }, 3000);
}

// Theme toggle functionality
document.addEventListener('DOMContentLoaded', function() {
    const themeToggle = document.getElementById('themeToggle');
    const themeIcon = document.getElementById('themeIcon');
    
    // Check for saved theme preference or default to light mode
    const currentTheme = localStorage.getItem('theme') || 'light';
    document.documentElement.classList.toggle('dark', currentTheme === 'dark');
    updateThemeIcon(currentTheme);
    
    themeToggle.addEventListener('click', function() {
        const isDark = document.documentElement.classList.toggle('dark');
        const theme = isDark ? 'dark' : 'light';
        localStorage.setItem('theme', theme);
        updateThemeIcon(theme);
    });
    
    function updateThemeIcon(theme) {
        themeIcon.className = theme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
    }
});

// Order Type Selection
document.addEventListener('DOMContentLoaded', function() {
    const deliveryRadio = document.getElementById('deliveryRadio');
    const pickupRadio = document.getElementById('pickupRadio');
    const restaurantRadio = document.getElementById('restaurantRadio');
    const deliveryOption = document.getElementById('deliveryOption');
    const pickupOption = document.getElementById('pickupOption');
    const restaurantOption = document.getElementById('restaurantOption');
    const customerInfoSection = document.getElementById('customerInfoSection');
    const restaurantInfoSection = document.getElementById('restaurantInfoSection');
    const pickupInfoSection = document.getElementById('pickupInfoSection');
    const addressSection = document.getElementById('addressSection');
    
    console.log('Radio elements:', { deliveryRadio, restaurantRadio });
    console.log('Section elements:', { customerInfoSection, restaurantInfoSection, addressSection });
    
    function handleOrderTypeChange() {
        const isRestaurant = restaurantRadio.checked;
        const isPickup = pickupRadio ? pickupRadio.checked : false;
        const isDelivery = deliveryRadio.checked;
        
        console.log('Order type changed:', { isRestaurant, isPickup, isDelivery });
        
        // Hide all sections first (except customer info which is always shown)
        customerInfoSection.style.maxHeight = '1000px';
        customerInfoSection.style.overflow = 'visible';
        customerInfoSection.style.opacity = '1';
        customerInfoSection.style.marginBottom = '24px';
        
        restaurantInfoSection.style.display = 'none';
        restaurantInfoSection.style.maxHeight = '0px';
        restaurantInfoSection.style.overflow = 'hidden';
        restaurantInfoSection.style.opacity = '0';
        restaurantInfoSection.style.marginBottom = '0px';
        
        pickupInfoSection.style.display = 'none';
        pickupInfoSection.style.maxHeight = '0px';
        pickupInfoSection.style.overflow = 'hidden';
        pickupInfoSection.style.opacity = '0';
        pickupInfoSection.style.marginBottom = '0px';
        
        addressSection.style.maxHeight = '0px';
        addressSection.style.overflow = 'hidden';
        addressSection.style.opacity = '0';
        addressSection.style.marginBottom = '0px';
        
        // Remove required attributes from all sections
        document.querySelectorAll('#customerInfoSection input, #addressSection input, #addressSection textarea, #pickupInfoSection input, #pickupInfoSection select, #pickupInfoSection textarea').forEach(input => {
            input.removeAttribute('required');
        });
        
        // Remove styling from all options
        deliveryOption.classList.remove('bg-orange-50', 'dark:bg-orange-900/20', 'border-orange-500', 'dark:border-orange-400');
        if (pickupOption) pickupOption.classList.remove('bg-orange-50', 'dark:bg-orange-900/20', 'border-orange-500', 'dark:border-orange-400');
        restaurantOption.classList.remove('bg-orange-50', 'dark:bg-orange-900/20', 'border-orange-500', 'dark:border-orange-400');
        
        if (isRestaurant) {
            // Restaurant mode - show restaurant section, hide customer info
            restaurantInfoSection.style.display = 'block';
            restaurantInfoSection.style.maxHeight = '1000px';
            restaurantInfoSection.style.overflow = 'visible';
            restaurantInfoSection.style.opacity = '1';
            restaurantInfoSection.style.marginBottom = '24px';
            
            // Hide customer information section completely for restaurant orders
            customerInfoSection.style.display = 'none';
            customerInfoSection.style.maxHeight = '0px';
            customerInfoSection.style.overflow = 'hidden';
            customerInfoSection.style.opacity = '0';
            customerInfoSection.style.marginBottom = '0px';
            
            // Add required attribute to table number
            document.getElementById('tableNumber').setAttribute('required', 'required');
            
            // Setup QR code and check for simplified form
            setupQRCode();
            
            // Update delivery fee to 0
            updateDeliveryFee(0);
            
            // Update option styling
            restaurantOption.classList.add('bg-orange-50', 'dark:bg-orange-900/20', 'border-orange-500', 'dark:border-orange-400');
            
            console.log('Restaurant mode - only table information shown, customer info hidden');
        } else if (isPickup) {
            // Pickup mode - show pickup section and customer info
            pickupInfoSection.style.display = 'block';
            pickupInfoSection.style.maxHeight = '1000px';
            pickupInfoSection.style.overflow = 'visible';
            pickupInfoSection.style.opacity = '1';
            pickupInfoSection.style.marginBottom = '24px';
            
            // Show customer information section for pickup
            customerInfoSection.style.display = 'block';
            customerInfoSection.style.maxHeight = '1000px';
            customerInfoSection.style.overflow = 'visible';
            customerInfoSection.style.opacity = '1';
            customerInfoSection.style.marginBottom = '24px';
            
            // Change section title back to "Customer Information"
            document.getElementById('customerInfoTitle').textContent = 'Customer Information';
            
            // Show pickup customer form (only phone number)
            console.log('Showing pickup customer form');
            document.getElementById('deliveryCustomerForm').style.display = 'none';
            document.getElementById('pickupCustomerForm').style.display = 'block';
            
            // Add required attributes to pickup fields
            document.getElementById('pickupPhoneOnly').setAttribute('required', 'required');
            document.getElementById('pickupName').setAttribute('required', 'required');
            document.getElementById('pickupTime').setAttribute('required', 'required');
            
            // Update delivery fee to 0
            updateDeliveryFee(0);
            
            // Update option styling
            if (pickupOption) pickupOption.classList.add('bg-orange-50', 'dark:bg-orange-900/20', 'border-orange-500', 'dark:border-orange-400');
            
            console.log('Pickup mode - pickup section shown');
        } else {
            // Delivery mode - show delivery sections and customer info, hide restaurant section
            
            // Show customer information section for delivery
            customerInfoSection.style.display = 'block';
            customerInfoSection.style.maxHeight = '1000px';
            customerInfoSection.style.overflow = 'visible';
            customerInfoSection.style.opacity = '1';
            customerInfoSection.style.marginBottom = '24px';
            
            // Change section title back to "Customer Information"
            document.getElementById('customerInfoTitle').textContent = 'Customer Information';
            
            // Show delivery customer form (full form)
            document.getElementById('pickupCustomerForm').style.display = 'none';
            document.getElementById('deliveryCustomerForm').style.display = 'block';
            
            // Add required attributes to delivery fields
            document.getElementById('deliveryName').setAttribute('required', 'required');
            document.getElementById('deliveryPhone').setAttribute('required', 'required');
            
            addressSection.style.maxHeight = '1000px';
            addressSection.style.overflow = 'visible';
            addressSection.style.opacity = '1';
            addressSection.style.marginBottom = '24px';
            
            // Hide restaurant info section
            restaurantInfoSection.style.display = 'none';
            restaurantInfoSection.style.maxHeight = '0px';
            restaurantInfoSection.style.overflow = 'hidden';
            restaurantInfoSection.style.opacity = '0';
            restaurantInfoSection.style.marginBottom = '0px';
            
            // Add required attributes back to delivery sections
            document.querySelectorAll('#addressSection input[type="text"]').forEach(input => {
                if (input.id !== 'postal_code' && input.id !== 'instructions') {
                    input.setAttribute('required', 'required');
                }
            });
            
            // Remove required attribute from table number
            document.getElementById('tableNumber').removeAttribute('required');
            
            // Update delivery fee back to normal
            updateDeliveryFee(500);
            
            // Update option styling
            deliveryOption.classList.add('bg-orange-50', 'dark:bg-orange-900/20', 'border-orange-500', 'dark:border-orange-400');
            restaurantOption.classList.remove('bg-orange-50', 'dark:bg-orange-900/20', 'border-orange-500', 'dark:border-orange-400');
            
            console.log('Delivery mode - delivery sections shown, restaurant section hidden');
        }
    }
    
    // Add event listeners
    if (deliveryRadio || pickupRadio || restaurantRadio) {
        if (deliveryRadio) deliveryRadio.addEventListener('change', handleOrderTypeChange);
        if (pickupRadio) pickupRadio.addEventListener('change', handleOrderTypeChange);
        if (restaurantRadio) restaurantRadio.addEventListener('change', handleOrderTypeChange);
        
        // Initialize with delivery mode
        console.log('Initializing order type change...');
        handleOrderTypeChange();
        
        // Debug: Check form visibility
        setTimeout(() => {
            console.log('Form visibility check:');
            console.log('Full customer form display:', document.getElementById('fullCustomerForm').style.display);
            console.log('Restaurant customer form display:', document.getElementById('restaurantCustomerForm').style.display);
            console.log('Customer section opacity:', document.getElementById('customerInfoSection').style.opacity);
        }, 100);
        
        // Handle custom pickup time selection
        const pickupTimeSelect = document.getElementById('pickupTime');
        const customPickupTimeDiv = document.getElementById('customPickupTime');
        const customPickupDateTime = document.getElementById('customPickupDateTime');
        
        if (pickupTimeSelect) {
            pickupTimeSelect.addEventListener('change', function() {
                if (this.value === 'custom') {
                    customPickupTimeDiv.classList.remove('hidden');
                    customPickupDateTime.setAttribute('required', 'required');
                } else {
                    customPickupTimeDiv.classList.add('hidden');
                    customPickupDateTime.removeAttribute('required');
                }
            });
        }
    } else {
        console.error('Radio buttons not found');
    }
});

// Load cart data from server
function loadCart() {
    // Cart data is now loaded from server and displayed in the Blade template
    // No need to fetch from localStorage
    updateOrderSummary();
}

function updateOrderSummary() {
    // Get the current subtotal from the server-side data
    const subtotalElement = document.getElementById('subtotal');
    const subtotalText = subtotalElement.textContent;
    const subtotal = parseFloat(subtotalText.replace('₦', '').replace(',', '')) || 0;
    
    const restaurantRadio = document.getElementById('restaurantRadio');
    // Get delivery fee from restaurant settings
    const deliveryFeeElement = document.getElementById('deliveryFee');
    const deliveryFeeText = deliveryFeeElement.textContent;
    const deliveryFee = restaurantRadio && restaurantRadio.checked ? 0 : parseInt(deliveryFeeText.replace(/[^\d]/g, '')) || 500;
    const total = subtotal + deliveryFee;
    
    document.getElementById('deliveryFee').textContent = `₦${deliveryFee.toLocaleString()}`;
    document.getElementById('total').textContent = `₦${total.toLocaleString()}`;
}

function updateDeliveryFee(fee) {
    document.getElementById('deliveryFee').textContent = `₦${fee.toLocaleString()}`;
    updateOrderSummary();
}

// Update cart count from server
function updateCartCount() {
    fetch('/cart/count')
        .then(response => response.json())
        .then(data => {
            const cartCount = document.getElementById('cartCount');
            if (cartCount) {
                cartCount.textContent = data.count;
                cartCount.classList.toggle('hidden', data.count === 0);
            }
        });
}

// Form submission
document.getElementById('checkoutForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const restaurantRadio = document.getElementById('restaurantRadio');
    
    // Use server-side cart data instead of parsing HTML
    const cartItems = @json($cartItems);
    const orderItems = [];
    
    // Flatten the cart items structure
    cartItems.forEach(restaurantGroup => {
        restaurantGroup.items.forEach(item => {
            orderItems.push({
                id: item.id,
                name: item.name,
                price: item.price,
                quantity: item.quantity
            });
        });
    });
    
    // Check if there are any items in the cart
    if (orderItems.length === 0) {
        alert('Your cart is empty. Please add some items before placing an order.');
        return false;
    }
    
    // Calculate totals directly to ensure accuracy
    const subtotal = parseFloat(document.getElementById('subtotal').textContent.replace('₦', '').replace(',', '')) || 0;
    // Get delivery fee from restaurant settings
    const deliveryFeeElement = document.getElementById('deliveryFee');
    const deliveryFeeText = deliveryFeeElement.textContent;
    const deliveryFee = restaurantRadio && restaurantRadio.checked ? 0 : parseInt(deliveryFeeText.replace(/[^\d]/g, '')) || 500;
    const calculatedTotal = subtotal + deliveryFee;
    
    // Determine order type and prepare customer info
    const deliveryRadio = document.getElementById('deliveryRadio');
    const pickupRadio = document.getElementById('pickupRadio');
    
    let customerInfo;
    let orderType;
    
    if (restaurantRadio.checked) {
        orderType = 'restaurant';
        // Check if we're using the simplified restaurant form
        const qrTableNumber = '{{ $qrTableNumber ?? "" }}';
        if (qrTableNumber) {
            // Use simplified form data with QR code
            customerInfo = {
                order_type: orderType,
                in_restaurant: true,
                table_number: formData.get('tableNumber'),
                restaurant_notes: formData.get('restaurantNotes'),
                phone: 'N/A', // No phone for restaurant orders
                name: 'Table ' + formData.get('tableNumber') // Use table number as name
            };
        } else {
            // Use simplified form data (no QR code)
            customerInfo = {
                order_type: orderType,
                in_restaurant: true,
                table_number: formData.get('tableNumber'),
                restaurant_notes: formData.get('restaurantNotes'),
                phone: 'N/A', // No phone for restaurant orders
                name: 'Table ' + formData.get('tableNumber') // Use table number as name
            };
        }
    } else if (pickupRadio && pickupRadio.checked) {
        orderType = 'pickup';
        customerInfo = {
            order_type: orderType,
            phone: formData.get('pickupPhoneOnly'), // Only phone number required
            pickup_name: formData.get('pickupName'),
            pickup_time: formData.get('pickupTime'),
            custom_pickup_datetime: formData.get('customPickupDateTime'),
            pickup_notes: formData.get('pickupNotes')
        };
    } else {
        orderType = 'delivery';
        customerInfo = {
            order_type: orderType,
            name: formData.get('deliveryName'),
            phone: formData.get('deliveryPhone'),
            email: formData.get('deliveryEmail'),
            address: formData.get('address'),
            city: formData.get('city'),
            state: formData.get('state'),
            postal_code: formData.get('postal_code'),
            instructions: formData.get('instructions'),
            in_restaurant: false
        };
    }
    
    const orderData = {
        items: orderItems,
        customer_info: customerInfo,
        payment_method: formData.get('payment_method'),
        subtotal: subtotal,
        delivery_fee: deliveryFee,
        total: calculatedTotal
    };
    
    // Debug: Log the order data
    console.log('Sending order data:', orderData);
    
    // Check if bank transfer is selected
    const paymentMethod = formData.get('payment_method');
    if (paymentMethod === 'transfer') {
        // For bank transfer, we need to create the order first, then initialize payment
        // Show loading state
        const submitBtn = document.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Creating Order...';
        submitBtn.disabled = true;
        
        // Determine the correct endpoint based on authentication status
        const isAuthenticated = {{ Auth::check() ? 'true' : 'false' }};
        const orderEndpoint = isAuthenticated ? '/orders' : '/guest/orders';
        
        // Create order first, then initialize bank transfer
        fetch(orderEndpoint, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify(orderData)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Order created successfully, now initialize bank transfer
                const orderId = data.order_id || (data.order && data.order.id);
                const total = parseFloat(data.order?.total_amount || data.total || 0);
                
                if (orderId) {
                    // Initialize bank transfer payment
                    initializeBankTransferPayment(orderId, total);
                } else {
                    showNotification('Order created but could not get order ID', 'error');
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                }
            } else {
                // For non-transfer payments, redirect to order confirmation
                const isAuthenticated = {{ Auth::check() ? 'true' : 'false' }};
                if (isAuthenticated) {
                    window.location.href = `/orders/${data.order_number}`;
                } else {
                    window.location.href = `/guest/orders/${data.order_number}`;
                }
            } else {
                showNotification(data.message || 'Failed to create order', 'error');
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('Failed to create order', 'error');
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        });
        
        return;
    }
    
    // Determine the correct endpoint based on authentication status
    const isAuthenticated = {{ Auth::check() ? 'true' : 'false' }};
    const orderEndpoint = isAuthenticated ? '/orders' : '/guest/orders';
    
    // Send order to server
    fetch(orderEndpoint, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        },
        body: JSON.stringify(orderData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Clear cart after successful order
            fetch('/cart/clear', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            });
            
            // Redirect to order confirmation based on authentication status
            const isAuthenticated = {{ Auth::check() ? 'true' : 'false' }};
            if (isAuthenticated) {
                window.location.href = `/orders/${data.order_number}`;
            } else {
                window.location.href = `/guest/orders/${data.order_number}`;
            }
        } else {
            alert('Error placing order: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error placing order. Please try again.');
    });
});

// Function to setup QR code
function setupQRCode() {
    const qrTableNumber = '{{ $qrTableNumber ?? "" }}';
    console.log('Setting up QR code with table number:', qrTableNumber);
    
    if (qrTableNumber) {
        const tableNumberField = document.getElementById('tableNumber');
        if (tableNumberField) {
            tableNumberField.value = qrTableNumber;
            console.log('Pre-filled table number from QR code:', qrTableNumber);
            
            // Add visual indicator that table number was pre-filled
            tableNumberField.style.backgroundColor = '#fef3c7';
            tableNumberField.style.borderColor = '#f59e0b';
            tableNumberField.style.color = '#000000';
            tableNumberField.placeholder = 'Table number from QR code';
            
            // Add a small note below the field (only if it doesn't exist)
            const tableNumberContainer = tableNumberField.parentElement;
            if (!tableNumberContainer.querySelector('.qr-note')) {
                const note = document.createElement('p');
                note.className = 'text-xs text-orange-600 dark:text-orange-400 mt-1 qr-note';
                note.innerHTML = '<i class="fas fa-qrcode mr-1"></i>Table number from QR code';
                tableNumberContainer.appendChild(note);
            }
        }
    }
}

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    loadCart();
    updateCartCount();
    loadWalletBalance();
    
            // Setup QR code on page load
    setupQRCode();
});

// Load wallet balance
function loadWalletBalance() {
    console.log('Loading wallet balance...');
    fetch('/wallet/info', {
        method: 'GET',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        }
    })
    .then(response => {
        console.log('Wallet response status:', response.status);
        return response.json();
    })
    .then(data => {
        console.log('Wallet data:', data);
        if (data.balance > 0) {
            // Show wallet balance
            document.getElementById('walletBalance').classList.remove('hidden');
            document.getElementById('walletBalanceAmount').textContent = data.formatted_balance;
            document.getElementById('walletPoints').textContent = data.points_display;
            
            // Show wallet payment option
            document.getElementById('walletPaymentOption').classList.remove('hidden');
        } else {
            console.log('No wallet balance or user not logged in');
            // For testing, show wallet option even with 0 balance
            document.getElementById('walletPaymentOption').classList.remove('hidden');
            document.getElementById('walletBalance').classList.remove('hidden');
            document.getElementById('walletBalanceAmount').textContent = '₦0';
            document.getElementById('walletPoints').textContent = '0 points';
        }
    })
    .catch(error => {
        console.log('Error loading wallet:', error);
        // For testing, show wallet option even if there's an error
        document.getElementById('walletPaymentOption').classList.remove('hidden');
        document.getElementById('walletBalance').classList.remove('hidden');
        document.getElementById('walletBalanceAmount').textContent = '₦0';
        document.getElementById('walletPoints').textContent = '0 points';
    });
}

// Handle payment method change
document.addEventListener('change', function(e) {
    if (e.target.name === 'payment_method') {
        const total = parseFloat(document.getElementById('total').textContent.replace('₦', '').replace(',', ''));
        const walletBalance = parseFloat(document.getElementById('walletBalanceAmount').textContent.replace('₦', '').replace(',', '')) || 0;
        
        if (e.target.value === 'wallet' && walletBalance < total) {
            alert('Insufficient wallet balance. Please add more funds or choose another payment method.');
            e.target.checked = false;
            document.querySelector('input[name="payment_method"][value="cash"]').checked = true;
        }
    }
});

// Pass data to JavaScript
window.qrTableNumber = '{{ $qrTableNumber ?? "" }}';
window.isAuthenticated = {{ Auth::check() ? 'true' : 'false' }};
</script>
@endsection 