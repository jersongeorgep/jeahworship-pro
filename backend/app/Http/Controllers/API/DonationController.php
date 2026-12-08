<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Donation;
use App\Services\Payment\PaymentConfig;
use App\Services\Payment\PaymentException;
use App\Services\Payment\PaymentGatewayManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class DonationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user() ?? auth('api')->user();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $donations = Donation::where('user_id', $user->id)
            ->where('status', '!=', 'pending')
            ->orderByDesc('donated_at')
            ->orderByDesc('id')
            ->take(50)
            ->get();

        return response()->json([
            'data' => $donations->map(fn (Donation $d) => $this->serialize($d)),
            'summary' => [
                'total_amount' => (float) Donation::where('user_id', $user->id)
                    ->where('status', 'completed')
                    ->sum('amount'),
                'count' => Donation::where('user_id', $user->id)
                    ->where('status', 'completed')
                    ->count(),
                'currency' => PaymentConfig::currency(),
            ],
            'gateway' => PaymentConfig::publicSummary(),
        ]);
    }

    /**
     * Step 1 of gateway payment: create a pending donation & payment gateway order.
     */
    public function initiate(Request $request, PaymentGatewayManager $payments)
    {
        $user = $request->user() ?? auth('api')->user();
        if (! $user) {
            return response()->json(['message' => 'Please sign in to make a donation.'], 401);
        }

        $validated = $request->validate([
            'amount' => 'required|numeric|min:1|max:10000000',
            'purpose' => 'required|string|max:120',
            'payment_method' => 'nullable|in:upi',
            'donor_name' => 'nullable|string|max:150',
            'donor_email' => 'nullable|email|max:150',
            'donor_phone' => 'nullable|string|max:40',
            'notes' => 'nullable|string|max:500',
            'return_url' => 'nullable|string|max:500',
        ]);

        $driverName = $payments->activeDriverName();
        $currency = PaymentConfig::currency();
        $amount = round((float) $validated['amount'], 2);

        $donation = Donation::create([
            'receipt_number' => Donation::generateReceiptNumber(),
            'user_id' => $user->id,
            'donor_name' => trim($validated['donor_name'] ?? '') ?: ($user->name ?? 'Supporter'),
            'donor_email' => $validated['donor_email'] ?? $user->email,
            'donor_phone' => $validated['donor_phone'] ?? $user->mobile,
            'purpose' => trim($validated['purpose']),
            'amount' => $amount,
            'currency' => $currency,
            'payment_method' => 'upi',
            'gateway' => $driverName,
            'status' => 'pending',
            'notes' => isset($validated['notes']) ? trim($validated['notes']) : null,
            'donated_at' => now(),
        ]);

        try {
            $order = $payments->driver($driverName)->createOrder(
                $amount,
                $currency,
                $donation->receipt_number,
                [
                    'type' => 'donation',
                    'donation_id' => $donation->id,
                    'receipt_number' => $donation->receipt_number,
                    'purpose' => $donation->purpose,
                    'donor_name' => $donation->donor_name,
                ],
            );
        } catch (PaymentException $e) {
            $donation->update(['status' => 'failed']);

            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }

        $donation->update([
            'gateway_order_id' => $order->gatewayOrderId,
            'gateway_payload' => $order->payload,
        ]);

        $hostedUrl = $driverName === 'razorpay'
            ? $this->buildHostedUrl('donation', $donation->id, $validated['return_url'] ?? null, $request)
            : null;

        return response()->json([
            'donation' => $this->serialize($donation->refresh()),
            'payment' => [
                'gateway' => $driverName,
                'gateway_order_id' => $order->gatewayOrderId,
                'amount' => $amount,
                'amount_paise' => (int) round($amount * 100),
                'currency' => $currency,
                'reference' => $donation->receipt_number,
                'upi_id' => $driverName === 'upi' ? ($order->payload['upi_id'] ?? PaymentConfig::upiId()) : null,
                'upi_payee_name' => $driverName === 'upi' ? ($order->payload['upi_payee_name'] ?? PaymentConfig::upiPayeeName()) : null,
                'upi_uri' => $driverName === 'upi' ? ($order->payload['upi_uri'] ?? null) : null,
                'key_id' => $driverName === 'razorpay' ? PaymentConfig::razorpayKeyId() : null,
                'hosted_checkout_url' => $hostedUrl,
            ],
        ], 201);
    }

    /**
     * Step 2 of gateway payment: verify signature & capture payment, issuing the receipt.
     */
    public function verify(Request $request, string $id, PaymentGatewayManager $payments)
    {
        $user = $request->user() ?? auth('api')->user();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $donation = Donation::where('user_id', $user->id)->findOrFail($id);

        if ($donation->status === 'completed') {
            return response()->json([
                'message' => 'Thank you for your generous donation!',
                'data' => $this->serialize($donation),
            ]);
        }

        $validated = $request->validate([
            'utr' => 'nullable|string|max:120',
            'upi_reference' => 'nullable|string|max:120',
            'payment_reference' => 'nullable|string|max:120',
            'razorpay_payment_id' => 'nullable|string|max:191',
            'razorpay_order_id' => 'nullable|string|max:191',
            'razorpay_signature' => 'nullable|string|max:255',
            'gateway_payment_id' => 'nullable|string|max:191',
            'gateway_order_id' => 'nullable|string|max:191',
            'signature' => 'nullable|string|max:255',
            'method' => 'nullable|string|max:40',
        ]);

        $driverName = $donation->gateway ?: $payments->activeDriverName();

        try {
            $result = $payments->driver($driverName)->capture(
                (string) ($donation->gateway_order_id ?? ''),
                (float) $donation->amount,
                $validated + [
                    'currency' => $donation->currency ?: PaymentConfig::currency(),
                    'method' => $validated['method'] ?? $donation->payment_method,
                ],
            );
        } catch (PaymentException $e) {
            $donation->update(['status' => 'failed']);

            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }

        if (! $result->isSuccessful()) {
            $donation->update(['status' => 'failed']);

            return response()->json([
                'message' => $result->errorMessage ?: 'Payment could not be verified.',
            ], 422);
        }

        $resolvedMethod = in_array($result->method, ['upi', 'card', 'netbanking'], true)
            ? $result->method
            : $donation->payment_method;

        $donation->update([
            'status' => 'completed',
            'payment_method' => $resolvedMethod,
            'gateway_payment_id' => $result->gatewayPaymentId,
            'gateway_signature' => $result->signature,
            'gateway_payload' => $result->payload,
            'payment_reference' => $result->gatewayPaymentId ?: ('TXN-' . now()->format('ymdHis') . '-' . strtoupper(Str::random(4))),
            'donated_at' => now(),
        ]);

        return response()->json([
            'message' => 'Thank you for your generous donation!',
            'data' => $this->serialize($donation->refresh()),
        ]);
    }

    /**
     * Direct donation endpoint (supported in fake/test mode; Razorpay requires /initiate + /verify).
     */
    public function store(Request $request, PaymentGatewayManager $payments)
    {
        $user = $request->user() ?? auth('api')->user();
        if (! $user) {
            return response()->json(['message' => 'Please sign in to make a donation.'], 401);
        }

        if ($payments->activeDriverName() === 'razorpay') {
            return response()->json([
                'message' => 'Online payment gateway is active. Please initiate Razorpay checkout.',
            ], 422);
        }

        $validated = $request->validate([
            'amount' => 'required|numeric|min:1|max:10000000',
            'purpose' => 'required|string|max:120',
            'payment_method' => 'required|in:upi,card,netbanking',
            'donor_name' => 'nullable|string|max:150',
            'donor_email' => 'nullable|email|max:150',
            'donor_phone' => 'nullable|string|max:40',
            'payment_reference' => 'nullable|string|max:120',
            'notes' => 'nullable|string|max:500',
        ]);

        $reference = ! empty($validated['payment_reference'])
            ? trim($validated['payment_reference'])
            : 'TXN-' . now()->format('ymdHis') . '-' . strtoupper(Str::random(4));

        $donation = Donation::create([
            'receipt_number' => Donation::generateReceiptNumber(),
            'user_id' => $user->id,
            'donor_name' => trim($validated['donor_name'] ?? '') ?: ($user->name ?? 'Supporter'),
            'donor_email' => $validated['donor_email'] ?? $user->email,
            'donor_phone' => $validated['donor_phone'] ?? $user->mobile,
            'purpose' => trim($validated['purpose']),
            'amount' => round((float) $validated['amount'], 2),
            'currency' => PaymentConfig::currency(),
            'payment_method' => $validated['payment_method'],
            'gateway' => 'fake',
            'payment_reference' => $reference,
            'status' => 'completed',
            'notes' => isset($validated['notes']) ? trim($validated['notes']) : null,
            'donated_at' => now(),
        ]);

        return response()->json([
            'message' => 'Thank you for your generous donation!',
            'data' => $this->serialize($donation),
        ], 201);
    }

    public function show(Request $request, string $id)
    {
        $user = $request->user() ?? auth('api')->user();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $donation = Donation::where('user_id', $user->id)->findOrFail($id);

        return response()->json([
            'data' => $this->serialize($donation),
        ]);
    }

    private function buildHostedUrl(string $type, int $id, ?string $returnUrl, Request $request): string
    {
        $params = ['type' => $type, 'id' => $id];
        if (! empty($returnUrl)) {
            $params['return_url'] = $returnUrl;
        }

        // Preserve request scheme + host so mobile devices on LAN (e.g. 192.168.x.x:8000) get a reachable URL.
        $signedRelative = URL::temporarySignedRoute('payments.checkout.show', now()->addMinutes(30), $params, false);

        return rtrim($request->getSchemeAndHttpHost(), '/') . $signedRelative;
    }

    private function serialize(Donation $donation): array
    {
        return [
            'id' => $donation->id,
            'receipt_number' => $donation->receipt_number,
            'donor_name' => $donation->donor_name,
            'donor_email' => $donation->donor_email,
            'donor_phone' => $donation->donor_phone,
            'purpose' => $donation->purpose,
            'amount' => (float) $donation->amount,
            'currency' => $donation->currency ?: 'INR',
            'payment_method' => $donation->payment_method,
            'gateway' => $donation->gateway ?: 'fake',
            'gateway_order_id' => $donation->gateway_order_id,
            'gateway_payment_id' => $donation->gateway_payment_id,
            'payment_reference' => $donation->payment_reference,
            'status' => $donation->status,
            'notes' => $donation->notes,
            'donated_at' => $donation->donated_at?->toIso8601String(),
            'organization' => config('app.name', 'Jeah Worship'),
        ];
    }
}
