<?php

namespace App\Http\Controllers;

use App\Models\Checkout;
use App\Models\Donation;
use App\Models\PaymentTransaction;
use App\Services\Marketplace\CheckoutService;
use App\Services\Payment\PaymentConfig;
use App\Services\Payment\PaymentException;
use App\Services\Payment\PaymentGatewayManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Signed Hosted Payment Checkout pages for Mobile WebBrowser (Expo Go compatible)
 * and fallback browser checkout.
 */
class PaymentCheckoutController extends Controller
{
    public function show(Request $request, string $type, int $id)
    {
        if (! $request->hasValidSignature(false)) {
            abort(403, 'This payment session link has expired or is invalid.');
        }

        $returnUrl = (string) $request->query('return_url', '');
        $completeUrl = rtrim($request->getSchemeAndHttpHost(), '/') . URL::temporarySignedRoute(
            'payments.checkout.complete',
            now()->addMinutes(30),
            ['type' => $type, 'id' => $id],
            false,
        );

        if ($type === 'donation') {
            $donation = Donation::findOrFail($id);

            if ($donation->status === 'completed') {
                return $this->alreadyCompletedResponse($returnUrl, 'donation', $donation->id, $donation->receipt_number);
            }

            return view('payments.razorpay-checkout', [
                'type' => 'donation',
                'recordId' => $donation->id,
                'title' => 'Support Jeah Worship',
                'subtitle' => $donation->purpose,
                'reference' => $donation->receipt_number,
                'amount' => (float) $donation->amount,
                'amountPaise' => (int) round(((float) $donation->amount) * 100),
                'currency' => $donation->currency ?: PaymentConfig::currency(),
                'gateway' => $donation->gateway ?: PaymentConfig::driver(),
                'keyId' => PaymentConfig::razorpayKeyId(),
                'orderId' => (string) $donation->gateway_order_id,
                'prefillName' => (string) ($donation->donor_name ?? ''),
                'prefillEmail' => (string) ($donation->donor_email ?? ''),
                'prefillPhone' => (string) ($donation->donor_phone ?? ''),
                'completeUrl' => $completeUrl,
                'returnUrl' => $returnUrl,
                'organization' => config('app.name', 'Jeah Worship'),
            ]);
        }

        if ($type === 'checkout') {
            $checkout = Checkout::with('buyer')->findOrFail($id);
            $transaction = PaymentTransaction::where('checkout_id', $checkout->id)->latest('id')->first();

            if ($checkout->status === 'paid') {
                return $this->alreadyCompletedResponse($returnUrl, 'checkout', $checkout->id, $checkout->reference);
            }

            $address = is_array($checkout->address_snapshot) ? $checkout->address_snapshot : [];

            return view('payments.razorpay-checkout', [
                'type' => 'checkout',
                'recordId' => $checkout->id,
                'title' => 'Jeah Worship Store',
                'subtitle' => 'Marketplace Order #' . substr($checkout->reference, 0, 8),
                'reference' => $checkout->reference,
                'amount' => (float) $checkout->total_amount,
                'amountPaise' => (int) round(((float) $checkout->total_amount) * 100),
                'currency' => PaymentConfig::currency(),
                'gateway' => (string) ($transaction?->gateway ?: PaymentConfig::driver()),
                'keyId' => PaymentConfig::razorpayKeyId(),
                'orderId' => (string) ($transaction?->gateway_order_id ?? ''),
                'prefillName' => (string) ($address['recipient_name'] ?? $checkout->buyer?->name ?? ''),
                'prefillEmail' => (string) ($checkout->buyer?->email ?? ''),
                'prefillPhone' => (string) ($address['phone'] ?? $checkout->buyer?->mobile ?? ''),
                'completeUrl' => $completeUrl,
                'returnUrl' => $returnUrl,
                'organization' => config('app.name', 'Jeah Worship'),
            ]);
        }

        abort(404);
    }

