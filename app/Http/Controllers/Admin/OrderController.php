<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BouquetCustomisation;
use App\Models\OrderItem;
use App\Models\Orders;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    /**
     * Display all orders for admin management.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'order_status' => [
                'nullable',
                Rule::in([
                    'Pending',
                    'Processing',
                    'Ready',
                    'Completed',
                    'Cancelled',
                ]),
            ],
            'payment_status' => [
                'nullable',
                Rule::in([
                    'pending',
                    'paid',
                    'partially_paid',
                    'rejected',
                ]),
            ],
        ]);

        $orders = Orders::with([
            'user',
            'orderItems.flower',
            'orderItems.bouquetCustomisation.items.flower',
            'orderItems.bouquetCustomisation.wrappingOption',
            'orderItems.bouquetCustomisation.ribbonOption',
            'orderItems.bouquetCustomisation.themeColourOption',
            'orderItems.bouquetCustomisation.bouquetStyleOption',
            'payments.verifier',
        ])
            ->when(
                $validated['search'] ?? null,
                function ($query, $search) {
                    $query->where(function ($query) use ($search) {
                        if (is_numeric($search)) {
                            $query->where(
                                'order_id',
                                (int) $search
                            );
                        }

                        $query->orWhereHas(
                            'user',
                            function ($userQuery) use ($search) {
                                $userQuery
                                    ->where('name', 'like', "%{$search}%")
                                    ->orWhere('email', 'like', "%{$search}%");
                            }
                        );
                    });
                }
            )
            ->when(
                $validated['order_status'] ?? null,
                fn($query, $status) =>
                $query->where('order_status', $status)
            )
            ->when(
                $validated['payment_status'] ?? null,
                fn($query, $status) =>
                $query->where('payment_status', $status)
            )
            ->orderByDesc('order_date')
            ->orderByDesc('order_id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.orders.index', compact('orders'));
    }

    /**
     * Verify a customer's submitted payment proof.
     */
    public function verifyPayment($orderId, $paymentId)
    {
        $order = Orders::findOrFail($orderId);

        $payment = Payment::where('order_id', $order->order_id)
            ->where('payment_id', $paymentId)
            ->firstOrFail();

        if ($payment->payment_status !== 'pending') {
            return back()->with(
                'error',
                'This payment has already been reviewed.'
            );
        }

        if (empty($payment->payment_proof)) {
            return back()->with(
                'error',
                'This payment has no proof attached.'
            );
        }

        $connection = $order->getConnection();

        $connection->transaction(function () use ($order, $payment) {
            $lockedPayment = Payment::where(
                'payment_id',
                $payment->payment_id
            )->lockForUpdate()->firstOrFail();

            if ($lockedPayment->payment_status !== 'pending') {
                throw ValidationException::withMessages([
                    'payment' => 'This payment has already been reviewed.',
                ]);
            }

            $lockedOrder = Orders::where(
                'order_id',
                $order->order_id
            )->lockForUpdate()->firstOrFail();

            $lockedPayment->update([
                'payment_status' => 'verified',
                'verified_by' => Auth::id(),
                'verified_at' => now(),
                'remarks' => null,
            ]);

            $orderPaymentStatus = $lockedOrder->balance_amount > 0
                ? 'partially_paid'
                : 'paid';

            $lockedOrder->update([
                'payment_status' => $orderPaymentStatus,
            ]);
        });

        return back()->with(
            'success',
            'Payment verified successfully.'
        );
    }

    /**
     * Reject a customer's submitted payment proof.
     */
    public function rejectPayment(Request $request, $orderId, $paymentId)
    {
        $validated = $request->validate([
            'remarks' => ['required', 'string', 'max:1000'],
        ]);

        $order = Orders::findOrFail($orderId);

        $payment = Payment::where('order_id', $order->order_id)
            ->where('payment_id', $paymentId)
            ->firstOrFail();

        if ($payment->payment_status !== 'pending') {
            return back()->with(
                'error',
                'This payment has already been reviewed.'
            );
        }

        $connection = $order->getConnection();

        $connection->transaction(function () use (
            $order,
            $payment,
            $validated
        ) {
            $lockedPayment = Payment::where(
                'payment_id',
                $payment->payment_id
            )->lockForUpdate()->firstOrFail();

            if ($lockedPayment->payment_status !== 'pending') {
                throw ValidationException::withMessages([
                    'payment' => 'This payment has already been reviewed.',
                ]);
            }

            $lockedOrder = Orders::where(
                'order_id',
                $order->order_id
            )->lockForUpdate()->firstOrFail();

            $lockedPayment->update([
                'payment_status' => 'rejected',
                'verified_by' => Auth::id(),
                'verified_at' => now(),
                'remarks' => $validated['remarks'],
            ]);

            $lockedOrder->update([
                'payment_status' => 'rejected',
            ]);
        });

        return back()->with(
            'success',
            'Payment rejected. The reason has been saved.'
        );
    }

    /**
     * Update the order's fulfilment status.
     */
    public function updateStatus(Request $request, $orderId)
    {
        $validated = $request->validate([
            'order_status' => [
                'required',
                Rule::in([
                    'Pending',
                    'Processing',
                    'Ready',
                    'Completed',
                    'Cancelled',
                ]),
            ],
        ]);

        $order = Orders::findOrFail($orderId);

        if (
            $order->order_status === 'Cancelled' &&
            $validated['order_status'] !== 'Cancelled'
        ) {
            return back()->with(
                'error',
                'A cancelled order cannot be reopened here.'
            );
        }

        if (
            $validated['order_status'] === 'Completed' &&
            ! in_array(
                $order->payment_status,
                ['paid', 'partially_paid'],
                true
            )
        ) {
            return back()->with(
                'error',
                'Verify the payment before completing this order.'
            );
        }

        $order->update([
            'order_status' => $validated['order_status'],
        ]);

        return back()->with(
            'success',
            'Order status updated successfully.'
        );
    }

    /**
     * Upload an admin-reviewed bouquet image and submit it
     * for the customer to review and approve.
     */
    public function reviewCustomisation(
        Request $request,
        $orderId,
        $customisationId
    ) {
        $validated = $request->validate([
            'review_image' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
            'admin_comment' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        $order = Orders::findOrFail($orderId);

        // Confirm the customisation belongs to an item in this order.
        $belongsToOrder = OrderItem::where('order_id', $order->order_id)
            ->where('customisation_id', $customisationId)
            ->exists();

        if (! $belongsToOrder) {
            abort(404, 'Bouquet customisation not found for this order.');
        }

        $customisation = BouquetCustomisation::findOrFail(
            $customisationId
        );

        $oldReviewImage = $customisation->review_image;

        // Store the new image on Laravel's public disk.
        $imagePath = $request->file('review_image')->store(
            'reviewed_bouquets',
            'public'
        );

        try {
            $customisation->update([
                'review_image' => $imagePath,
                'admin_comment' => $validated['admin_comment'] ?? null,
                'customisation_status' => 'awaiting_approval',
                'reviewed_at' => now(),
                'approved_at' => null,
            ]);
        } catch (\Throwable $exception) {
            // Remove the newly uploaded file if saving fails.
            Storage::disk('public')->delete($imagePath);

            throw $exception;
        }

        // Delete the previous review image only after the update succeeds.
        if (
            $oldReviewImage &&
            $oldReviewImage !== $imagePath
        ) {
            Storage::disk('public')->delete($oldReviewImage);
        }

        return back()->with(
            'success',
            'Bouquet review submitted. The customer can now review the design.'
        );
    }
    /**
     * Approve a customer's cancellation request.
     */
    public function approveCancellation($orderId)
    {
        // Find the order using Eloquent.
        $order = Orders::where('order_id', $orderId)
            ->firstOrFail();

        // Check whether a cancellation request is pending.
        if ($order->cancellation_status !== 'requested') {
            return back()->withErrors([
                'cancellation' =>
                'This order does not have a pending cancellation request.',
            ]);
        }

        // Only Pending or Processing orders can be cancelled this way.
        if (! in_array(
            $order->order_status,
            ['Pending', 'Processing'],
            true
        )) {
            return back()->withErrors([
                'cancellation' =>
                'This order can no longer be cancelled through this request.',
            ]);
        }

        // Approve the cancellation and update the order status.
        $order->update([
            'order_status' => 'Cancelled',
            'cancellation_status' => 'approved',
            'cancellation_admin_comment' => null,
            'cancellation_decided_at' => now(),
        ]);

        return back()->with(
            'success',
            'Cancellation approved. Refund arrangements must be handled separately.'
        );
    }

    /**
     * Reject a customer's cancellation request.
     */
    public function rejectCancellation(Request $request, $orderId)
    {
        // Validate the admin's rejection explanation.
        $validated = $request->validate([
            'cancellation_admin_comment' => [
                'required',
                'string',
                'max:2000',
            ],
        ], [
            'cancellation_admin_comment.required' =>
            'Please explain why the cancellation request is rejected.',
        ]);

        // Find the order using Eloquent.
        $order = Orders::where('order_id', $orderId)
            ->firstOrFail();

        // Only pending cancellation requests can be rejected.
        if ($order->cancellation_status !== 'requested') {
            return back()->withErrors([
                'cancellation' =>
                'This order does not have a pending cancellation request.',
            ]);
        }

        // Save the rejection and the admin's explanation.
        $order->update([
            'cancellation_status' => 'rejected',
            'cancellation_admin_comment' =>
            $validated['cancellation_admin_comment'],
            'cancellation_decided_at' => now(),
        ]);

        return back()->with(
            'success',
            'Cancellation request rejected. The order remains active.'
        );
    }
}
