
<x-admin-layout title="Order Management">
    <div class="admin-orders-page">

        {{-- Header --}}
        <header class="orders-page-header">
            <p class="orders-eyebrow">ORDER MANAGEMENT</p>
            <h1>Orders</h1>
            <p class="orders-subtitle">
                Manage customer orders, review bouquet designs, verify payments and handle cancellation requests.
            </p>
        </header>

        {{-- Notifications --}}
        @if (session('success'))
            <div class="orders-alert orders-alert-success" role="status">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="orders-alert orders-alert-error" role="alert">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="orders-alert orders-alert-error" role="alert">
                <strong>Please check the following:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Summary --}}
        <section class="orders-summary-grid">
            <article class="orders-summary-card">
                <p class="orders-summary-label">TOTAL ORDERS</p>
                <h2>{{ number_format($orders->total()) }}</h2>
                <p class="orders-summary-caption">Matching current filters</p>
            </article>

            <article class="orders-summary-card">
                <p class="orders-summary-label">PENDING REVIEW</p>
                <h2>{{ $orders->getCollection()->where('order_status', 'Pending')->count() }}</h2>
                <p class="orders-summary-caption">On this page</p>
            </article>

            <article class="orders-summary-card">
                <p class="orders-summary-label">PENDING PAYMENTS</p>
                <h2>
                    {{ $orders->getCollection()->filter(fn ($order) => $order->payments->contains('payment_status', 'pending'))->count() }}
                </h2>
                <p class="orders-summary-caption">On this page</p>
            </article>
        </section>

        {{-- Search and filters --}}
        <section class="orders-toolbar">
            <form action="{{ route('admin.orders.index') }}" method="GET" class="orders-filter-form">

                <div class="orders-search-field">
                    <label for="orders-search">Search orders</label>
                    <input
                        type="text"
                        id="orders-search"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Order ID, customer name or email">
                </div>

                <div class="orders-filter-field">
                    <label for="orders-status">Order status</label>
                    <select id="orders-status" name="order_status">
                        <option value="">All statuses</option>
                        @foreach (['Pending', 'Processing', 'Ready', 'Completed', 'Cancelled'] as $status)
                            <option value="{{ $status }}" @selected(request('order_status') === $status)>
                                {{ $status }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="orders-filter-field">
                    <label for="payments-status">Payment status</label>
                    <select id="payments-status" name="payment_status">
                        <option value="">All payments</option>
                        @foreach (['pending', 'paid', 'partially_paid', 'rejected'] as $status)
                            <option value="{{ $status }}" @selected(request('payment_status') === $status)>
                                {{ ucwords(str_replace('_', ' ', $status)) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="orders-filter-actions">
                    <button type="submit" class="orders-button orders-button-primary">
                        Apply
                    </button>

                    @if (request()->hasAny(['search', 'order_status', 'payment_status']))
                        <a href="{{ route('admin.orders.index') }}" class="orders-reset-link">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </section>

        {{-- Orders table --}}
        <section class="orders-table-section">
            <div class="orders-table-heading">
                <div>
                    <h2>Customer Orders</h2>
                    <p>Expand an order to manage cancellation requests, items, payments and bouquet reviews.</p>
                </div>

                <span class="orders-result-count">
                    {{ number_format($orders->total()) }}
                    {{ $orders->total() === 1 ? 'order' : 'orders' }}
                </span>
            </div>

            <div class="orders-table-scroll">
                <table class="orders-table">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Customer</th>
                            <th>Order Date</th>
                            <th>Total</th>
                            <th>Order Status</th>
                            <th>Payment</th>
                            <th>Details</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($orders as $order)
                            @php
                                $orderStatus = strtolower($order->order_status ?? 'pending');
                                $paymentStatus = strtolower($order->payment_status ?? 'pending');
                                $cancellationStatus = $order->cancellation_status ?? 'none';
                            @endphp

                            <tr>
                                <td>
                                    <span class="orders-id">#{{ $order->order_id }}</span>
                                    <span class="orders-cell-subtitle">
                                        {{ strtoupper($order->payment_method ?? 'Not specified') }}
                                    </span>

                                    @if ($cancellationStatus === 'requested')
                                        <span class="orders-status-badge status-pending">
                                            Cancellation requested
                                        </span>
                                    @endif
                                </td>

                                <td>
                                    <span class="orders-customer-name">
                                        {{ $order->user?->name ?? 'Customer unavailable' }}
                                    </span>
                                    <span class="orders-cell-subtitle">
                                        {{ $order->user?->email ?? 'No email available' }}
                                    </span>
                                </td>

                                <td>
                                    <span class="orders-date">
                                        {{ $order->order_date?->format('d M Y') ?? '—' }}
                                    </span>
                                    <span class="orders-cell-subtitle">
                                        {{ $order->order_date?->format('h:i A') ?? '' }}
                                    </span>
                                </td>

                                <td>
                                    <strong class="orders-total">
                                        RM {{ number_format((float) $order->total_amount, 2) }}
                                    </strong>

                                    @if ((float) $order->balance_amount > 0)
                                        <span class="orders-cell-subtitle">
                                            Balance: RM {{ number_format((float) $order->balance_amount, 2) }}
                                        </span>
                                    @endif
                                </td>

                                <td>
                                    <span class="orders-status-badge status-{{ $orderStatus }}">
                                        {{ $order->order_status }}
                                    </span>
                                </td>

                                <td>
                                    <span class="orders-status-badge status-{{ $paymentStatus }}">
                                        {{ ucwords(str_replace('_', ' ', $order->payment_status ?? 'pending')) }}
                                    </span>
                                </td>

                                <td>
                                    <a
                                        class="orders-details-link"
                                        href="#order-details-{{ $order->order_id }}"
                                        data-open-order="{{ $order->order_id }}">
                                        View details
                                    </a>
                                </td>
                            </tr>

                            {{-- Expandable details --}}
                            <tr id="order-details-{{ $order->order_id }}" class="orders-detail-row">
                                <td colspan="7">
                                    <details class="orders-detail-panel">
                                        <summary>
                                            Order #{{ $order->order_id }} — full details
                                        </summary>

                                        <div class="orders-detail-content">

                                            {{-- Delivery --}}
                                            <section class="orders-detail-block">
                                                <h3>Delivery Information</h3>

                                                <div class="orders-info-grid">
                                                    <div>
                                                        <span>Recipient</span>
                                                        <strong>{{ $order->user?->name ?? '—' }}</strong>
                                                    </div>

                                                    <div>
                                                        <span>Phone</span>
                                                        <strong>{{ $order->delivery_phone ?: $order->user?->phone ?: '—' }}</strong>
                                                    </div>

                                                    <div>
                                                        <span>Postcode</span>
                                                        <strong>{{ $order->delivery_postcode ?: '—' }}</strong>
                                                    </div>

                                                    <div>
                                                        <span>Delivery fee</span>
                                                        <strong>RM {{ number_format((float) $order->delivery_fee, 2) }}</strong>
                                                    </div>

                                                    <div class="orders-address">
                                                        <span>Address</span>
                                                        <strong>{{ $order->delivery_address ?: '—' }}</strong>
                                                    </div>

                                                    @if ($order->remarks)
                                                        <div class="orders-address">
                                                            <span>Order remarks</span>
                                                            <strong>{{ $order->remarks }}</strong>
                                                        </div>
                                                    @endif
                                                </div>
                                            </section>

                                            {{-- Cancellation request --}}
                                            <section class="orders-detail-block">
                                                <h3>Cancellation Request</h3>

                                                <div class="orders-info-grid">
                                                    <div>
                                                        <span>Request status</span>
                                                        <strong>
                                                            {{ ucwords(str_replace('_', ' ', $cancellationStatus)) }}
                                                        </strong>
                                                    </div>

                                                    @if ($order->cancellation_requested_at)
                                                        <div>
                                                            <span>Requested at</span>
                                                            <strong>
                                                                {{ $order->cancellation_requested_at->format('d M Y, h:i A') }}
                                                            </strong>
                                                        </div>
                                                    @endif

                                                    @if ($order->cancellation_decided_at)
                                                        <div>
                                                            <span>Decision date</span>
                                                            <strong>
                                                                {{ $order->cancellation_decided_at->format('d M Y, h:i A') }}
                                                            </strong>
                                                        </div>
                                                    @endif
                                                </div>

                                                @if ($cancellationStatus === 'requested')
                                                    <div class="orders-review-comment">
                                                        <strong>Customer's cancellation reason</strong>
                                                        <p>{{ $order->cancellation_reason ?: 'No reason provided.' }}</p>
                                                    </div>

                                                    <p class="orders-muted">
                                                        Contact the customer to discuss the cancellation and any refund arrangements before making a decision.
                                                    </p>

                                                    @if (in_array($order->order_status, ['Pending', 'Processing'], true))
                                                        <div class="orders-payment-actions">
                                                            {{-- Approve cancellation --}}
                                                            <form
                                                                action="{{ route('admin.orders.cancellation.approve', $order->order_id) }}"
                                                                method="POST"
                                                                onsubmit="return confirm('Approve cancellation for order #{{ $order->order_id }}? The order status will become Cancelled.');">

                                                                @csrf

                                                                <button
                                                                    type="submit"
                                                                    class="orders-button orders-button-verify">
                                                                    Approve Cancellation
                                                                </button>
                                                            </form>

                                                            {{-- Reject cancellation --}}
                                                            <form
                                                                action="{{ route('admin.orders.cancellation.reject', $order->order_id) }}"
                                                                method="POST"
                                                                class="orders-reject-form">

                                                                @csrf

                                                                <label for="cancellation-reject-{{ $order->order_id }}">
                                                                    Reason for rejection
                                                                </label>

                                                                <textarea
                                                                    id="cancellation-reject-{{ $order->order_id }}"
                                                                    name="cancellation_admin_comment"
                                                                    rows="3"
                                                                    maxlength="2000"
                                                                    required
                                                                    placeholder="Explain why this request is rejected..."></textarea>

                                                                <button
                                                                    type="submit"
                                                                    class="orders-button orders-button-reject">
                                                                    Reject Cancellation
                                                                </button>
                                                            </form>
                                                        </div>
                                                    @else
                                                        <p class="orders-alert orders-alert-error">
                                                            This order is no longer Pending or Processing. Review the order status before handling this request.
                                                        </p>
                                                    @endif

                                                @elseif ($cancellationStatus === 'approved')
                                                    <p class="orders-muted">
                                                        This cancellation has been approved. The order should remain Cancelled. Handle any applicable refund separately and inform the customer.
                                                    </p>

                                                    @if ($order->cancellation_reason)
                                                        <div class="orders-review-comment">
                                                            <strong>Customer's original reason</strong>
                                                            <p>{{ $order->cancellation_reason }}</p>
                                                        </div>
                                                    @endif

                                                    @if ($order->cancellation_admin_comment)
                                                        <div class="orders-review-comment">
                                                            <strong>Admin comment</strong>
                                                            <p>{{ $order->cancellation_admin_comment }}</p>
                                                        </div>
                                                    @endif

                                                @elseif ($cancellationStatus === 'rejected')
                                                    <div class="orders-review-comment">
                                                        <strong>Cancellation request rejected</strong>
                                                        <p>
                                                            {{ $order->cancellation_admin_comment ?: 'No rejection explanation was recorded.' }}
                                                        </p>
                                                    </div>

                                                    @if ($order->cancellation_reason)
                                                        <div class="orders-review-comment">
                                                            <strong>Customer's original reason</strong>
                                                            <p>{{ $order->cancellation_reason }}</p>
                                                        </div>
                                                    @endif

                                                    <p class="orders-muted">
                                                        The order remains active. The customer can view the rejection explanation.
                                                    </p>

                                                @else
                                                    <p class="orders-muted">
                                                        No cancellation request has been submitted for this order.
                                                    </p>
                                                @endif
                                            </section>

                                            {{-- Items and bouquet review --}}
                                            <section class="orders-detail-block">
                                                <h3>Order Items</h3>

                                                @forelse ($order->orderItems as $item)
                                                    @php
                                                        $bouquet = $item->bouquetCustomisation;
                                                    @endphp

                                                    <div class="orders-item">
                                                        <div class="orders-item-information">
                                                            <strong>
                                                                @if ($item->flower)
                                                                    {{ $item->flower->flower_name }}
                                                                @elseif ($bouquet)
                                                                    Custom Bouquet
                                                                @else
                                                                    Order item
                                                                @endif
                                                            </strong>

                                                            <span>
                                                                {{ ucfirst($item->item_type ?? 'item') }}
                                                                · Quantity: {{ $item->quantity }}
                                                            </span>

                                                            @if ($bouquet)
                                                                @php
                                                                    $reviewStatus = $bouquet->customisation_status ?? 'pending_customisation';

                                                                    $previewUrl = $bouquet->preview_image
                                                                        ? \Illuminate\Support\Facades\Storage::disk('public')->url(ltrim($bouquet->preview_image, '/'))
                                                                        : null;

                                                                    $reviewUrl = $bouquet->review_image
                                                                        ? \Illuminate\Support\Facades\Storage::disk('public')->url(ltrim($bouquet->review_image, '/'))
                                                                        : null;
                                                                @endphp

                                                                {{-- Original AI preview --}}
                                                                <div class="orders-bouquet-preview">
                                                                    <h4>AI-Generated Bouquet Preview</h4>

                                                                    @if ($previewUrl)
                                                                        <a href="{{ $previewUrl }}" target="_blank" rel="noopener noreferrer">
                                                                            <img
                                                                                src="{{ $previewUrl }}"
                                                                                alt="AI-generated bouquet preview"
                                                                                class="orders-bouquet-image">
                                                                        </a>
                                                                    @else
                                                                        <p class="orders-muted">
                                                                            No AI preview path is saved for this bouquet.
                                                                        </p>
                                                                    @endif
                                                                </div>

                                                                @if ($bouquet->special_request)
                                                                    <p class="orders-bouquet-request">
                                                                        <strong>Customer request:</strong>
                                                                        {{ $bouquet->special_request }}
                                                                    </p>
                                                                @endif

                                                                @if ($bouquet->items->isNotEmpty())
                                                                    <div class="orders-bouquet-materials">
                                                                        <strong>Materials:</strong>
                                                                        <span>
                                                                            @foreach ($bouquet->items as $material)
                                                                                {{ $material->flower?->flower_name ?? 'Flower' }}
                                                                                × {{ $material->quantity }}@if (!$loop->last), @endif
                                                                            @endforeach
                                                                        </span>
                                                                    </div>
                                                                @endif

                                                                {{-- Review status and reviewed image --}}
                                                                <div class="orders-bouquet-review">
                                                                    <div class="orders-bouquet-review-heading">
                                                                        <h4>Bouquet Design Review</h4>
                                                                        <span class="orders-status-badge status-{{ strtolower($reviewStatus) }}">
                                                                            {{ ucwords(str_replace('_', ' ', $reviewStatus)) }}
                                                                        </span>
                                                                    </div>

                                                                    @if ($reviewUrl)
                                                                        <div class="orders-bouquet-preview">
                                                                            <h4>Admin-Reviewed Design</h4>
                                                                            <a href="{{ $reviewUrl }}" target="_blank" rel="noopener noreferrer">
                                                                                <img
                                                                                    src="{{ $reviewUrl }}"
                                                                                    alt="Admin-reviewed bouquet design"
                                                                                    class="orders-bouquet-image">
                                                                            </a>
                                                                        </div>
                                                                    @endif

                                                                    @if ($bouquet->admin_comment)
                                                                        <div class="orders-review-comment">
                                                                            <strong>Admin comment</strong>
                                                                            <p>{{ $bouquet->admin_comment }}</p>
                                                                        </div>
                                                                    @endif

                                                                    @if ($bouquet->customer_comment)
                                                                        <div class="orders-customer-response">
                                                                            <strong>Customer response</strong>
                                                                            <p>{{ $bouquet->customer_comment }}</p>
                                                                        </div>
                                                                    @endif

                                                                    {{-- Upload or update reviewed design --}}
                                                                    <form
                                                                        action="{{ route('admin.orders.customisations.review', [$order->order_id, $bouquet->customisation_id]) }}"
                                                                        method="POST"
                                                                        enctype="multipart/form-data"
                                                                        class="orders-bouquet-review-form">

                                                                        @csrf

                                                                        <h4>
                                                                            {{ $reviewUrl ? 'Update Reviewed Design' : 'Upload Reviewed Design' }}
                                                                        </h4>

                                                                        <div class="orders-review-form-field">
                                                                            <label for="review-image-{{ $bouquet->customisation_id }}">
                                                                                Reviewed bouquet image
                                                                            </label>

                                                                            <input
                                                                                type="file"
                                                                                id="review-image-{{ $bouquet->customisation_id }}"
                                                                                name="review_image"
                                                                                accept=".jpg,.jpeg,.png,.webp"
                                                                                required>

                                                                            <small>JPG, PNG or WebP. Maximum 5 MB.</small>
                                                                        </div>

                                                                        <div class="orders-review-form-field">
                                                                            <label for="admin-comment-{{ $bouquet->customisation_id }}">
                                                                                Comment for customer
                                                                            </label>

                                                                            <textarea
                                                                                id="admin-comment-{{ $bouquet->customisation_id }}"
                                                                                name="admin_comment"
                                                                                rows="3"
                                                                                maxlength="2000"
                                                                                placeholder="Explain the proposed design or changes...">{{ $bouquet->admin_comment }}</textarea>
                                                                        </div>

                                                                        <button type="submit" class="orders-button orders-button-primary">
                                                                            {{ $reviewUrl ? 'Update Review & Send to Customer' : 'Submit Review to Customer' }}
                                                                        </button>
                                                                    </form>
                                                                </div>
                                                            @else
                                                                @if ($item->customisation_id)
                                                                    <p class="orders-muted">
                                                                        Bouquet record not found.
                                                                        Customisation ID: {{ $item->customisation_id }}
                                                                    </p>
                                                                @endif
                                                            @endif
                                                        </div>

                                                        <strong class="orders-item-subtotal">
                                                            RM {{ number_format((float) $item->subtotal, 2) }}
                                                        </strong>
                                                    </div>
                                                @empty
                                                    <p class="orders-muted">No order items were found.</p>
                                                @endforelse

                                                <div class="orders-money-row">
                                                    <span>Order total</span>
                                                    <strong>RM {{ number_format((float) $order->total_amount, 2) }}</strong>
                                                </div>

                                                <div class="orders-money-row">
                                                    <span>Amount paid</span>
                                                    <strong>RM {{ number_format((float) $order->paid_amount, 2) }}</strong>
                                                </div>

                                                <div class="orders-money-row">
                                                    <span>Outstanding balance</span>
                                                    <strong>RM {{ number_format((float) $order->balance_amount, 2) }}</strong>
                                                </div>
                                            </section>

                                            {{-- Order status --}}
                                            <section class="orders-detail-block">
                                                <h3>Update Order Status</h3>

                                                @if ($order->order_status === 'Cancelled')
                                                    <p class="orders-muted">
                                                        This order is cancelled. Its status cannot be changed through this form.
                                                    </p>
                                                @elseif ($cancellationStatus === 'requested')
                                                    <p class="orders-muted">
                                                        A cancellation request is pending. Approve or reject the request above before changing the order status.
                                                    </p>
                                                @else
                                                    <form
                                                        action="{{ route('admin.orders.status.update', $order->order_id) }}"
                                                        method="POST"
                                                        class="orders-status-form">

                                                        @csrf
                                                        @method('PATCH')

                                                        <label for="order-status-{{ $order->order_id }}">
                                                            Order status
                                                        </label>

                                                        <select
                                                            id="order-status-{{ $order->order_id }}"
                                                            name="order_status"
                                                            required>

                                                            @foreach (['Pending', 'Processing', 'Ready', 'Completed'] as $status)
                                                                <option value="{{ $status }}" @selected($order->order_status === $status)>
                                                                    {{ $status }}
                                                                </option>
                                                            @endforeach
                                                        </select>

                                                        <button type="submit" class="orders-button orders-button-primary">
                                                            Save Status
                                                        </button>
                                                    </form>
                                                @endif
                                            </section>

                                            {{-- Payments --}}
                                            <section class="orders-detail-block">
                                                <h3>Payment Verification</h3>

                                                @forelse ($order->payments as $payment)
                                                    <div class="orders-payment-card">
                                                        <div class="orders-payment-header">
                                                            <div>
                                                                <strong>
                                                                    {{ ucwords(str_replace('_', ' ', $payment->payment_type ?? 'payment')) }}
                                                                </strong>
                                                                <span>
                                                                    Amount: RM {{ number_format((float) $payment->amount, 2) }}
                                                                </span>
                                                                <span>
                                                                    Method: {{ strtoupper($payment->payment_method ?? $order->payment_method ?? '—') }}
                                                                </span>
                                                            </div>

                                                            <span class="orders-status-badge status-{{ strtolower($payment->payment_status ?? 'pending') }}">
                                                                {{ ucwords(str_replace('_', ' ', $payment->payment_status ?? 'pending')) }}
                                                            </span>
                                                        </div>

                                                        @if ($payment->payment_proof)
                                                            @php
                                                                $proofUrl = asset('storage/' . ltrim($payment->payment_proof, '/'));
                                                            @endphp

                                                            <div class="orders-payment-proof">
                                                                <a href="{{ $proofUrl }}" target="_blank" rel="noopener noreferrer">
                                                                    <img
                                                                        src="{{ $proofUrl }}"
                                                                        alt="Payment proof for order #{{ $order->order_id }}"
                                                                        class="orders-payment-proof-image">
                                                                </a>
                                                                <a href="{{ $proofUrl }}" target="_blank" rel="noopener noreferrer">
                                                                    Open full payment proof
                                                                </a>
                                                            </div>
                                                        @else
                                                            <p class="orders-muted">No payment proof uploaded.</p>
                                                        @endif

                                                        @if ($payment->remarks)
                                                            <p class="orders-rejection-reason">
                                                                <strong>Review remarks:</strong>
                                                                {{ $payment->remarks }}
                                                            </p>
                                                        @endif

                                                        @if ($payment->verifier)
                                                            <p class="orders-muted">
                                                                Reviewed by {{ $payment->verifier->name }}
                                                                @if ($payment->verified_at)
                                                                    on {{ $payment->verified_at->format('d M Y, h:i A') }}
                                                                @endif
                                                            </p>
                                                        @endif

                                                        @if ($payment->payment_status === 'pending' && $payment->payment_proof)
                                                            <div class="orders-payment-actions">
                                                                <form
                                                                    action="{{ route('admin.orders.payments.verify', [$order->order_id, $payment->payment_id]) }}"
                                                                    method="POST">
                                                                    @csrf
                                                                    <button type="submit" class="orders-button orders-button-verify">
                                                                        Verify Payment
                                                                    </button>
                                                                </form>

                                                                <form
                                                                    action="{{ route('admin.orders.payments.reject', [$order->order_id, $payment->payment_id]) }}"
                                                                    method="POST"
                                                                    class="orders-reject-form">

                                                                    @csrf

                                                                    <label for="reject-{{ $payment->payment_id }}">
                                                                        Rejection reason
                                                                    </label>

                                                                    <textarea
                                                                        id="reject-{{ $payment->payment_id }}"
                                                                        name="remarks"
                                                                        rows="2"
                                                                        maxlength="1000"
                                                                        required
                                                                        placeholder="Explain why this proof cannot be accepted..."></textarea>

                                                                    <button type="submit" class="orders-button orders-button-reject">
                                                                        Reject Payment
                                                                    </button>
                                                                </form>
                                                            </div>
                                                        @elseif ($payment->payment_status === 'pending')
                                                            <p class="orders-muted">
                                                                This payment cannot be verified until proof is uploaded.
                                                            </p>
                                                        @endif
                                                    </div>
                                                @empty
                                                    <p class="orders-muted">No payment records found for this order.</p>
                                                @endforelse
                                            </section>
                                        </div>
                                    </details>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="orders-empty">
                                    <strong>No orders found</strong>
                                    <span>Try changing your search or filters.</span>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            @if ($orders->hasPages())
                <div class="orders-pagination">
                    <span>
                        Showing {{ $orders->firstItem() }}–{{ $orders->lastItem() }}
                        of {{ $orders->total() }} orders
                    </span>

                    <div class="orders-pagination-links">
                        @if ($orders->onFirstPage())
                            <span class="orders-page-button disabled">Previous</span>
                        @else
                            <a class="orders-page-button" href="{{ $orders->previousPageUrl() }}">Previous</a>
                        @endif

                        <span class="orders-page-current">
                            Page {{ $orders->currentPage() }} of {{ $orders->lastPage() }}
                        </span>

                        @if ($orders->hasMorePages())
                            <a class="orders-page-button" href="{{ $orders->nextPageUrl() }}">Next</a>
                        @else
                            <span class="orders-page-button disabled">Next</span>
                        @endif
                    </div>
                </div>
            @endif
        </section>
    </div>

    {{-- Expand order details --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('[data-open-order]').forEach(function (link) {
                link.addEventListener('click', function (event) {
                    event.preventDefault();

                    const row = document.getElementById(
                        'order-details-' + this.dataset.openOrder
                    );

                    const details = row?.querySelector('details');

                    if (details) {
                        details.open = true;
                        row.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                });
            });
        });
    </script>
</x-admin-layout>
