<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Models\Carts;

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

        // Get the QR code uploaded by the admin.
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

        $postcode = trim($validated['postcode']);

        $delivery = DB::table('delivery_postcodes')
            ->join(
                'delivery_zones',
                'delivery_postcodes.delivery_zone_id',
                '=',
                'delivery_zones.delivery_zone_id'
            )
            ->where('delivery_postcodes.postcode', $postcode)
            ->where('delivery_zones.is_active', true)
            ->select(
                'delivery_zones.zone_name',
                'delivery_zones.delivery_fee'
            )
            ->first();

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
}
