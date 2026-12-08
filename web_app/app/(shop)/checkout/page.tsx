'use client';

import Link from 'next/link';
import { useCallback, useEffect, useState } from 'react';
import { api, Checkout, formatMoney, MarketplaceAddress, errorMessage } from '@/lib/api';
import { useAuth } from '@/contexts/AuthContext';
import { useCart } from '@/contexts/CartContext';
import { useToast } from '@/contexts/ToastContext';
import {
  IconArrowRight,
  IconBanknote,
  IconCheck,
  IconCreditCard,
  IconLock,
  IconMapPin,
  IconPlus,
  IconShield,
  IconShoppingBag,
  IconSmartphone,
} from '@/components/Icons';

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
  const { toast } = useToast();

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
      setForm({ ...EMPTY_ADDRESS });
      toast('Delivery address saved', 'success');
    } catch (err) {
      const msg = errorMessage(err, 'Could not save the address.');
      setError(msg);
      toast(msg, 'error');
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
      toast('Order placed successfully!', 'success');
      await refresh().catch(() => undefined);
    } catch (err) {
      const msg = errorMessage(err, 'The payment could not be completed.');
      setError(msg);
      toast(msg, 'error');
    } finally {
      setPlacing(false);
    }
  };

  if (!token) {
    return (
      <div className="shop-container">
        <div className="shop-empty">
          <div className="shop-empty-icon">
            <IconLock size={26} />
          </div>
          <h2>Sign in to checkout</h2>
          <p>Your cart is securely synced to your Jeah Worship account.</p>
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
          <span className="shop-success-mark">
            <IconCheck size={36} />
          </span>
          <h2>Order confirmed!</h2>
          <p>
            Thank you{user?.name ? `, ${user.name}` : ''}. Your order was routed per seller and is
            now being prepared for fulfilment.
          </p>

          <div className="shop-placed-orders">
            {placed.orders?.map((order) => (
              <div key={order.id}>
                <span className="muted">Order</span>
                <strong>{order.order_number}</strong>
                <span>{order.seller?.name || 'Seller'}</span>
                <strong>{formatMoney(order.total_amount)}</strong>
              </div>
            ))}
          </div>

          <div className="shop-detail-actions" style={{ justifyContent: 'center' }}>
            <Link href="/orders" className="shop-btn">
              <span>Track my orders</span>
              <IconArrowRight size={16} />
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
          <div className="shop-empty-icon">
            <IconShoppingBag size={28} />
          </div>
          <h2>Your cart is empty</h2>
          <p>Add a product before proceeding to checkout.</p>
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
          <h1>Secure checkout</h1>
          <p>Confirm your delivery address and preferred payment method.</p>
        </div>
      </div>

      {/* Visual Step Indicator */}
      <div className="shop-steps" aria-label="Checkout progress">
        <div className={`shop-step ${addressId ? 'done' : 'active'}`}>
          <span className="shop-step-num">
            {addressId ? <IconCheck size={12} /> : '1'}
          </span>
          <span>Delivery Address</span>
        </div>
        <div className={`shop-step ${addressId ? 'active' : ''}`}>
          <span className="shop-step-num">2</span>
          <span>Payment Method</span>
        </div>
        <div className="shop-step">
          <span className="shop-step-num">3</span>
          <span>Order Confirmation</span>
        </div>
      </div>

      {error && <div className="shop-alert">{error}</div>}

      <div className="shop-checkout-layout">
        <div>
          <section className="shop-panel">
            <div className="shop-panel-head">
              <h2>
                <IconMapPin size={18} />
                Delivery address
              </h2>
              {!showForm && addresses.length > 0 && (
                <button
                  type="button"
                  className="shop-btn shop-btn-ghost shop-btn-sm"
                  onClick={() => setShowForm(true)}
                >
                  <IconPlus size={14} />
                  <span>New address</span>
                </button>
              )}
            </div>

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
                    <span className="shop-address-icon">
                      <IconMapPin size={17} />
                    </span>
                    <span className="shop-address-copy">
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

                {showForm && (
                  <form className="shop-form" onSubmit={saveAddress}>
                    <div className="shop-form-grid">
                      <Field
                        label="Full name"
                        value={form.recipient_name}
                        onChange={(value) => setForm({ ...form, recipient_name: value })}
                        required
                      />
                      <Field
                        label="Phone"
                        value={form.phone}
                        onChange={(value) => setForm({ ...form, phone: value })}
                        required
                      />
                      <Field
                        label="Street / house"
                        value={form.line1}
                        onChange={(value) => setForm({ ...form, line1: value })}
                        required
                      />
                      <Field
                        label="Area / landmark"
                        value={form.area}
                        onChange={(value) => setForm({ ...form, area: value })}
                      />
                      <Field
                        label="City"
                        value={form.city}
                        onChange={(value) => setForm({ ...form, city: value })}
                        required
                      />
                      <Field
                        label="State"
                        value={form.state}
                        onChange={(value) => setForm({ ...form, state: value })}
                        required
                      />
                      <Field
                        label="Pincode"
                        value={form.pincode}
                        onChange={(value) => setForm({ ...form, pincode: value })}
                        required
                      />
                      <Field
                        label="Label"
                        value={form.label}
                        onChange={(value) => setForm({ ...form, label: value })}
                      />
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
            <h2>
              <IconCreditCard size={18} />
              Payment method
            </h2>
            {[
              {
                value: 'upi',
                label: 'UPI (GPay / PhonePe / Paytm)',
                hint: 'Instant payment via any UPI app',
                icon: <IconSmartphone size={18} />,
              },
              {
                value: 'card',
                label: 'Credit or Debit Card',
                hint: 'Visa, Mastercard, RuPay supported',
                icon: <IconCreditCard size={18} />,
              },
              {
                value: 'cod',
                label: 'Cash on Delivery',
                hint: 'Pay in cash when your order arrives',
                icon: <IconBanknote size={18} />,
              },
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
                <span className="shop-address-icon">{option.icon}</span>
                <span className="shop-address-copy">
                  <strong>{option.label}</strong>
                  <span className="muted">{option.hint}</span>
                </span>
              </label>
            ))}

            <label className="shop-field" style={{ marginTop: 14 }}>
              Order note (optional)
              <textarea
                value={notes}
                onChange={(event) => setNotes(event.target.value)}
                rows={3}
                placeholder="Any delivery instructions or church gate notes…"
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
            <IconLock size={15} />
            <span>{placing ? 'Processing…' : `Pay ${formatMoney(totals.total)}`}</span>
          </button>

          <div className="shop-summary-trust">
            <IconShield size={14} />
            <span>Encrypted checkout & buyer protection</span>
          </div>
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
