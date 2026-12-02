<?php

namespace App\Http\Controllers;

use App\Models\Orders;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\BouquetCustomisation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    /**
     * Display orders belonging to the logged-in customer.
     */
    public function index()
    {
        $orders = Orders::where('user_id', Auth::id())
            ->orderByDesc('created_at')
            ->get();

        $orderIds = $orders->pluck('order_id');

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

        $payments = Payment::whereIn('order_id', $orderIds)
            ->orderByDesc('created_at')
            ->get()
            ->groupBy('order_id');

        return view('orders.index', compact(
            'orders',
            'orderItems',
            'payments'
        ));
    }

    /**
     * Approve the admin's bouquet review.
     */
    public function approveCustomisation(
        Request $request,
        $orderId,
        $customisationId
    ) {
        $order = Orders::where('order_id', $orderId)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $customisation = $this->getOrderCustomisation(
            $orderId,
            $customisationId
        );

        DB::transaction(function () use ($customisation) {
            $lockedCustomisation = BouquetCustomisation::where(
                'customisation_id',
                $customisation->customisation_id
            )
                ->lockForUpdate()
                ->firstOrFail();

            if (empty($lockedCustomisation->review_image)) {
                throw ValidationException::withMessages([
                    'customisation' =>
                    'The admin has not uploaded a review image yet.',
                ]);
            }

            if (
                strtolower($lockedCustomisation->customisation_status)
                !== 'awaiting_approval'
            ) {
                throw ValidationException::withMessages([
                    'customisation' =>
                    'This bouquet is not currently awaiting your approval.',
                ]);
            }

            $lockedCustomisation->customisation_status = 'approved';
            $lockedCustomisation->approved_at = now();
            $lockedCustomisation->save();
        });

        return redirect()
            ->route('orders.index')
            ->with('success', 'Bouquet design approved successfully.');
    }

    /**
     * Request changes to the admin's bouquet review.
     */
    public function requestRevision(
        Request $request,
        $orderId,
        $customisationId
    ) {
        $validated = $request->validate([
            'customer_comment' => [
                'required',
                'string',
                'max:2000',
            ],
        ], [
            'customer_comment.required' =>
            'Please describe the changes you would like.',
            'customer_comment.max' =>
            'Your revision comment cannot exceed 2000 characters.',
        ]);

        $order = Orders::where('order_id', $orderId)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $customisation = $this->getOrderCustomisation(
            $orderId,
            $customisationId
        );

        DB::transaction(function () use ($customisation, $validated) {
            $lockedCustomisation = BouquetCustomisation::where(
                'customisation_id',
                $customisation->customisation_id
            )
                ->lockForUpdate()
                ->firstOrFail();

            if (empty($lockedCustomisation->review_image)) {
                throw ValidationException::withMessages([
                    'customisation' =>
                    'The admin has not uploaded a review image yet.',
                ]);
            }

            if (
                strtolower($lockedCustomisation->customisation_status)
                !== 'awaiting_approval'
            ) {
                throw ValidationException::withMessages([
                    'customisation' =>
                    'This bouquet is not currently awaiting your review.',
                ]);
            }

            $lockedCustomisation->customer_comment =
                $validated['customer_comment'];

            $lockedCustomisation->customisation_status =
                'revision_requested';

            $lockedCustomisation->save();
        });

        return redirect()
            ->route('orders.index')
            ->with(
                'success',
                'Revision request sent to the admin successfully.'
            );
    }

    /**
     * Ensure the customisation belongs to a custom bouquet
     * item in this customer's order.
     */
    private function getOrderCustomisation(
        $orderId,
        $customisationId
    ): BouquetCustomisation {
        $customisation = BouquetCustomisation::where(
            'customisation_id',
            $customisationId
        )->firstOrFail();

        $belongsToOrder = OrderItem::where('order_id', $orderId)
            ->where('item_type', 'custom_bouquet')
            ->whereHas('bouquetCustomisation', function ($query) use (
                $customisationId
            ) {
                $query->where(
                    'customisation_id',
                    $customisationId
                );
            })
            ->exists();

        abort_unless($belongsToOrder, 404);

        return $customisation;
    }

    /**
     * Submit a cancellation request for the logged-in customer's order.
     */
    public function cancel(Request $request, $orderId)
    {
        $validated = $request->validate([
            'cancellation_reason' => [
                'required',
                'string',
                'max:2000',
            ],
        ], [
            'cancellation_reason.required' =>
            'Please provide a reason for requesting cancellation.',
            'cancellation_reason.max' =>
            'The cancellation reason cannot exceed 2000 characters.',
        ]);

        // Find the order belonging to the logged-in customer.
        $order = Orders::where('order_id', $orderId)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        // Only allow cancellation requests for eligible orders.
        if (! in_array(
            $order->order_status,
            ['Pending', 'Processing'],
            true
        )) {
            return back()->withErrors([
                'cancellation_reason' =>
                'This order is no longer eligible for cancellation.',
            ]);
        }

        // Prevent duplicate requests or requests for cancelled orders.
        if (in_array(
            $order->cancellation_status ?? 'none',
            ['requested', 'approved'],
            true
        )) {
            return back()->withErrors([
                'cancellation_reason' =>
                'A cancellation request is already pending or has been approved.',
            ]);
        }

        // Save the cancellation request using Eloquent.
        $order->update([
            'cancellation_status' => 'requested',
            'cancellation_reason' => $validated['cancellation_reason'],
            'cancellation_admin_comment' => null,
            'cancellation_requested_at' => now(),
            'cancellation_decided_at' => null,
        ]);

        return redirect()
            ->route('orders.index')
            ->with(
                'success',
                'Your cancellation request has been submitted. The admin will review it and contact you.'
            );
    }
}
