<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>RoSys Order Receipt</title>

    <style>
        @page {
            margin: 35px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            color: #333;
            font-size: 11px;
            line-height: 1.6;
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #333;
            padding-bottom: 15px;
            margin-bottom: 22px;
        }

        .header h1 {
            margin: 0;
            font-size: 26px;
            letter-spacing: 2px;
        }

        .header p {
            margin: 5px 0 0;
            color: #666;
        }

        h2 {
            font-size: 14px;
            margin: 20px 0 8px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 9px 7px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #f2f2f2;
        }

        .right {
            text-align: right;
        }

        .details td {
            border: none;
            padding: 3px 0;
            vertical-align: top;
        }

        .details td:first-child {
            width: 35%;
            color: #666;
        }

        .summary {
            width: 55%;
            margin-left: auto;
            margin-top: 15px;
        }

        .summary td {
            border: none;
            padding: 5px;
        }

        .summary .total td {
            border-top: 2px solid #333;
            font-weight: bold;
            font-size: 13px;
        }

        .payment-box {
            margin-top: 15px;
            padding: 12px;
            background: #f5f5f5;
        }

        .footer {
            margin-top: 35px;
            text-align: center;
            color: #777;
            font-size: 10px;
        }
    </style>
</head>
<body>

    <div class="header">
        <h1>RoSys</h1>
        <p>Order Receipt</p>
        <p>Thank you for shopping with us.</p>
    </div>

    <h2>Order Information</h2>

    <table class="details">
        <tr>
            <td>Order Number</td>
            <td><strong>#{{ $order->order_id }}</strong></td>
        </tr>
        <tr>
            <td>Order Date</td>
            <td>
                {{ $order->order_date
                    ? \Carbon\Carbon::parse($order->order_date)->format('d M Y, h:i A')
                    : '-' }}
            </td>
        </tr>
        <tr>
            <td>Customer</td>
            <td>{{ auth()->user()->name }}</td>
        </tr>
        <tr>
            <td>Order Status</td>
            <td>{{ $order->order_status }}</td>
        </tr>
    </table>

    <h2>Items Ordered</h2>

    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th>Type</th>
                <th class="right">Qty</th>
                <th class="right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($items as $item)
                @php
                    $flower = $flowers[$item->flower_id] ?? null;

                    $customisation = $customisations[
                        $item->customisation_id
                    ] ?? null;

                    $itemName = $flower
                        ? ($flower->flower_name ?? $flower->name ?? 'Flower')
                        : 'Custom Bouquet';

                    $itemType = $item->item_type === 'custom_bouquet'
                        ? 'Custom Bouquet'
                        : ucfirst($item->item_type);
                @endphp

                <tr>
                    <td>{{ $itemName }}</td>
                    <td>{{ $itemType }}</td>
                    <td class="right">{{ $item->quantity }}</td>
                    <td class="right">
                        RM {{ number_format((float) $item->subtotal, 2) }}
                    </td>
                </tr>

                @if ($customisation)
                    <tr>
                        <td colspan="4">
                            <strong>Bouquet design:</strong>
                            {{ $customisation->special_request ?: 'Custom design' }}
                        </td>
                    </tr>
                @endif
            @endforeach
        </tbody>
    </table>

    <h2>Delivery Information</h2>

    <table class="details">
        <tr>
            <td>Phone Number</td>
            <td>{{ $order->delivery_phone }}</td>
        </tr>
        <tr>
            <td>Delivery Address</td>
            <td>{{ $order->delivery_address }}</td>
        </tr>
        <tr>
            <td>Postcode</td>
            <td>{{ $order->delivery_postcode }}</td>
        </tr>
        <tr>
            <td>Delivery Area</td>
            <td>{{ $deliveryArea ?? '-' }}</td>
        </tr>
    </table>

    <table class="summary">
        <tr>
            <td>Subtotal</td>
            <td class="right">
                RM {{ number_format($subtotal, 2) }}
            </td>
        </tr>
        <tr>
            <td>Delivery Fee</td>
            <td class="right">
                RM {{ number_format($deliveryFee, 2) }}
            </td>
        </tr>
        <tr class="total">
            <td>Total Amount</td>
            <td class="right">
                RM {{ number_format((float) $order->total_amount, 2) }}
            </td>
        </tr>
    </table>

    <div class="payment-box">
        <h2 style="margin-top: 0;">Payment Information</h2>

        <table class="details">
            <tr>
                <td>Payment Method</td>
                <td>{{ strtoupper($order->payment_method) }}</td>
            </tr>
            <tr>
                <td>Payment Status</td>
                <td>{{ ucfirst($order->payment_status) }}</td>
            </tr>

            @if (strtolower($order->payment_method) === 'cod')
                <tr>
                    <td>Deposit Amount</td>
                    <td>
                        RM {{ number_format((float) $order->deposit_amount, 2) }}
                    </td>
                </tr>
                <tr>
                    <td>Remaining Balance</td>
                    <td>
                        RM {{ number_format((float) $order->balance_amount, 2) }}
                    </td>
                </tr>
                <tr>
                    <td>Balance Payment</td>
                    <td>Pay upon delivery</td>
                </tr>
            @else
                <tr>
                    <td>Amount Paid / Submitted</td>
                    <td>
                        RM {{ number_format((float) $order->paid_amount, 2) }}
                    </td>
                </tr>
            @endif
        </table>
    </div>

    <div class="footer">
        <p>This receipt records your order details and current payment status.</p>
        <p>Payment remains subject to verification where applicable.</p>
        <p>Thank you for choosing RoSys.</p>
    </div>

</body>
</html>