    public function complete(
        Request $request,
        string $type,
        int $id,
        PaymentGatewayManager $payments,
        CheckoutService $checkoutService,
    ): JsonResponse {
        if (! $request->hasValidSignature(false)) {
            return response()->json(['message' => 'Payment session expired.'], 403);
        }

        $data = $request->validate([
            'razorpay_payment_id' => 'nullable|string|max:191',
            'razorpay_order_id' => 'nullable|string|max:191',
            'razorpay_signature' => 'nullable|string|max:255',
            'method' => 'nullable|string|max:40',
            'return_url' => 'nullable|string|max:500',
        ]);

        $returnUrl = (string) ($data['return_url'] ?? '');

        if ($type === 'donation') {
            $donation = Donation::findOrFail($id);

            if ($donation->status !== 'completed') {
                $driverName = $donation->gateway ?: $payments->activeDriverName();

                try {
                    $result = $payments->driver($driverName)->capture(
                        (string) ($donation->gateway_order_id ?? ''),
                        (float) $donation->amount,
                        $data + ['currency' => $donation->currency ?: PaymentConfig::currency()],
                    );
                } catch (PaymentException $e) {
                    $donation->update(['status' => 'failed']);

                    return response()->json([
                        'ok' => false,
                        'message' => $e->getMessage(),
                        'redirect_url' => $this->appendQuery($returnUrl, [
                            'status' => 'failed',
                            'type' => 'donation',
                            'id' => $donation->id,
                            'error' => $e->getMessage(),
                        ]),
                    ], 422);
                }

                if (! $result->isSuccessful()) {
                    $donation->update(['status' => 'failed']);

                    return response()->json([
                        'ok' => false,
                        'message' => $result->errorMessage ?: 'Payment verification failed.',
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
            }

            return response()->json([
                'ok' => true,
                'status' => 'completed',
                'receipt_number' => $donation->receipt_number,
                'redirect_url' => $this->appendQuery($returnUrl, [
                    'status' => 'success',
                    'type' => 'donation',
                    'id' => $donation->id,
                    'payment_id' => (string) $donation->gateway_payment_id,
                ]),
            ]);
        }

        if ($type === 'checkout') {
            $checkout = Checkout::with('buyer')->findOrFail($id);

            if ($checkout->status !== 'paid') {
                try {
                    $checkoutService->pay($checkout->buyer, $checkout, $data);
                } catch (\Throwable $e) {
                    return response()->json([
                        'ok' => false,
                        'message' => $e->getMessage(),
                        'redirect_url' => $this->appendQuery($returnUrl, [
                            'status' => 'failed',
                            'type' => 'checkout',
                            'id' => $checkout->id,
                            'error' => $e->getMessage(),
                        ]),
                    ], 422);
                }
            }

            $checkout->refresh();

            return response()->json([
                'ok' => true,
                'status' => 'paid',
                'reference' => $checkout->reference,
                'redirect_url' => $this->appendQuery($returnUrl, [
                    'status' => 'success',
                    'type' => 'checkout',
                    'id' => $checkout->id,
                    'payment_id' => (string) $checkout->payment_reference,
                ]),
            ]);
        }

        return response()->json(['message' => 'Unknown checkout type.'], 404);
    }

    private function alreadyCompletedResponse(string $returnUrl, string $type, int $id, string $ref)
    {
        if ($returnUrl !== '') {
            return redirect()->away($this->appendQuery($returnUrl, [
                'status' => 'success',
                'type' => $type,
                'id' => $id,
            ]));
        }

        return response(
            '<html><body style="font-family:system-ui;display:flex;align-items:center;justify-content:center;min-height:100vh;background:#0f172a;color:#fff"><div style="text-align:center"><h2>Payment already completed</h2><p>Reference: '.e($ref).'</p></div></body></html>'
        );
    }

    private function appendQuery(string $url, array $params): string
    {
        if ($url === '') {
            return '';
        }

        $sep = str_contains($url, '?') ? '&' : '?';

        return $url . $sep . http_build_query($params);
    }
}
