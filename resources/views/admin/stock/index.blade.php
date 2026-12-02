<x-admin-layout>
    <div class="stock-page">

        {{-- Page Heading --}}
        <div class="stock-page-header">
            <p class="stock-eyebrow">INVENTORY MANAGEMENT</p>
            <h1>Stock Management</h1>
            <p class="stock-subtitle">
                Monitor flower and customisation material stock levels.
            </p>
        </div>

        {{-- Summary Cards --}}
        <div class="stock-summary-grid">

            <div class="stock-summary-card">
                <p class="stock-summary-label">TRACKED ITEMS</p>
                <h2>{{ number_format($totalItems) }}</h2>
                <p class="stock-summary-description">Total inventory items</p>
            </div>

            <div class="stock-summary-card">
                <p class="stock-summary-label">TOTAL UNITS</p>
                <h2>{{ number_format($totalUnits) }}</h2>
                <p class="stock-summary-description">Units currently in stock</p>
            </div>

            <div class="stock-summary-card">
                <p class="stock-summary-label">LOW STOCK</p>
                <h2>{{ number_format($lowStockCount) }}</h2>
                <p class="stock-summary-description">Items with 1–5 units left</p>
            </div>

            <div class="stock-summary-card">
                <p class="stock-summary-label">OUT OF STOCK</p>
                <h2>{{ number_format($outOfStockCount) }}</h2>
                <p class="stock-summary-description">Items with no stock remaining</p>
            </div>

        </div>

        {{-- Search and Filter --}}
        <div class="stock-toolbar">
            <form
                action="{{ route('admin.stock') }}"
                method="GET"
                class="stock-filter-form"
            >
                <div class="stock-search-wrapper">
                    <label for="stock-search" class="stock-sr-only">
                        Search inventory
                    </label>

                    <span class="stock-search-icon" aria-hidden="true">⌕</span>

                    <input
                        type="text"
                        id="stock-search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Search flowers or materials..."
                        class="stock-search-input"
                    >
                </div>

                <div class="stock-filter-wrapper">
                    <label for="stock-status" class="stock-sr-only">
                        Filter stock status
                    </label>

                    <select
                        name="status"
                        id="stock-status"
                        class="stock-status-select"
                    >
                        <option
                            value="all"
                            {{ $filter === 'all' ? 'selected' : '' }}
                        >
                            All Stock
                        </option>

                        <option
                            value="in"
                            {{ $filter === 'in' ? 'selected' : '' }}
                        >
                            In Stock
                        </option>

                        <option
                            value="low"
                            {{ $filter === 'low' ? 'selected' : '' }}
                        >
                            Low Stock
                        </option>

                        <option
                            value="out"
                            {{ $filter === 'out' ? 'selected' : '' }}
                        >
                            Out of Stock
                        </option>
                    </select>
                </div>

                <button type="submit" class="stock-filter-button">
                    Apply Filter
                </button>

                @if ($search !== '' || $filter !== 'all')
                    <a
                        href="{{ route('admin.stock') }}"
                        class="stock-reset-link"
                    >
                        Reset
                    </a>
                @endif
            </form>
        </div>

        {{-- Flower Stock --}}
        <section class="stock-section">

            <div class="stock-section-header">
                <div>
                    <h2>Flower Stock</h2>
                    <p>Current quantities of flowers available for orders.</p>
                </div>

                <span class="stock-count">
                    {{ number_format($flowers->total()) }}
                    {{ $flowers->total() === 1 ? 'item' : 'items' }}
                </span>
            </div>

            <div class="stock-table-wrapper">
                <table class="stock-table">
                    <thead>
                        <tr>
                            <th>Flower Name</th>
                            <th>Current Stock</th>
                            <th>Availability</th>
                            <th>Stock Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($flowers as $flower)
                            @php
                                $flowerStock = (int) $flower->stock_quantity;

                                if ($flowerStock <= 0) {
                                    $flowerStatus = 'out';
                                    $flowerStatusLabel = 'Out of Stock';
                                } elseif ($flowerStock <= 5) {
                                    $flowerStatus = 'low';
                                    $flowerStatusLabel = 'Low Stock';
                                } else {
                                    $flowerStatus = 'in';
                                    $flowerStatusLabel = 'In Stock';
                                }
                            @endphp

                            <tr>
                                <td>
                                    <span class="stock-item-name">
                                        {{ $flower->flower_name }}
                                    </span>
                                </td>

                                <td>
                                    <span class="stock-quantity">
                                        {{ number_format($flowerStock) }} stems
                                    </span>
                                </td>

                                <td>
                                    @if ($flower->availability)
                                        <span class="stock-availability available">
                                            Available
                                        </span>
                                    @else
                                        <span class="stock-availability unavailable">
                                            Unavailable
                                        </span>
                                    @endif
                                </td>

                                <td>
                                    <span class="stock-status-badge {{ $flowerStatus }}">
                                        <span class="stock-status-dot"></span>
                                        {{ $flowerStatusLabel }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="stock-empty">
                                    <p>No flowers found.</p>
                                    <span>
                                        Try changing your search or filter.
                                    </span>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                {{-- Flower Pagination: Previous, Current Page, Next --}}
                @if ($flowers->hasPages())
                    <div class="stock-pagination">

                        @if ($flowers->onFirstPage())
                            <span class="stock-page-button disabled">
                                &laquo; Previous
                            </span>
                        @else
                            <a
                                href="{{ $flowers->previousPageUrl() }}"
                                class="stock-page-button"
                            >
                                &laquo; Previous
                            </a>
                        @endif

                        <span class="stock-page-info">
                            Page {{ $flowers->currentPage() }}
                            of {{ $flowers->lastPage() }}
                        </span>

                        @if ($flowers->hasMorePages())
                            <a
                                href="{{ $flowers->nextPageUrl() }}"
                                class="stock-page-button"
                            >
                                Next &raquo;
                            </a>
                        @else
                            <span class="stock-page-button disabled">
                                Next &raquo;
                            </span>
                        @endif

                    </div>
                @endif
            </div>
        </section>

        {{-- Customisation Material Stock --}}
        <section class="stock-section">

            <div class="stock-section-header">
                <div>
                    <h2>Customisation Material Stock</h2>
                    <p>Current quantities of physical bouquet materials.</p>
                </div>

                <span class="stock-count">
                    {{ number_format($customisationOptions->total()) }}
                    {{ $customisationOptions->total() === 1 ? 'item' : 'items' }}
                </span>
            </div>

            <div class="stock-table-wrapper">
                <table class="stock-table">
                    <thead>
                        <tr>
                            <th>Material Name</th>
                            <th>Material Type</th>
                            <th>Current Stock</th>
                            <th>Availability</th>
                            <th>Stock Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($customisationOptions as $option)
                            @php
                                $optionStock = (int) $option->stock_quantity;

                                if ($optionStock <= 0) {
                                    $optionStatus = 'out';
                                    $optionStatusLabel = 'Out of Stock';
                                } elseif ($optionStock <= 5) {
                                    $optionStatus = 'low';
                                    $optionStatusLabel = 'Low Stock';
                                } else {
                                    $optionStatus = 'in';
                                    $optionStatusLabel = 'In Stock';
                                }
                            @endphp

                            <tr>
                                <td>
                                    <span class="stock-item-name">
                                        {{ $option->option_name }}
                                    </span>
                                </td>

                                <td class="stock-type-text">
                                    {{ \Illuminate\Support\Str::headline($option->option_type) }}
                                </td>

                                <td>
                                    <span class="stock-quantity">
                                        {{ number_format($optionStock) }} units
                                    </span>
                                </td>

                                <td>
                                    @if ($option->availability)
                                        <span class="stock-availability available">
                                            Available
                                        </span>
                                    @else
                                        <span class="stock-availability unavailable">
                                            Unavailable
                                        </span>
                                    @endif
                                </td>

                                <td>
                                    <span class="stock-status-badge {{ $optionStatus }}">
                                        <span class="stock-status-dot"></span>
                                        {{ $optionStatusLabel }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="stock-empty">
                                    <p>No customisation materials found.</p>
                                    <span>
                                        Try changing your search or filter.
                                    </span>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                {{-- Customisation Pagination: Previous, Current Page, Next --}}
                @if ($customisationOptions->hasPages())
                    <div class="stock-pagination">

                        @if ($customisationOptions->onFirstPage())
                            <span class="stock-page-button disabled">
                                &laquo; Previous
                            </span>
                        @else
                            <a
                                href="{{ $customisationOptions->previousPageUrl() }}"
                                class="stock-page-button"
                            >
                                &laquo; Previous
                            </a>
                        @endif

                        <span class="stock-page-info">
                            Page {{ $customisationOptions->currentPage() }}
                            of {{ $customisationOptions->lastPage() }}
                        </span>

                        @if ($customisationOptions->hasMorePages())
                            <a
                                href="{{ $customisationOptions->nextPageUrl() }}"
                                class="stock-page-button"
                            >
                                Next &raquo;
                            </a>
                        @else
                            <span class="stock-page-button disabled">
                                Next &raquo;
                            </span>
                        @endif

                    </div>
                @endif
            </div>
        </section>

        {{-- Information Note --}}
        <div class="stock-information">
            <span class="stock-information-icon">i</span>
            <p>
                This page is for stock monitoring only. Update stock quantities
                through the existing Flowers and Customisation pages.
            </p>
        </div>

    </div>
</x-admin-layout>