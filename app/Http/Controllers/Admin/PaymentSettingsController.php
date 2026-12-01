<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PaymentSettingsController extends Controller
{
    private function ensureAdmin(): void
    {
        $user = request()->user();

        abort_unless(
            $user && $user->role === 'admin',
            403
        );
    }

    public function index()
    {
        $this->ensureAdmin();

        $qrPath = 'payment_qr/payment-qr.png';

        $qrExists = Storage::disk('public')->exists($qrPath);

        $qrUrl = $qrExists
            ? asset('storage/' . $qrPath)
            : null;

        return view('admin.settings.payment', compact(
            'qrExists',
            'qrUrl'
        ));
    }

    public function update(Request $request)
    {
        $this->ensureAdmin();

        $request->validate([
            'qr_image' => [
                'required',
                'image',
                'mimes:png,jpg,jpeg',
                'max:2048',
            ],
        ]);

        $request->file('qr_image')->storeAs(
            'payment_qr',
            'payment-qr.png',
            'public'
        );

        return redirect()
            ->route('admin.settings.payment')
            ->with('success', 'QR code updated successfully.');
    }
}
