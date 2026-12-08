<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — Secure Payment</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, sans-serif;
            min-height: 100vh;
            background: linear-gradient(155deg, #07192d 0%, #0b3c6e 52%, #0b5fa8 100%);
            color: #f8fafc;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .card {
            width: 100%;
            max-width: 420px;
            background: #ffffff;
            color: #0f172a;
            border-radius: 24px;
            padding: 28px 24px;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.35);
            text-align: center;
        }
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 999px;
            background: #eff6ff;
            color: #0b5fa8;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            margin-bottom: 14px;
        }
        .badge.test {
            background: #fef3c7;
            color: #b45309;
        }
        h1 { font-size: 21px; font-weight: 800; color: #0f172a; }
        .sub { font-size: 13.5px; color: #64748b; margin-top: 4px; }
        .amount-box {
            margin: 22px 0;
            padding: 18px;
            border-radius: 18px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
        }
        .amount-label {
            font-size: 11px;
            font-weight: 700;
            color: #64748b;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }
        .amount-val {
            font-size: 34px;
            font-weight: 900;
            color: #0b5fa8;
            margin-top: 4px;
        }
        .ref {
            font-size: 11.5px;
            color: #94a3b8;
            margin-top: 6px;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        }
        .btn {
            width: 100%;
            border: none;
            border-radius: 14px;
            padding: 15px 18px;
            font-size: 15.5px;
            font-weight: 800;
            cursor: pointer;
            transition: transform 0.15s ease, opacity 0.15s ease;
        }
        .btn:active { transform: scale(0.985); }
        .btn:disabled { opacity: 0.6; cursor: not-allowed; }
        .btn-primary {
            background: linear-gradient(135deg, #0b5fa8 0%, #0d9488 100%);
            color: #ffffff;
        }
        .btn-ghost {
            background: transparent;
            color: #64748b;
            margin-top: 10px;
            font-size: 13.5px;
            font-weight: 700;
        }
        .status {
            margin-top: 14px;
            font-size: 13px;
            line-height: 1.5;
            min-height: 20px;
            color: #475569;
        }
        .status.error { color: #dc2626; font-weight: 600; }
        .status.ok { color: #059669; font-weight: 700; }
        .secure {
            margin-top: 18px;
            padding-top: 14px;
            border-top: 1px solid #f1f5f9;
            font-size: 11.5px;
            color: #94a3b8;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="badge {{ $gateway === 'razorpay' ? '' : 'test' }}">
            {{ $gateway === 'razorpay' ? 'Secured by Razorpay' : 'Test Payment Mode' }}
        </div>
        <h1>{{ $title }}</h1>
        <p class="sub">{{ $subtitle }}</p>

        <div class="amount-box">
            <div class="amount-label">Amount to pay</div>
            <div class="amount-val">
                {{ $currency === 'INR' ? '₹' : $currency . ' ' }}{{ number_format($amount, 2) }}
            </div>
            <div class="ref">Ref: {{ $reference }}</div>
        </div>

        <button id="payBtn" class="btn btn-primary" type="button">
            {{ $gateway === 'razorpay' ? 'Pay securely with Razorpay' : 'Simulate Successful Payment' }}
        </button>

        <button id="cancelBtn" class="btn btn-ghost" type="button">
            Cancel &amp; return to app
        </button>

        <div id="statusText" class="status"></div>

        <div class="secure">
            256-bit SSL encrypted · UPI · Cards · NetBanking · {{ $organization }}
        </div>
    </div>

    @if ($gateway === 'razorpay')
        <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    @endif

    <script>
        (function () {
            const cfg = {
                type: @json($type),
                recordId: @json($recordId),
                gateway: @json($gateway),
                keyId: @json($keyId),
                orderId: @json($orderId),
                amountPaise: @json($amountPaise),
                currency: @json($currency),
                organization: @json($organization),
                subtitle: @json($subtitle),
                prefillName: @json($prefillName),
                prefillEmail: @json($prefillEmail),
                prefillPhone: @json($prefillPhone),
                completeUrl: @json($completeUrl),
                returnUrl: @json($returnUrl),
                csrf: document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            };

            const payBtn = document.getElementById('payBtn');
            const cancelBtn = document.getElementById('cancelBtn');
            const statusText = document.getElementById('statusText');

            function setStatus(msg, cls) {
                statusText.textContent = msg || '';
                statusText.className = 'status' + (cls ? ' ' + cls : '');
            }

            function redirectWith(params) {
                if (!cfg.returnUrl) return;
                const sep = cfg.returnUrl.includes('?') ? '&' : '?';
                const query = new URLSearchParams(params).toString();
                window.location.href = cfg.returnUrl + sep + query;
            }

            async function verifyOnServer(payload) {
                payBtn.disabled = true;
                cancelBtn.disabled = true;
                setStatus('Verifying payment with server…');

                try {
                    const res = await fetch(cfg.completeUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': cfg.csrf
                        },
                        body: JSON.stringify(Object.assign({}, payload, {
                            return_url: cfg.returnUrl
                        }))
                    });

                    const json = await res.json();
                    if (!res.ok || !json.ok) {
                        throw new Error(json.message || 'Payment verification failed.');
                    }

                    setStatus('Payment verified! Returning to app…', 'ok');
                    if (json.redirect_url) {
                        window.location.href = json.redirect_url;
                    } else {
                        payBtn.textContent = 'Payment Completed';
                    }
                } catch (err) {
                    payBtn.disabled = false;
                    cancelBtn.disabled = false;
                    setStatus(err.message || 'Could not verify payment.', 'error');
                }
            }

            function launchRazorpay() {
                if (typeof Razorpay === 'undefined') {
                    setStatus('Could not load Razorpay Checkout. Please check your internet connection.', 'error');
                    return;
                }
                if (!cfg.keyId || !cfg.orderId) {
                    setStatus('Razorpay is not properly configured on the server.', 'error');
                    return;
                }

                setStatus('Opening Razorpay checkout…');
                const options = {
                    key: cfg.keyId,
                    amount: cfg.amountPaise,
                    currency: cfg.currency,
                    name: cfg.organization,
                    description: cfg.subtitle,
                    order_id: cfg.orderId,
                    prefill: {
                        name: cfg.prefillName,
                        email: cfg.prefillEmail,
                        contact: cfg.prefillPhone
                    },
                    theme: { color: '#0B5FA8' },
                    handler: function (response) {
                        verifyOnServer({
                            razorpay_payment_id: response.razorpay_payment_id,
                            razorpay_order_id: response.razorpay_order_id,
                            razorpay_signature: response.razorpay_signature
                        });
                    },
                    modal: {
                        ondismiss: function () {
                            setStatus('Payment window closed. Tap below to try again.');
                        }
                    }
                };

                const rzp = new Razorpay(options);
                rzp.on('payment.failed', function (resp) {
                    const desc = (resp && resp.error && resp.error.description) || 'Payment failed.';
                    setStatus(desc, 'error');
                });
                rzp.open();
            }

            payBtn.addEventListener('click', function () {
                if (cfg.gateway === 'razorpay') {
                    launchRazorpay();
                } else {
                    verifyOnServer({ method: 'upi' });
                }
            });

            cancelBtn.addEventListener('click', function () {
                if (cfg.returnUrl) {
                    redirectWith({ status: 'cancelled', type: cfg.type, id: String(cfg.recordId) });
                } else {
                    window.close();
                }
            });

            if (cfg.gateway === 'razorpay') {
                window.addEventListener('load', function () {
                    setTimeout(launchRazorpay, 350);
                });
            }
        })();
    </script>
</body>
</html>
