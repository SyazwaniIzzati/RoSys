<x-florist-layout>
    @php
        $deliveryFee = (float) ($order->delivery_fee ?? 0);
        $subtotal    = (float) $order->total_amount - $deliveryFee;
        $isCod       = strtolower($order->payment_method) === 'cod';
        $paidAmount  = (float) ($order->paid_amount ?? 0);
        $deposit     = (float) ($order->deposit_amount ?? 0);
        $balance     = (float) ($order->balance_amount ?? 0);
        $orderDate   = !empty($order->order_date)
            ? \Carbon\Carbon::parse($order->order_date)->format('d M Y, h:i A')
            : null;
    @endphp

    <div class="oc-page">

        {{-- Header --}}
        <div class="oc-header">
            <div class="oc-check">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#fff"
                     stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
            </div>

            <h1>Your Order Has Been Placed!</h1>
            <p class="oc-sub">Thank you for your purchase. We've received your order.</p>

            <div class="oc-meta">
                @if ($orderDate)
                    <span>Placed on <strong>{{ $orderDate }}</strong></span>
                @endif
                <span class="oc-pill">{{ ucfirst($order->order_status) }}</span>
            </div>
        </div>

        {{-- Progress --}}
        <ol class="oc-steps">
            <li class="oc-step is-done">
                <div class="oc-dot">✓</div>Order Placed
            </li>
            <li class="oc-step is-active">
                <div class="oc-dot">2</div>Payment Verification
            </li>
            <li class="oc-step">
                <div class="oc-dot">3</div>Preparing
            </li>
            <li class="oc-step">
                <div class="oc-dot">4</div>Delivered
            </li>
        </ol>

        {{-- COD banner --}}
        @if ($isCod)
            <div class="oc-banner">
                <span class="oc-banner-icon">i</span>
                <span>
                    For Cash On Delivery (COD), you have successfully paid a 50% deposit.
                    The remaining balance will be collected upon delivery.
                </span>
            </div>
        @endif

        <div class="oc-grid">

            {{-- Order Details --}}
            <div class="oc-card">
                <div class="oc-card-head">
                    <h2 class="oc-card-title">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                            <line x1="3" y1="6" x2="21" y2="6"></line>
                            <path d="M16 10a4 4 0 0 1-8 0"></path>
                        </svg>
                        Order Details
                    </h2>
                    <div class="oc-order-badge">Order No. #{{ $order->order_id }}</div>
                </div>

                @foreach ($items as $item)
                    @php
                        $flower    = $flowers[$item->flower_id] ?? null;
                        $itemName  = $flower->flower_name ?? $flower->name ?? 'Custom Bouquet';
                        $itemImage = $flower->image ?? $flower->image_path ?? null;
                    @endphp
                    <div class="oc-item">
                        @if ($itemImage)
                            <img src="{{ asset('storage/' . $itemImage) }}" alt="{{ $itemName }}">
                        @else
                            <div class="oc-item-placeholder">🌸</div>
                        @endif

                        <div class="oc-item-info">
                            <span class="oc-item-name">{{ $itemName }}</span>
                            <span class="oc-item-qty">Bunch × {{ $item->quantity }}</span>
                        </div>

                        <div class="oc-item-price">RM {{ number_format($item->subtotal, 2) }}</div>
                    </div>
                @endforeach

                <div class="oc-section-label">Delivery Information</div>

                <dl class="oc-info">
                    <dt>Name</dt>
                    <dd>{{ auth()->user()->name }}</dd>

                    <dt>Phone Number</dt>
                    <dd>{{ $order->delivery_phone }}</dd>

                    <dt>Address</dt>
                    <dd>{{ $order->delivery_address }}</dd>

                    <dt>Delivery Area</dt>
                    <dd>{{ $deliveryArea ?? '-' }}</dd>

                    <dt>Delivery Fee</dt>
                    <dd>RM {{ number_format($deliveryFee, 2) }}</dd>
                </dl>
            </div>

            {{-- Payment Summary --}}
            <div class="oc-card">
                <div class="oc-card-head" style="justify-content:flex-start;">
                    <h2 class="oc-card-title">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="8" y1="13" x2="16" y2="13"></line>
                            <line x1="8" y1="17" x2="14" y2="17"></line>
                        </svg>
                        Payment Summary
                    </h2>
                </div>

                <div class="oc-row">
                    <span class="oc-label">Subtotal</span>
                    <span>RM {{ number_format($subtotal, 2) }}</span>
                </div>
                <div class="oc-row">
                    <span class="oc-label">Delivery</span>
                    <span>RM {{ number_format($deliveryFee, 2) }}</span>
                </div>

                <div class="oc-row oc-total">
                    <span class="oc-label">Total Order Amount</span>
                    <span class="oc-amount">RM {{ number_format($order->total_amount, 2) }}</span>
                </div>

                @if ($isCod)
                    {{-- COD: deposit + balance --}}
                    <div class="oc-pay-box">
                        <div class="oc-pay-head">
                            <div>
                                <div class="oc-pay-title">🚚 COD Payment Details</div>
                                <div class="oc-pay-sub">50% deposit paid</div>
                            </div>
                            <span class="oc-pay-check">✓</span>
                        </div>

                        <div class="oc-row">
                            <span class="oc-label">Deposit Amount</span>
                            <strong>RM {{ number_format($deposit, 2) }}</strong>
                        </div>
                        <div class="oc-row">
                            <span class="oc-label">
                                Remaining Balance
                                <small>Pay upon delivery</small>
                            </span>
                            <strong>RM {{ number_format($balance, 2) }}</strong>
                        </div>
                    </div>
                @else
                    {{-- QR: full payment --}}
                    <div class="oc-pay-box is-paid">
                        <div class="oc-pay-head">
                            <div>
                                <div class="oc-pay-title">Payment Details</div>
                                <div class="oc-pay-sub">QR / Online transfer</div>
                            </div>
                            <span class="oc-pay-check">✓</span>
                        </div>

                        <div class="oc-row">
                            <span class="oc-label">Amount Paid</span>
                            <strong>RM {{ number_format($paidAmount, 2) }}</strong>
                        </div>
                        <div class="oc-row">
                            <span class="oc-label">Payment Status</span>
                            <span class="oc-pill">{{ ucfirst($order->payment_status) }}</span>
                        </div>
                    </div>
                @endif

                <p class="oc-note">
                    Your payment proof has been received and is awaiting verification.
                    We'll update your order status once it's confirmed.
                </p>
            </div>
        </div>

        <div class="oc-footer">
            
        </div>
    </div>

    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/order-confirmation.css') }}">
    @endpush
</x-florist-layout>