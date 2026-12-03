<?php

namespace App\Http\Controllers;

use App\Models\Carts;
use App\Models\Orders;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\DeliveryPostcode;
use App\Models\DeliveryZone;
use App\Models\Flowers;
use App\Models\CartItems;
use App\Models\CustomisationOption;
use App\Models\BouquetCustomisation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;
use Barryvdh\DomPDF\Facade\Pdf;

class CheckoutController extends Controller
{
    public function index()
    {
        $cart = Carts::with([
            'items.flower',
            'items.customisation.items.flower',
            'items.customisation.wrappingOption',
            'items.customisation.ribbonOption',
            'items.customisation.themeColourOption',
            'items.customisation.bouquetStyleOption',
        ])
            ->where('user_id', Auth::id())
            ->first();

        if (!$cart || $cart->items->isEmpty()) {
            return redirect()
                ->route('cart.index')
                ->with('error', 'Your cart is empty.');
        }

        $subtotal = $cart->items->sum('subtotal');

        $qrPath = 'payment_qr/payment-qr.png';

        $paymentQrCode = Storage::disk('public')->exists($qrPath)
            ? $qrPath
            : null;

        return view('checkout.index', [
            'cart' => $cart,
            'subtotal' => $subtotal,
            'user' => Auth::user(),
            'paymentQrCode' => $paymentQrCode,
        ]);
    }

