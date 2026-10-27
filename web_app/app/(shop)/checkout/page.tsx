'use client';

import Link from 'next/link';
import { useCallback, useEffect, useState } from 'react';
import { api, Checkout, formatMoney, MarketplaceAddress, errorMessage } from '@/lib/api';
import { useAuth } from '@/contexts/AuthContext';
import { useCart } from '@/contexts/CartContext';

const EMPTY_ADDRESS = {
  label: 'Home',
  recipient_name: '',
  phone: '',
  line1: '',
  line2: '',
  area: '',
  city: '',
  state: '',
  pincode: '',
  is_default: true,
};

export default function CheckoutPage() {
  const { token, user } = useAuth();
  const { items, totals, refresh, loading: cartLoading } = useCart();

  const [addresses, setAddresses] = useState<MarketplaceAddress[]>([]);
  const [addressId, setAddressId] = useState<number | null>(null);
  const [showForm, setShowForm] = useState(false);
  const [form, setForm] = useState({ ...EMPTY_ADDRESS });
  const [paymentMethod, setPaymentMethod] = useState('upi');
  const [notes, setNotes] = useState('');
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [placing, setPlacing] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [placed, setPlaced] = useState<Checkout | null>(null);

  const loadAddresses = useCallback(async () => {
    setLoading(true);
    try {
      const list = await api.addresses();
      setAddresses(list);
      const preferred = list.find((address) => address.is_default) ?? list[0];
      setAddressId(preferred?.id ?? null);
      setShowForm(list.length === 0);
    } catch (err) {
      setError(errorMessage(err, 'Could not load your addresses.'));
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    if (token) loadAddresses();
  }, [token, loadAddresses]);

  const saveAddress = async (event: React.FormEvent) => {
    event.preventDefault();
    setSaving(true);
    setError(null);
    try {
      const address = await api.createAddress(form);
      const list = await api.addresses();
      setAddresses(list);
      setAddressId(address.id);
      setShowForm(false);
    } catch (err) {
      setError(errorMessage(err, 'Could not save the address.'));
    } finally {
      setSaving(false);
    }
  };

  const placeOrder = async () => {
    if (!addressId) {
      setError('Please choose a delivery address.');
      return;
    }

    setPlacing(true);
    setError(null);
    try {
      const result = await api.createCheckout({
        address_id: addressId,
        payment_method: paymentMethod,
        notes: notes || undefined,
      });
      const checkout = await api.payCheckout(result.checkout.id, paymentMethod);
      setPlaced(checkout);
      await refresh().catch(() => undefined);
    } catch (err) {
      setError(errorMessage(err, 'The payment could not be completed.'));
    } finally {
      setPlacing(false);
    }
  };

  if (!token) {
    return (
      <div className="shop-container">
        <div className="shop-empty">
          <h2>Sign in to checkout</h2>
          <p>Your cart is saved to your account.</p>
          <Link href="/login?redirect=/checkout" className="shop-btn">
            Sign in
          </Link>
        </div>
      </div>
    );
  }

  if (placed) {
    return (
      <div className="shop-container">
        <div className="shop-empty">
          <span className="shop-success-mark">✓</span>
          <h2>Order confirmed</h2>
          <p>
            Thank you{user?.name ? `, ${user.name}` : ''}. Your order was split per seller and is now
            with them for fulfilment.
          </p>

          <div className="shop-placed-orders">
            {placed.orders?.map((order) => (
              <div key={order.id}>
                <span className="muted">Order</span>
                <strong>{order.order_number}</strong>
                <span>{order.seller?.name || 'Seller'}</span>
                <span>{formatMoney(order.total_amount)}</span>
              </div>
            ))}
          </div>

          <div className="shop-detail-actions" style={{ justifyContent: 'center' }}>
            <Link href="/orders" className="shop-btn">
              View my orders
            </Link>
            <Link href="/marketplace" className="shop-btn shop-btn-outline">
              Continue shopping
            </Link>
          </div>
        </div>
      </div>
    );
  }

  if (!cartLoading && items.length === 0) {
    return (
      <div className="shop-container">
        <div className="shop-empty">
          <h2>Your cart is empty</h2>
          <p>Add a product before checking out.</p>
          <Link href="/marketplace" className="shop-btn">
            Start shopping
          </Link>
        </div>
      </div>
    );
  }

  return (
    <div className="shop-container">
      <div className="shop-page-head">
        <div>
          <h1>Checkout</h1>
          <p>Deliver to your address and pay securely.</p>
        </div>
      </div>

      {error && <div className="shop-alert">{error}</div>}

      <div className="shop-checkout-layout">
        <div>
          <section className="shop-panel">
            <h2>Delivery address</h2>

            {loading ? (
              <div className="shop-skeleton" style={{ height: 120 }} />
            ) : (
              <>
                {addresses.map((address) => (
                  <label
                    key={address.id}
                    className={`shop-address ${addressId === address.id ? 'active' : ''}`}
                  >
                    <input
                      type="radio"
                      name="address"
                      checked={addressId === address.id}
                      onChange={() => setAddressId(address.id)}
                    />
                    <span>
                      <strong>
                        {address.recipient_name}
                        {address.label ? ` · ${address.label}` : ''}
                      </strong>
                      <span>
                        {address.line1}
                        {address.line2 ? `, ${address.line2}` : ''}
                      </span>
                      <span>
                        {address.city}, {address.state} — {address.pincode}
                      </span>
                      <span className="muted">{address.phone}</span>
                    </span>
                  </label>
                ))}

                {!showForm && (
                  <button
                    type="button"
                    className="shop-btn shop-btn-ghost"
                    onClick={() => setShowForm(true)}
                  >
                    + Add a new address
                  </button>
                )}

                {showForm && (
                  <form className="shop-form" onSubmit={saveAddress}>
                    <div className="shop-form-grid">
                      <Field label="Full name" value={form.recipient_name} onChange={(value) => setForm({ ...form, recipient_name: value })} required />
                      <Field label="Phone" value={form.phone} onChange={(value) => setForm({ ...form, phone: value })} required />
                      <Field label="Street / house" value={form.line1} onChange={(value) => setForm({ ...form, line1: value })} required />
                      <Field label="Area / landmark" value={form.area} onChange={(value) => setForm({ ...form, area: value })} />
                      <Field label="City" value={form.city} onChange={(value) => setForm({ ...form, city: value })} required />
                      <Field label="State" value={form.state} onChange={(value) => setForm({ ...form, state: value })} required />
                      <Field label="Pincode" value={form.pincode} onChange={(value) => setForm({ ...form, pincode: value })} required />
                      <Field label="Label" value={form.label} onChange={(value) => setForm({ ...form, label: value })} />
                    </div>

                    <div className="shop-detail-actions">
                      {addresses.length > 0 && (
                        <button
                          type="button"
                          className="shop-btn shop-btn-ghost"
                          onClick={() => setShowForm(false)}
                        >
                          Cancel
                        </button>
                      )}
                      <button type="submit" className="shop-btn" disabled={saving}>
                        {saving ? 'Saving…' : 'Save address'}
                      </button>
                    </div>
                  </form>
                )}
              </>
            )}
          </section>

          <section className="shop-panel">
            <h2>Payment method</h2>
            {[
              { value: 'upi', label: 'UPI (GPay / PhonePe)', hint: 'Pay using any UPI app' },
              { value: 'card', label: 'Credit / debit card', hint: 'Visa, Mastercard, RuPay' },
              { value: 'cod', label: 'Cash on delivery', hint: 'Pay when the order arrives' },
            ].map((option) => (
              <label
                key={option.value}
                className={`shop-address ${paymentMethod === option.value ? 'active' : ''}`}
              >
                <input
                  type="radio"
                  name="payment"
                  checked={paymentMethod === option.value}
                  onChange={() => setPaymentMethod(option.value)}
                />
                <span>
                  <strong>{option.label}</strong>
                  <span className="muted">{option.hint}</span>
                </span>
              </label>
            ))}

            <label className="shop-field">
              Order note (optional)
              <textarea
                value={notes}
                onChange={(event) => setNotes(event.target.value)}
                rows={3}
                placeholder="Delivery instructions…"
              />
            </label>
          </section>
        </div>

        <aside className="shop-summary">
          <h2>Order summary</h2>
          {items.map((item) => (
            <div key={item.cart_item_id} className="shop-summary-row">
              <span>
                {item.quantity} × {item.name}
              </span>
              <span>{formatMoney(item.line_total)}</span>
            </div>
          ))}

          <div className="shop-summary-divider" />

          <div className="shop-summary-row">
            <span>Subtotal</span>
            <span>{formatMoney(totals.subtotal)}</span>
          </div>
          {totals.discount > 0 && (
            <div className="shop-summary-row">
              <span>Discount</span>
              <span>−{formatMoney(totals.discount)}</span>
            </div>
          )}
          <div className="shop-summary-row">
            <span>Shipping</span>
            <span>{totals.shipping > 0 ? formatMoney(totals.shipping) : 'Free'}</span>
          </div>
          <div className="shop-summary-row">
            <span>Service fee</span>
            <span>{formatMoney(totals.buyer_fee)}</span>
          </div>
          {totals.tax > 0 && (
            <div className="shop-summary-row">
              <span>Tax</span>
              <span>{formatMoney(totals.tax)}</span>
            </div>
          )}

          <div className="shop-summary-total">
            <span>Total</span>
            <strong>{formatMoney(totals.total)}</strong>
          </div>

          <button
            type="button"
            className="shop-btn shop-btn-block"
            disabled={placing || !addressId || items.length === 0}
            onClick={placeOrder}
          >
            {placing ? 'Processing…' : `Pay ${formatMoney(totals.total)}`}
          </button>
        </aside>
      </div>
    </div>
  );
}

function Field({
  label,
  value,
  onChange,
  required,
}: {
  label: string;
  value: string;
  onChange: (value: string) => void;
  required?: boolean;
}) {
  return (
    <label className="shop-field">
      {label}
      <input value={value} onChange={(event) => onChange(event.target.value)} required={required} />
    </label>
  );
}
