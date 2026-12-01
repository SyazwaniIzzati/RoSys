<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index()
    {
        $orders = DB::table('orders')
            ->where('user_id', Auth::id())
            ->orderByDesc('created_at')
            ->get();

        $orderIds = $orders->pluck('order_id');

        $orderItems = DB::table('order_items')
            ->whereIn('order_id', $orderIds)
            ->get()
            ->groupBy('order_id');

        $payments = DB::table('payments')
            ->whereIn('order_id', $orderIds)
            ->orderByDesc('created_at')
            ->get()
            ->groupBy('order_id');

        return view('orders.index', [
            'orders' => $orders,
            'orderItems' => $orderItems,
            'payments' => $payments,
        ]);
    }
}