    public function deliveryFee(Request $request)
    {
        $validated = $request->validate([
            'postcode' => ['required', 'string', 'max:10'],
        ]);

        $deliveryPostcode = DeliveryPostcode::where(
            'postcode',
            trim($validated['postcode'])
        )->first();

        $delivery = $deliveryPostcode
            ? DeliveryZone::where(
                'delivery_zone_id',
                $deliveryPostcode->delivery_zone_id
            )
            ->where('is_active', true)
            ->first()
            : null;

        if (!$delivery) {
            return response()->json([
                'success' => false,
                'message' => 'Sorry, this postcode is not in our delivery coverage.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'zone_name' => $delivery->zone_name,
            'delivery_fee' => (float) $delivery->delivery_fee,
        ]);
    }

    public function placeOrder(Request $request)
    {
        $validated = $request->validate([
            'payment_method' => ['required', 'in:qr,cod'],
            'delivery_address' => ['required', 'string', 'max:1000'],
            'delivery_phone' => ['required', 'string', 'max:30'],
            'delivery_postcode' => ['required', 'string', 'max:10'],
            'payment_proof' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
        ]);

        $cart = Carts::with([
            'items.flower',
            'items.customisation.items.flower',
            'items.customisation.wrappingOption',
            'items.customisation.ribbonOption',
            'items.customisation.themeColourOption',
            'items.customisation.bouquetStyleOption',
        ])
            ->where('user_id', Auth::id())
            ->first();

        if (!$cart || $cart->items->isEmpty()) {
            return redirect()
                ->route('cart.index')
                ->with('error', 'Your cart is empty.');
        }

        $deliveryPostcode = DeliveryPostcode::where(
            'postcode',
            trim($validated['delivery_postcode'])
        )->first();

        $delivery = $deliveryPostcode
            ? DeliveryZone::where(
                'delivery_zone_id',
                $deliveryPostcode->delivery_zone_id
            )
            ->where('is_active', true)
            ->first()
            : null;

        if (!$delivery) {
            throw ValidationException::withMessages([
                'delivery_postcode' =>
                'This postcode is not in our delivery coverage.',
            ]);
        }

        $subtotal = (float) $cart->items->sum('subtotal');
        $deliveryFee = (float) $delivery->delivery_fee;
        $grandTotal = round($subtotal + $deliveryFee, 2);

        $paymentMethod = $validated['payment_method'];

        $amountPaid = $paymentMethod === 'qr'
            ? $grandTotal
            : round($grandTotal * 0.50, 2);

        $balanceDue = round($grandTotal - $amountPaid, 2);

        $proofPath = $request->file('payment_proof')
            ->store('payment_proofs', 'public');

        try {
            $orderId = (new Orders())->getConnection()->transaction(
                function () use (
                    $cart,
                    $validated,
                    $paymentMethod,
                    $grandTotal,
                    $deliveryFee,
                    $amountPaid,
                    $balanceDue,
                    $proofPath
                ) {
                    /*
                     * Deduct stock before creating the order.
                     * If any stock is insufficient, an exception will
                     * roll back all stock changes and database inserts.
                     */
                    foreach ($cart->items as $item) {
                        /*
                         * CASE 1: CUSTOM BOUQUET
                         */
                        if ($item->customisation_id) {
                            $customisation = $item->customisation;

                            if (
                                !$customisation ||
                                $customisation->items->isEmpty()
                            ) {
                                throw ValidationException::withMessages([
                                    'stock' =>
                                    'A custom bouquet has no flower items. Please review your cart.',
                                ]);
                            }

                            /*
                             * Deduct the flowers used in the bouquet.
                             * Custom bouquet quantities represent stems.
                             */
                            foreach ($customisation->items as $bouquetItem) {
                                $flower = Flowers::where(
                                    'flower_id',
                                    $bouquetItem->flower_id
                                )
                                    ->lockForUpdate()
                                    ->firstOrFail();

                                $quantityNeeded = (int) $bouquetItem->quantity;

                                if (
                                    !$flower->availability ||
                                    $quantityNeeded < 1 ||
                                    (int) $flower->stock_quantity < $quantityNeeded
                                ) {
                                    throw ValidationException::withMessages([
                                        'stock' =>
                                        'Insufficient stock for flower: ' .
                                            $flower->flower_name .
                                            '. Please update your cart.',
                                    ]);
                                }

                                $flower->stock_quantity =
                                    (int) $flower->stock_quantity
                                    - $quantityNeeded;

                                $flower->save();
                            }

                            /*
                             * Deduct one wrapping unit and one ribbon unit
                             * for each custom bouquet that uses them.
                             */
                            $materialOptions = [
                                [
                                    'option_id' => $customisation->wrap_option_id,
                                    'type' => 'wrapping',
                                ],
                                [
                                    'option_id' => $customisation->ribbon_option_id,
                                    'type' => 'ribbon',
                                ],
                            ];

                            foreach ($materialOptions as $material) {
                                if (!$material['option_id']) {
                                    continue;
                                }

                                $option = CustomisationOption::where(
                                    'option_id',
                                    $material['option_id']
                                )
                                    ->lockForUpdate()
                                    ->firstOrFail();

                                if (
                                    $option->option_type !== $material['type'] ||
                                    !$option->availability ||
                                    (int) $option->stock_quantity < 1
                                ) {
                                    throw ValidationException::withMessages([
                                        'stock' =>
                                        $option->option_name .
                                            ' is unavailable or out of stock.',
                                    ]);
                                }

                                $option->stock_quantity =
                                    (int) $option->stock_quantity - 1;

                                $option->save();
                            }

                            continue;
                        }

                        /*
                         * CASE 2: REGULAR FLOWER PURCHASE
                         */
                        $flower = Flowers::where(
                            'flower_id',
                            $item->flower_id
                        )
                            ->lockForUpdate()
                            ->firstOrFail();

                        $quantity = (int) $item->quantity;

                        if (!$flower->availability || $quantity < 1) {
                            throw ValidationException::withMessages([
                                'stock' =>
                                $flower->flower_name .
                                    ' is unavailable. Please update your cart.',
                            ]);
                        }

                        /*
                         * A bunch consumes multiple stems.
                         * A stem purchase consumes one stem per quantity.
                         */
                        if ($item->item_type === 'bunch') {
                            if (
                                !$flower->bunch_quantity ||
                                (int) $flower->bunch_quantity < 1
                            ) {
                                throw ValidationException::withMessages([
                                    'stock' =>
                                    'Bunch purchasing is unavailable for ' .
                                        $flower->flower_name . '.',
                                ]);
                            }

                            $quantityNeeded =
                                $quantity * (int) $flower->bunch_quantity;
                        } else {
                            $quantityNeeded = $quantity;
                        }

                        if (
                            (int) $flower->stock_quantity < $quantityNeeded
                        ) {
                            throw ValidationException::withMessages([
                                'stock' =>
                                'Insufficient stock for ' .
                                    $flower->flower_name .
                                    '. Available: ' .
                                    (int) $flower->stock_quantity .
                                    ' stems.',
                            ]);
                        }

                        $flower->stock_quantity =
                            (int) $flower->stock_quantity
                            - $quantityNeeded;

                        $flower->save();
                    }

                    /*
                     * Create the order after stock has been validated
                     * and deducted.
                     */
                    $order = Orders::create([
                        'user_id' => Auth::id(),
                        'order_date' => now(),
                        'order_status' => 'Pending',
                        'total_amount' => $grandTotal,
                        'payment_method' => $paymentMethod,
                        'payment_status' => 'pending',
                        'delivery_address' => $validated['delivery_address'],
                        'delivery_phone' => $validated['delivery_phone'],
                        'delivery_postcode' => trim(
                            $validated['delivery_postcode']
                        ),
                        'delivery_fee' => $deliveryFee,
                        'deposit_amount' => $paymentMethod === 'cod'
                            ? $amountPaid
                            : 0,
                        'paid_amount' => $amountPaid,
                        'balance_amount' => $balanceDue,
                    ]);

                    /*
                     * Copy cart items into the order.
                     */
                    foreach ($cart->items as $item) {
                        OrderItem::create([
                            'order_id' => $order->order_id,
                            'flower_id' => $item->flower_id,
                            'customisation_id' => $item->customisation_id,
                            'item_type' => $item->item_type,
                            'quantity' => $item->quantity,
                            'unit_price' => $item->unit_price,
                            'subtotal' => $item->subtotal,
                        ]);
                    }

                    /*
                     * Create the payment record.
                     */
                    Payment::create([
                        'order_id' => $order->order_id,
                        'payment_method' => $paymentMethod,
                        'payment_type' => $paymentMethod === 'qr'
                            ? 'full_payment'
                            : 'deposit',
                        'amount' => $amountPaid,
                        'payment_status' => 'pending',
                        'payment_proof' => $proofPath,
                    ]);

                    /*
                     * Clear the customer's cart only after all the
                     * preceding database operations have succeeded.
                     */
                    CartItems::where(
                        'cart_id',
                        $cart->cart_id
                    )->delete();

                    return $order->order_id;
                }
            );
        } catch (Throwable $e) {
            Storage::disk('public')->delete($proofPath);

            throw $e;
        }

        return redirect()
            ->route('checkout.confirmation', [
                'orderId' => $orderId,
            ])
            ->with(
                'success',
                'Your order has been placed successfully.'
            );
    }

    public function downloadReceipt($orderId)
    {
        // Only allow customers to download their own receipt.
        $order = Orders::where('order_id', $orderId)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $items = OrderItem::where('order_id', $order->order_id)
            ->get();

        $flowers = Flowers::whereIn(
            'flower_id',
            $items->pluck('flower_id')->filter()->unique()
        )
            ->get()
            ->keyBy('flower_id');

        $customisations = BouquetCustomisation::whereIn(
            'customisation_id',
            $items->pluck('customisation_id')->filter()->unique()
        )
            ->get()
            ->keyBy('customisation_id');

        $deliveryArea = null;

        if ($order->delivery_postcode) {
            $deliveryPostcode = DeliveryPostcode::where(
                'postcode',
                $order->delivery_postcode
            )->first();

            if ($deliveryPostcode) {
                $deliveryArea = DeliveryZone::where(
                    'delivery_zone_id',
                    $deliveryPostcode->delivery_zone_id
                )->value('zone_name');
            }
        }

        $deliveryFee = (float) ($order->delivery_fee ?? 0);
        $subtotal = (float) $order->total_amount - $deliveryFee;

        $pdf = Pdf::loadView('checkout.receipt', [
            'order' => $order,
            'items' => $items,
            'flowers' => $flowers,
            'customisations' => $customisations,
            'deliveryArea' => $deliveryArea,
            'subtotal' => $subtotal,
            'deliveryFee' => $deliveryFee,
        ])->setPaper('a4', 'portrait');

        return $pdf->download(
            'rosys-receipt-order-' . $order->order_id . '.pdf'
        );
    }

    public function confirmation($orderId)
    {
        $order = Orders::where('order_id', $orderId)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $items = OrderItem::where('order_id', $order->order_id)
            ->get();

        $flowers = Flowers::whereIn(
            'flower_id',
            $items->pluck('flower_id')->filter()
        )
            ->get()
            ->keyBy('flower_id');

        $deliveryArea = null;

        if ($order->delivery_postcode) {
            $deliveryPostcode = DeliveryPostcode::where(
                'postcode',
                $order->delivery_postcode
            )->first();

            if ($deliveryPostcode) {
                $deliveryArea = DeliveryZone::where(
                    'delivery_zone_id',
                    $deliveryPostcode->delivery_zone_id
                )->value('zone_name');
            }
        }

        return view('checkout.confirmation', [
            'order' => $order,
            'items' => $items,
            'flowers' => $flowers,
            'deliveryArea' => $deliveryArea,
        ]);
    }
}
