
<x-florist-layout>
    @push('styles')
        @vite('resources/css/orders.css')
    @endpush

    <div class="orders-page">
        <header class="orders-header">
            <h1>My Orders</h1>
            <p>Review and track your orders here.</p>
        </header>

        {{-- Success and error messages --}}
        @if (session('success'))
            <div class="orders-alert success">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="orders-alert error">
                {{ session('error') }}
            </div>
        @endif

        <div class="orders-list">
            @forelse ($orders as $order)
                @php
                    $items = $orderItems->get($order->order_id, collect());
                    $paymentRecords = $payments->get($order->order_id, collect());
                    $latestPayment = $paymentRecords->first();

                    $orderStatus = $order->order_status ?? 'Pending';
                    $normalStatus = strtolower(trim($orderStatus));

                    $paymentStatus = $order->payment_status
                        ?? $latestPayment?->payment_status
                        ?? 'pending';

                    $placedAt = $order->order_date ?? $order->created_at;

                    $placedAtText = $placedAt
                        ? \Carbon\Carbon::parse($placedAt)->format('d M Y, h:i A')
                        : 'Date unavailable';

                    $balance = (float) ($order->balance_amount ?? 0);

                    $canRequestCancellation = in_array(
                        $normalStatus,
                        ['pending', 'accepted'],
                        true
                    );

                    $hasCustomBouquet = $items->contains(
                        fn ($item) => $item->item_type === 'custom_bouquet'
                    );

                    $customItem = $items->first(
                        fn ($item) => $item->item_type === 'custom_bouquet'
                    );

                    $customisation = $customItem?->bouquetCustomisation;

                    $customisationStatus = strtolower(
                        $customisation?->customisation_status ?? 'pending_customisation'
                    );

                    $isCancelled = in_array(
                        $normalStatus,
                        ['cancelled', 'rejected', 'cancellation requested'],
                        true
                    );

                    /*
                     * Regular orders have six stages.
                     * Custom bouquet orders include an approval stage.
                     */
                    $steps = [
                        'Pending',
                        'Accepted',
                    ];

                    if ($hasCustomBouquet) {
                        $steps[] = 'Awaiting Your Approval';
                    }

                    $steps = array_merge($steps, [
                        'Preparing',
                        'Ready',
                        'Out for Delivery',
                        'Delivered',
                    ]);

                    $statusMap = [
                        'pending' => 'Pending',
                        'accepted' => 'Accepted',
                        'confirmed' => 'Accepted',
                        'preparing' => 'Preparing',
                        'processing' => 'Preparing',
                        'ready' => 'Ready',
                        'out for delivery' => 'Out for Delivery',
                        'shipped' => 'Out for Delivery',
                        'delivered' => 'Delivered',
                        'completed' => 'Delivered',
                    ];

                    $mappedStatus = $statusMap[$normalStatus] ?? 'Pending';

                    $currentStep = array_search($mappedStatus, $steps, true);

                    if ($currentStep === false) {
                        $currentStep = 0;
                    }

                    $approvalStep = array_search(
                        'Awaiting Your Approval',
                        $steps,
                        true
                    );

                    if (
                        $hasCustomBouquet
                        && $approvalStep !== false
                        && in_array(
                            $customisationStatus,
                            ['awaiting_approval', 'revision_requested'],
                            true
                        )
                    ) {
                        $currentStep = $approvalStep;
                    }
                @endphp

                <details class="order-row">
                    <summary class="order-summary">
                        <span class="order-icon" aria-hidden="true">
                            <svg
                                width="22"
                                height="22"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.5"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            >
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                <polyline points="14 2 14 8 20 8"/>
                                <line x1="8" y1="13" x2="16" y2="13"/>
                                <line x1="8" y1="17" x2="14" y2="17"/>
                            </svg>
                        </span>

                        <span class="order-no">
                            Order No. #{{ $order->order_id }}
                        </span>

                        <span class="order-date">
                            Placed on: {{ $placedAtText }}
                        </span>

                        <span class="status-badge status-{{ \Illuminate\Support\Str::slug($orderStatus) }}">
                            {{ \Illuminate\Support\Str::headline($orderStatus) }}
                        </span>

                        <span class="order-toggle">
                            <span class="toggle-open">View Details</span>
                            <span class="toggle-close">Hide Details</span>

                            <svg
                                class="chevron"
                                width="18"
                                height="18"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.6"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            >
                                <polyline points="9 18 15 12 9 6"/>
                            </svg>
                        </span>
                    </summary>

                    <div class="order-body">

                        {{-- Order and payment summary --}}
                        <div class="order-stats">
                            <div>
                                <span>Order Total</span>
                                <strong>
                                    RM {{ number_format((float) $order->total_amount, 2) }}
                                </strong>
                            </div>

                            <div>
                                <span>Payment Method</span>
                                <strong>
                                    {{ \Illuminate\Support\Str::headline($order->payment_method ?? 'Not specified') }}
                                </strong>
                            </div>

                            <div>
                                <span>Payment Status</span>
                                <strong>
                                    {{ \Illuminate\Support\Str::headline($paymentStatus) }}
                                </strong>
                            </div>

                            @if ($balance > 0)
                                <div>
                                    <span>Balance (Pay Upon Delivery)</span>
                                    <strong>
                                        RM {{ number_format($balance, 2) }}
                                    </strong>
                                </div>
                            @endif
                        </div>

                        {{-- Order progress --}}
                        <section class="order-progress">
                            <h3 class="order-section-title">Order Progress</h3>

                            @if ($isCancelled)
                                <p class="order-progress-message">
                                    This order is
                                    {{ \Illuminate\Support\Str::headline($orderStatus) }}.
                                </p>
                            @else
                                <div class="progress-track">
                                    @foreach ($steps as $index => $step)
                                        @php
                                            $isComplete = $index < $currentStep;
                                            $isCurrent = $index === $currentStep;
                                        @endphp

                                        <div class="progress-step {{ $isComplete ? 'completed' : '' }} {{ $isCurrent ? 'current' : '' }}">
                                            <div class="progress-circle">
                                                @if ($isComplete)
                                                    &#10003;
                                                @else
                                                    {{ $index + 1 }}
                                                @endif
                                            </div>

                                            <span class="progress-label">
                                                {{ $step }}
                                            </span>

                                            @if ($isCurrent && $step === 'Awaiting Your Approval')
                                                <small>
                                                    @if ($customisationStatus === 'revision_requested')
                                                        Revision requested
                                                    @elseif ($customisationStatus === 'pending_customisation')
                                                        Design is being prepared
                                                    @else
                                                        Please review your design
                                                    @endif
                                                </small>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </section>

                        {{-- Order items --}}
                        <h3 class="order-section-title">Items</h3>

                        @forelse ($items as $item)
                            @php
                                $isCustomBouquet = $item->item_type === 'custom_bouquet';

                                $flower = $item->flower;
                                $customisation = $item->bouquetCustomisation;

                                $itemName = $isCustomBouquet
                                    ? 'Custom Bouquet'
                                    : (
                                        $flower?->flower_name
                                        ?? $flower?->name
                                        ?? 'Flower unavailable'
                                    );

                                /*
                                 * Regular flower:
                                 * use the image column from the flowers table.
                                 *
                                 * Custom bouquet:
                                 * use its saved AI preview image.
                                 */
                                $itemImage = $isCustomBouquet
                                    ? $customisation?->preview_image
                                    : ($flower?->image ?? $flower?->image_path ?? null);

                                $itemImageUrl = null;

                                if (is_string($itemImage) && trim($itemImage) !== '') {
                                    $itemImage = trim($itemImage);

                                    if (
                                        \Illuminate\Support\Str::startsWith(
                                            $itemImage,
                                            ['https://', 'http://']
                                        )
                                    ) {
                                        $itemImageUrl = $itemImage;
                                    } else {
                                        /*
                                         * Avoid generating /storage/storage/... URLs
                                         * if a path already starts with storage/.
                                         */
                                        $imagePath = ltrim($itemImage, '/');

                                        if (\Illuminate\Support\Str::startsWith($imagePath, 'storage/')) {
                                            $imagePath = substr($imagePath, strlen('storage/'));
                                        }

                                        $itemImageUrl = asset('storage/' . $imagePath);
                                    }
                                }

                                $detailsId = 'item-details-' . $item->order_item_id;
                            @endphp

                            <div class="order-item">

                                {{-- Item image --}}
                                <div class="order-item-image-wrapper">
                                    @if ($itemImageUrl)
                                        <img
                                            src="{{ $itemImageUrl }}"
                                            alt="{{ $itemName }}"
                                            class="order-item-img"
                                            loading="lazy"
                                            onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                                        >

                                        <div
                                            class="order-item-img placeholder"
                                            style="display: none;"
                                        >
                                            No image
                                        </div>
                                    @else
                                        <div class="order-item-img placeholder">
                                            No image
                                        </div>
                                    @endif
                                </div>

                                {{-- Item information --}}
                                <div class="order-item-text">
                                    <h4>{{ $itemName }}</h4>

                                    <p>
                                        @if ($isCustomBouquet)
                                            Customised bouquet
                                        @else
                                            {{ \Illuminate\Support\Str::headline($item->item_type ?? 'flower') }}
                                            &times; {{ $item->quantity }}
                                        @endif
                                    </p>

                                    <strong class="order-item-price">
                                        RM {{ number_format((float) $item->subtotal, 2) }}
                                    </strong>

                                    {{-- Expandable item details --}}
                                    <details class="item-details" id="{{ $detailsId }}">
                                        <summary>
                                            <span>View Details</span>
                                            <span class="item-chevron" aria-hidden="true">›</span>
                                        </summary>

                                        <div class="item-details-content">
                                            @if ($isCustomBouquet)
                                                <h4>Bouquet Details</h4>

                                                <p>
                                                    <strong>Wrapping:</strong>
                                                    {{ $customisation?->wrappingOption?->option_name
                                                        ?? $customisation?->wrappingOption?->name
                                                        ?? 'Not specified' }}
                                                </p>

                                                <p>
                                                    <strong>Ribbon:</strong>
                                                    {{ $customisation?->ribbonOption?->option_name
                                                        ?? $customisation?->ribbonOption?->name
                                                        ?? 'Not specified' }}
                                                </p>

                                                <p>
                                                    <strong>Colour:</strong>
                                                    {{ $customisation?->themeColourOption?->option_name
                                                        ?? $customisation?->themeColourOption?->name
                                                        ?? 'Not specified' }}
                                                </p>

                                                <p>
                                                    <strong>Style:</strong>
                                                    {{ $customisation?->bouquetStyleOption?->option_name
                                                        ?? $customisation?->bouquetStyleOption?->name
                                                        ?? 'Not specified' }}
                                                </p>

                                                <h5>Selected Flowers</h5>

                                                @forelse (($customisation?->items ?? collect()) as $customFlower)
                                                    <p>
                                                        {{ $customFlower->flower?->flower_name
                                                            ?? $customFlower->flower?->name
                                                            ?? 'Flower unavailable' }}
                                                        &times; {{ $customFlower->quantity }}
                                                    </p>
                                                @empty
                                                    <p>No flower details available.</p>
                                                @endforelse

                                            @else
                                                <h4>Flower Details</h4>

                                                <p>
                                                    <strong>Name:</strong>
                                                    {{ $flower?->flower_name ?? $flower?->name ?? 'Flower unavailable' }}
                                                </p>

                                                <p>
                                                    <strong>Type:</strong>
                                                    {{ \Illuminate\Support\Str::headline($item->item_type ?? 'flower') }}
                                                </p>

                                                <p>
                                                    <strong>Quantity:</strong>
                                                    {{ $item->quantity }}
                                                </p>

                                                <p>
                                                    <strong>Unit Price:</strong>
                                                    RM {{ number_format((float) $item->unit_price, 2) }}
                                                </p>
                                            @endif

                                            <p>
                                                <strong>Subtotal:</strong>
                                                RM {{ number_format((float) $item->subtotal, 2) }}
                                            </p>
                                        </div>
                                    </details>
                                </div>
                            </div>
                        @empty
                            <p class="empty-items">
                                No items found for this order.
                            </p>
                        @endforelse

                        {{-- Delivery information --}}
                        @if ($order->delivery_address || $order->delivery_phone)
                            <h3 class="order-section-title">Delivery</h3>

                            <dl class="order-delivery">
                                @if ($order->delivery_address)
                                    <dt>Address</dt>
                                    <dd>{{ $order->delivery_address }}</dd>
                                @endif

                                @if ($order->delivery_phone)
                                    <dt>Phone</dt>
                                    <dd>{{ $order->delivery_phone }}</dd>
                                @endif
                            </dl>
                        @endif

                        {{-- Cancellation --}}
                        @if ($canRequestCancellation)
                            <div class="order-actions">
                                <form
                                    action="{{ route('orders.cancel', $order->order_id) }}"
                                    method="POST"
                                    onsubmit="return confirm('Are you sure you want to request cancellation for this order?')"
                                >
                                    @csrf

                                    <button
                                        type="submit"
                                        class="cancel-order-button"
                                    >
                                        Request Cancellation
                                    </button>
                                </form>

                                <p>For refunds, please contact the admin.</p>
                            </div>
                        @endif

                    </div>
                </details>

            @empty
                <div class="orders-empty">
                    <h2>No orders yet</h2>
                    <p>Your orders will appear here after you place an order.</p>
                    <a href="{{ route('dashboard') }}">Continue Shopping</a>
                </div>
            @endforelse
        </div>
    </div>
</x-florist-layout>
