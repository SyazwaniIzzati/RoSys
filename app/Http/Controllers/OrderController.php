<?php

namespace App\Http\Controllers;

use App\Models\Orders;
use App\Models\OrderItem;
use App\Models\Payment;
use Illuminate\Support\Facades\Auth;

class OrderController extends Controller
{
    public function index()
    {
        // Get orders belonging to the logged-in customer.
        $orders = Orders::where('user_id', Auth::id())
            ->orderByDesc('created_at')
            ->get();

        $orderIds = $orders->pluck('order_id');

        // Get all order items and their related data.
        $orderItems = OrderItem::with([
            'flower',
            'bouquetCustomisation.items.flower',
            'bouquetCustomisation.wrappingOption',
            'bouquetCustomisation.ribbonOption',
            'bouquetCustomisation.themeColourOption',
            'bouquetCustomisation.bouquetStyleOption',
        ])
            ->whereIn('order_id', $orderIds)
            ->get()
            ->groupBy('order_id');

        // Get payment records, newest first.
        $payments = Payment::whereIn('order_id', $orderIds)
            ->orderByDesc('created_at')
            ->get()
            ->groupBy('order_id');

        // Send the data to the My Orders page.
        return view('orders.index', compact(
            'orders',
            'orderItems',
            'payments'
        ));
    }
}
