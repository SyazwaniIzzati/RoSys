
<x-florist-layout>

    @php
        $deliveryFee = $deliveryFee ?? null;
        $subtotal = (float) ($subtotal ?? 0);
        $grandTotal = $subtotal + (float) ($deliveryFee ?? 0);
        $deposit = round($grandTotal * 0.50, 2);
        $selectedMethod = old('payment_method', 'qr');
    @endphp

    <div class="checkout-page">

        <div class="checkout-heading">
            <h1>Your Shopping Cart</h1>
            <p>Review your order before placing it.</p>
        </div>

        @if (session('error'))
            <div class="checkout-alert checkout-alert-error">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="checkout-alert checkout-alert-error">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form
            action="{{ route('checkout.place-order') }}"
            method="POST"
            enctype="multipart/form-data"
            id="checkoutForm"
            data-subtotal="{{ $subtotal }}"
            data-total="{{ $grandTotal }}"
            data-deposit="{{ $deposit }}"
            data-delivery-fee-url="{{ route('checkout.delivery-fee') }}">

            @csrf

            <div class="checkout-layout">

                {{-- LEFT COLUMN --}}
                <div class="checkout-left">

                    {{-- DELIVERY ADDRESS --}}
                    <section class="checkout-card delivery-address-card">
                        <h2 class="checkout-card-title">
                            <span class="checkout-number">1</span>
                            Delivery Address
                        </h2>

                        <div
                            id="deliveryDetails"
                            data-profile-address="{{ $user->address ?? '' }}"
                            data-profile-phone="{{ $user->phone ?? '' }}">

                            <div class="address-selector">
                                <label class="address-selector-option">
                                    <input
                                        type="radio"
                                        name="delivery_choice"
                                        value="profile"
                                        {{ old('delivery_choice', 'profile') === 'profile' ? 'checked' : '' }}>
                                    <span>My Address</span>
                                </label>

                                <label class="address-selector-option">
                                    <input
                                        type="radio"
                                        name="delivery_choice"
                                        value="new"
                                        {{ old('delivery_choice') === 'new' ? 'checked' : '' }}>
                                    <span>＋ Add New Address</span>
                                </label>
                            </div>

                            {{-- SAVED ADDRESS --}}
                            <div id="savedAddressPanel">
                                <p class="address-section-label">Select Address</p>

                                <label class="saved-address-option">
                                    <input
                                        type="radio"
                                        name="saved_address"
                                        value="profile"
                                        checked>

                                    <span class="saved-address-icon">⌂</span>

                                    <span class="saved-address-content">
                                        <strong>My Address</strong>

                                        <span id="savedAddressText">
                                            {{ $user->address ?? 'No saved address available.' }}
                                        </span>

                                        <span id="savedPhoneText">
                                            Phone: {{ $user->phone ?? 'Not provided' }}
                                        </span>
                                    </span>

                                    <span class="default-address-badge">Default</span>
                                </label>

                                @if (empty($user->address) || empty($user->phone))
                                    <p class="address-warning">
                                        Please add your address and phone number
                                        to your profile, or select Add New Address.
                                    </p>
                                @endif
                            </div>

                            {{-- NEW ADDRESS --}}
                            <div id="newAddressPanel" hidden>
                                <p class="address-section-label">Enter New Address</p>

                                <div class="checkout-field">
                                    <label for="new_delivery_address">
                                        Delivery Address
                                    </label>

                                    <textarea
                                        id="new_delivery_address"
                                        rows="3"
                                        placeholder="Enter your full delivery address">{{ old('delivery_choice') === 'new' ? old('delivery_address') : '' }}</textarea>
                                </div>

                                <div class="checkout-field">
                                    <label for="new_delivery_phone">
                                        Phone Number
                                    </label>

                                    <input
                                        id="new_delivery_phone"
                                        type="text"
                                        placeholder="Enter contact number"
                                        value="{{ old('delivery_choice') === 'new' ? old('delivery_phone') : '' }}">
                                </div>
                            </div>

                            {{-- HIDDEN ADDRESS VALUES --}}
                            <input
                                type="hidden"
                                id="delivery_address"
                                name="delivery_address"
                                value="{{ old('delivery_address', $user->address ?? '') }}"
                                required>

                            <input
                                type="hidden"
                                id="delivery_phone"
                                name="delivery_phone"
                                value="{{ old('delivery_phone', $user->phone ?? '') }}"
                                required>

                            {{-- POSTCODE --}}
                            <div class="checkout-field address-postcode-field">
                                <label for="delivery_postcode">Postcode</label>

                                <input
                                    type="text"
                                    id="delivery_postcode"
                                    name="delivery_postcode"
                                    value="{{ old('delivery_postcode') }}"
                                    maxlength="5"
                                    inputmode="numeric"
                                    pattern="[0-9]{5}"
                                    autocomplete="postal-code"
                                    placeholder="Enter 5-digit postcode"
                                    required>

                                <small
                                    id="postcodeMessage"
                                    role="status"
                                    aria-live="polite">
                                    Enter your postcode to calculate the delivery fee.
                                </small>
                            </div>
                        </div>
                    </section>

                    {{-- PAYMENT METHOD --}}
                    <section class="checkout-card">
                        <h2 class="checkout-card-title">
                            <span class="checkout-number">2</span>
                            Payment Method
                        </h2>

                        <div class="payment-tabs">
                            <label class="payment-tab {{ $selectedMethod === 'qr' ? 'active' : '' }}">
                                <input
                                    type="radio"
                                    name="payment_method"
                                    value="qr"
                                    {{ $selectedMethod === 'qr' ? 'checked' : '' }}>
                                QR Payment
                            </label>

                            <label class="payment-tab {{ $selectedMethod === 'cod' ? 'active' : '' }}">
                                <input
                                    type="radio"
                                    name="payment_method"
                                    value="cod"
                                    {{ $selectedMethod === 'cod' ? 'checked' : '' }}>
                                Cash on Delivery
                            </label>
                        </div>

                        {{-- QR PAYMENT --}}
                        <div
                            id="qrPaymentPanel"
                            class="payment-details"
                            @if ($selectedMethod !== 'qr') hidden @endif>

                            <div class="qr-payment-content">
                                <div class="qr-image-container">
                                    @if (!empty($paymentQrCode))
                                        <img
                                            src="{{ asset('storage/' . $paymentQrCode) }}"
                                            alt="RoSys QR Payment Code"
                                            class="payment-qr-image">
                                    @else
                                        <div class="qr-placeholder">
                                            QR code has not been configured by the admin.
                                        </div>
                                    @endif
                                </div>

                                <div class="qr-payment-info">
                                    <h3>Scan to Pay</h3>

                                    <p>
                                        Scan the QR code using your banking
                                        application to pay for your order.
                                    </p>

                                    <div class="payment-amount">
                                        <span>Amount to Pay</span>
                                        <strong id="qrAmountDisplay">
                                            RM {{ number_format($grandTotal, 2) }}
                                        </strong>
                                    </div>

                                    <div class="checkout-field">
                                        <label for="payment_proof">
                                            Upload Payment Proof
                                        </label>

                                        <input
                                            type="file"
                                            id="payment_proof"
                                            name="payment_proof"
                                            accept="image/*"
                                            {{ $selectedMethod === 'qr' ? 'required' : '' }}>

                                        <small>
                                            Upload a screenshot of your successful payment.
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- COD PAYMENT --}}
                        <div
                            id="codPaymentPanel"
                            class="payment-details"
                            @if ($selectedMethod !== 'cod') hidden @endif>

                            <div class="cod-payment-content">
                                <h3>Cash on Delivery (COD)</h3>

                                <p>
                                    A 50% deposit is required before your order
                                    can be processed. Pay the remaining balance
                                    when your order is delivered.
                                </p>

                                <div class="payment-breakdown">
                                    <div>
                                        <span>Order Total</span>
                                        <strong id="codTotalDisplay">
                                            RM {{ number_format($grandTotal, 2) }}
                                        </strong>
                                    </div>

                                    <div>
                                        <span>Deposit (50%)</span>
                                        <strong id="codDepositDisplay">
                                            RM {{ number_format($deposit, 2) }}
                                        </strong>
                                    </div>

                                    <div>
                                        <span>Remaining Balance</span>
                                        <strong id="codBalanceDisplay">
                                            RM {{ number_format($grandTotal - $deposit, 2) }}
                                        </strong>
                                    </div>
                                </div>

                                <div class="cod-deposit-payment">
                                    <h3>Pay Your 50% Deposit</h3>

                                    <p>
                                        Scan the QR code below and pay
                                        <strong id="codDepositInstruction">
                                            RM {{ number_format($deposit, 2) }}
                                        </strong>.
                                    </p>

                                    <div class="qr-image-container">
                                        @if (!empty($paymentQrCode))
                                            <img
                                                src="{{ asset('storage/' . $paymentQrCode) }}"
                                                alt="RoSys Deposit Payment QR Code"
                                                class="payment-qr-image">
                                        @else
                                            <div class="qr-placeholder">
                                                QR code has not been configured by the admin.
                                            </div>
                                        @endif
                                    </div>

                                    <div class="checkout-field">
                                        <label for="cod_payment_proof">
                                            Upload Deposit Payment Proof
                                        </label>

                                        <input
                                            type="file"
                                            id="cod_payment_proof"
                                            name="payment_proof"
                                            accept="image/*"
                                            {{ $selectedMethod === 'cod' ? 'required' : '' }}>

                                        <small>
                                            Upload a screenshot of your successful
                                            50% deposit payment.
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>

                {{-- RIGHT COLUMN: ORDER SUMMARY --}}
                <aside class="checkout-summary">
                    <h2>Order Summary</h2>

                    <div class="checkout-summary-items">
                        @foreach ($cart->items as $item)
                            @php
                                $isCustomBouquet = $item->item_type === 'custom_bouquet';

                                $customisation = $isCustomBouquet
                                    ? $item->customisation
                                    : null;
                            @endphp

                            <div class="checkout-summary-product">
                                @if ($isCustomBouquet && $customisation?->preview_image)
                                    <img
                                        src="{{ asset('storage/' . $customisation->preview_image) }}"
                                        alt="Custom bouquet"
                                        class="checkout-product-image">
                                @elseif ($item->flower?->image)
                                    <img
                                        src="{{ asset('storage/' . $item->flower->image) }}"
                                        alt="{{ $item->flower->flower_name }}"
                                        class="checkout-product-image">
                                @else
                                    <div class="checkout-product-image product-placeholder">
                                        No image
                                    </div>
                                @endif

                                <div class="checkout-product-details">
                                    <h3>
                                        @if ($isCustomBouquet)
                                            {{ $customisation?->bouquetStyleOption?->option_name ?? 'Custom Bouquet' }}
                                        @else
                                            {{ $item->flower->flower_name ?? 'Flower unavailable' }}
                                        @endif
                                    </h3>

                                    <p>Qty: {{ $item->quantity }}</p>

                                    <p>
                                        {{ $isCustomBouquet ? 'Custom Bouquet' : ucfirst($item->item_type) }}
                                    </p>

                                    <strong>
                                        RM {{ number_format((float) $item->subtotal, 2) }}
                                    </strong>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- TOTALS --}}
                    <div class="checkout-summary-line">
                        <span>Subtotal</span>
                        <span>RM {{ number_format($subtotal, 2) }}</span>
                    </div>

                    <div class="checkout-summary-line">
                        <span>Delivery Fee</span>
                        <span id="deliveryFeeDisplay">
                            Awaiting postcode calculation
                        </span>
                    </div>

                    <div class="checkout-summary-line checkout-grand-total">
                        <strong>Total</strong>
                        <strong id="grandTotalDisplay">
                            RM {{ number_format($grandTotal, 2) }}
                        </strong>
                    </div>

                    {{-- PAYMENT SUMMARY --}}
                    <div class="checkout-summary-payment">
                        <h3>Payment Summary</h3>

                        <div class="checkout-summary-line">
                            <span>Payment Method</span>
                            <strong id="summaryPaymentMethod">
                                {{ $selectedMethod === 'qr' ? 'QR Payment' : 'COD' }}
                            </strong>
                        </div>

                        <div class="checkout-summary-line">
                            <span>Amount Due Now</span>
                            <strong id="summaryAmountDue">
                                RM {{ number_format(
                                    $selectedMethod === 'qr' ? $grandTotal : $deposit,
                                    2
                                ) }}
                            </strong>
                        </div>
                    </div>

                    <button
                        type="submit"
                        id="placeOrderButton"
                        class="place-order-button"
                        disabled>
                        Place Order
                    </button>

                    <p class="checkout-note">
                        Please check your delivery details before placing your order.
                    </p>
                </aside>
            </div>
        </form>
    </div>
</x-florist-layout>
