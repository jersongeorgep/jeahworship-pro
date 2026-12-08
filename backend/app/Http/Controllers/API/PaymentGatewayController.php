<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Checkout;
use App\Models\Donation;
use App\Models\PaymentTransaction;
use App\Services\Marketplace\CheckoutService;
use App\Services\Payment\Drivers\RazorpayPaymentGateway;
use App\Services\Payment\PaymentConfig;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentGatewayController extends Controller
{
    /**
     * GET /api/payments/config — public gateway summary (never exposes secrets).
     */
    public function config(): JsonResponse
    {
        return response()->json(PaymentConfig::publicSummary());
    }

    /**
     * POST /api/webhooks/razorpay — server-to-server Razorpay webhook listener.
     */
    public function razorpayWebhook(
        Request $request,
        RazorpayPaymentGateway $razorpay,
        CheckoutService $checkoutService,
    ): JsonResponse {
        $rawBody = $request->getContent();
        $signature = (string) $request->header('X-Razorpay-Signature', '');

        if (PaymentConfig::razorpayWebhookSecret() !== '') {
            if (! $razorpay->verifyWebhookSignature($rawBody, $signature)) {
                Log::warning('Razorpay webhook signature mismatch.');

                return response()->json(['message' => 'Invalid webhook signature.'], 400);
            }
        }

        $payload = json_decode($rawBody, true);
        if (! is_array($payload)) {
            return response()->json(['message' => 'Invalid JSON payload.'], 400);
        }

        $event = (string) ($payload['event'] ?? '');
        $entity = data_get($payload, 'payload.payment.entity', []);
        $orderId = (string) ($entity['order_id'] ?? '');
        $paymentId = (string) ($entity['id'] ?? '');
        $method = (string) ($entity['method'] ?? 'online');

        if ($orderId === '') {
            return response()->json(['received' => true, 'ignored' => 'missing_order_id']);
        }

        if ($event === 'payment.captured' || $event === 'order.paid') {
            $donation = Donation::where('gateway_order_id', $orderId)->first();
            if ($donation && $donation->status !== 'completed') {
                $resolvedMethod = in_array($method, ['upi', 'card', 'netbanking'], true)
                    ? $method
                    : $donation->payment_method;

                $donation->update([
                    'status' => 'completed',
                    'payment_method' => $resolvedMethod,
                    'gateway_payment_id' => $paymentId ?: $donation->gateway_payment_id,
                    'payment_reference' => $paymentId ?: $donation->payment_reference,
                    'gateway_payload' => $entity,
                    'donated_at' => $donation->donated_at ?? now(),
                ]);

                return response()->json(['received' => true, 'handled' => 'donation', 'id' => $donation->id]);
            }

            $tx = PaymentTransaction::where('gateway_order_id', $orderId)->latest('id')->first();
            if ($tx && $tx->checkout_id) {
                $checkout = Checkout::with('buyer')->find($tx->checkout_id);
                if ($checkout && $checkout->status === 'pending' && $checkout->buyer) {
                    try {
                        $checkoutService->pay($checkout->buyer, $checkout, [
                            'razorpay_payment_id' => $paymentId,
                            'razorpay_order_id' => $orderId,
                            'method' => $method,
                        ]);
                    } catch (\Throwable $e) {
                        Log::error('Webhook checkout settlement error: ' . $e->getMessage(), [
                            'checkout_id' => $checkout->id,
                        ]);
                    }
                }

                return response()->json(['received' => true, 'handled' => 'checkout', 'id' => $tx->checkout_id]);
            }
        }

        if ($event === 'payment.failed') {
            $donation = Donation::where('gateway_order_id', $orderId)->first();
            if ($donation && $donation->status === 'pending') {
                $donation->update([
                    'status' => 'failed',
                    'gateway_payment_id' => $paymentId ?: $donation->gateway_payment_id,
                    'gateway_payload' => $entity,
                ]);
            }

            $tx = PaymentTransaction::where('gateway_order_id', $orderId)->latest('id')->first();
            if ($tx && $tx->status === 'created') {
                $tx->update([
                    'status' => 'failed',
                    'gateway_payment_id' => $paymentId ?: $tx->gateway_payment_id,
                    'error_message' => (string) ($entity['error_description'] ?? 'Payment failed.'),
                    'payload' => $entity,
                ]);
            }
        }

        return response()->json(['received' => true, 'event' => $event]);
    }
}
