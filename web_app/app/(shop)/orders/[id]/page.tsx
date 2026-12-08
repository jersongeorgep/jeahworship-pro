'use client';

import Link from 'next/link';
import { useCallback, useEffect, useState } from 'react';
import { useParams } from 'next/navigation';
import { api, formatMoney, MarketplaceOrder, errorMessage } from '@/lib/api';
import { useAuth } from '@/contexts/AuthContext';
import { useToast } from '@/contexts/ToastContext';
import {
  IconChevronRight,
  IconCopy,
  IconMapPin,
  IconPackage,
  IconTruck,
} from '@/components/Icons';

const CANCELLABLE = ['pending', 'accepted'];
const RETURNABLE = ['delivered'];
const STAGES = [
  { key: 'pending', label: 'Placed' },
  { key: 'processing', label: 'Preparing' },
  { key: 'shipped', label: 'Shipped' },
  { key: 'delivered', label: 'Delivered' },
];

function stageIndex(status: string): number {
  if (status === 'delivered') return 3;
  if (status === 'shipped') return 2;
  if (status === 'accepted' || status === 'processing') return 1;
  if (status === 'pending') return 0;
  return -1;
}

export default function OrderDetailPage() {
  const params = useParams<{ id: string }>();
  const { token } = useAuth();
  const { toast } = useToast();

  const [order, setOrder] = useState<MarketplaceOrder | null>(null);
  const [loading, setLoading] = useState(true);
  const [mode, setMode] = useState<'cancel' | 'return' | null>(null);
  const [reason, setReason] = useState('');
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const load = useCallback(async () => {
    if (!token) return;
    setLoading(true);
    try {
      setOrder(await api.order(params.id));
    } catch (err) {
      setError(errorMessage(err, 'Could not load this order.'));
    } finally {
      setLoading(false);
    }
  }, [params.id, token]);

  useEffect(() => {
    load();
  }, [load]);

  const copyText = async (value: string, label: string) => {
    try {
      await navigator.clipboard.writeText(value);
      toast(`${label} copied`, 'success');
    } catch {
      toast(`Could not copy ${label.toLowerCase()}`, 'error');
    }
  };

  const submit = async () => {
    if (!order) return;
    if (!reason.trim()) {
      setError('Please provide a reason.');
      return;
    }

    setBusy(true);
    setError(null);
    try {
      const updated =
        mode === 'return'
          ? await api.returnOrder(order.id, reason.trim())
          : await api.cancelOrder(order.id, reason.trim());
      setOrder((current) => (current ? { ...current, ...updated } : updated));
      toast(mode === 'return' ? 'Return requested' : 'Order cancelled', 'info');
      setMode(null);
      setReason('');
      await load();
    } catch (err) {
      const msg = errorMessage(err, 'The action could not be completed.');
      setError(msg);
      toast(msg, 'error');
    } finally {
      setBusy(false);
    }
  };

  if (!token) {
    return (
      <div className="shop-container">
        <div className="shop-empty">
          <div className="shop-empty-icon">
            <IconPackage size={28} />
          </div>
          <h2>Sign in to view this order</h2>
          <Link href={`/login?redirect=/orders/${params.id}`} className="shop-btn">
            Sign in
          </Link>
        </div>
      </div>
    );
  }

  if (loading) {
    return (
      <div className="shop-container">
        <div className="shop-skeleton" style={{ height: 400 }} />
      </div>
    );
  }

  if (!order) {
    return (
      <div className="shop-container">
        <div className="shop-empty">
          <h2>Order unavailable</h2>
          <p>{error || 'This order could not be found.'}</p>
          <Link href="/orders" className="shop-btn">
            Back to orders
          </Link>
        </div>
      </div>
    );
  }

  const activeStage = stageIndex(order.status);

  return (
    <div className="shop-container">
      <nav className="shop-crumbs" aria-label="Breadcrumb">
        <Link href="/orders">Orders</Link>
        <IconChevronRight size={14} />
        <span>{order.order_number}</span>
      </nav>

      {error && <div className="shop-alert">{error}</div>}

      <div className="shop-checkout-layout">
        <div>
          <section className="shop-panel">
            <div className="shop-order-head">
              <div>
                <span className="muted">Order number</span>
                <div className="shop-copy-row">
                  <strong>{order.order_number}</strong>
                  <button
                    type="button"
                    className="shop-copy-btn"
                    onClick={() => copyText(order.order_number, 'Order number')}
                  >
                    <IconCopy size={13} />
                    <span>Copy</span>
                  </button>
                </div>
                <span className="muted">
                  Placed {order.created_at?.slice(0, 10)} · {order.seller?.name || 'Seller'}
                </span>
              </div>
              <span className={`shop-status ${order.status}`}>{order.status}</span>
            </div>

            {activeStage >= 0 && (
              <div className="shop-progress-track" aria-label="Order progress">
                {STAGES.map((stage, idx) => (
                  <div
                    key={stage.key}
                    className={`shop-track-step ${idx <= activeStage ? 'done' : ''}`}
                  >
                    <div className="shop-track-bar" />
                    <span>{stage.label}</span>
                  </div>
                ))}
              </div>
            )}

            {order.tracking_number && (
              <div className="shop-callout">
                <div>
                  <span className="muted" style={{ display: 'inline-flex', alignItems: 'center', gap: 5 }}>
                    <IconTruck size={14} /> Shipment tracking
                  </span>
                  <div style={{ marginTop: 2 }}>
                    <strong>
                      {order.carrier ? `${order.carrier} · ` : ''}
                      {order.tracking_number}
                    </strong>
                  </div>
                </div>
                <button
                  type="button"
                  className="shop-copy-btn"
                  onClick={() => copyText(order.tracking_number!, 'Tracking number')}
                >
                  <IconCopy size={13} />
                  <span>Copy</span>
                </button>
              </div>
            )}
          </section>

          <section className="shop-panel">
            <h2>
              <IconPackage size={18} />
              Items
            </h2>
            {order.items?.map((item) => (
              <div key={item.id} className="shop-order-item">
                <div className="shop-cart-thumb">
                  {item.image ? (
                    // eslint-disable-next-line @next/next/no-img-element
                    <img src={item.image} alt={item.product_name} />
                  ) : (
                    <span className="shop-card-placeholder">JW</span>
                  )}
                </div>
                <div className="shop-cart-info">
                  <strong>{item.product_name}</strong>
                  <span className="muted">
                    {item.variation_name ? `${item.variation_name} · ` : ''}× {item.quantity}
                  </span>
                </div>
                <strong>{formatMoney(item.line_total)}</strong>
              </div>
            ))}
          </section>

          {order.address && (
            <section className="shop-panel">
              <h2>
                <IconMapPin size={18} />
                Delivery address
              </h2>
              <p>
                <strong>{order.address.recipient_name}</strong>
                <br />
                {order.address.line1}
                {order.address.line2 ? `, ${order.address.line2}` : ''}
                <br />
                {order.address.city}, {order.address.state} — {order.address.pincode}
                <br />
                {order.address.phone}
              </p>
            </section>
          )}

          {order.events && order.events.length > 0 && (
            <section className="shop-panel">
              <h2>Activity timeline</h2>
              <ol className="shop-timeline">
                {order.events.map((event) => (
                  <li key={event.id}>
                    <strong>{event.type}</strong>
                    {event.description && <span>{event.description}</span>}
                    <span className="muted">{event.created_at?.slice(0, 16).replace('T', ' ')}</span>
                  </li>
                ))}
              </ol>
            </section>
          )}

          {mode ? (
            <section className="shop-panel">
              <h2>{mode === 'return' ? 'Request a return' : 'Cancel this order'}</h2>
              <label className="shop-field">
                Reason
                <textarea
                  value={reason}
                  onChange={(event) => setReason(event.target.value)}
                  rows={3}
                  placeholder="Tell us why you're making this request…"
                />
              </label>
              <div className="shop-detail-actions">
                <button
                  type="button"
                  className="shop-btn shop-btn-ghost"
                  onClick={() => {
                    setMode(null);
                    setReason('');
                  }}
                >
                  Back
                </button>
                <button type="button" className="shop-btn" disabled={busy} onClick={submit}>
                  {busy ? 'Sending…' : 'Confirm'}
                </button>
              </div>
            </section>
          ) : (
            <div className="shop-detail-actions">
              {CANCELLABLE.includes(order.status) && (
                <button
                  type="button"
                  className="shop-btn shop-btn-danger"
                  onClick={() => setMode('cancel')}
                >
                  Cancel order
                </button>
              )}
              {RETURNABLE.includes(order.status) && (
                <button
                  type="button"
                  className="shop-btn shop-btn-outline"
                  onClick={() => setMode('return')}
                >
                  Request return
                </button>
              )}
            </div>
          )}
        </div>

        <aside className="shop-summary">
          <h2>Payment summary</h2>
          <Row label="Subtotal" value={formatMoney(order.subtotal)} />
          {order.discount_amount > 0 && (
            <Row label="Discount" value={`−${formatMoney(order.discount_amount)}`} />
          )}
          <Row
            label="Shipping"
            value={order.shipping_amount > 0 ? formatMoney(order.shipping_amount) : 'Free'}
          />
          <Row label="Service fee" value={formatMoney(order.buyer_fee_amount)} />
          {order.tax_amount > 0 && <Row label="Tax" value={formatMoney(order.tax_amount)} />}
          <div className="shop-summary-total">
            <span>Total paid</span>
            <strong>{formatMoney(order.total_amount)}</strong>
          </div>
          <p className="muted" style={{ textTransform: 'capitalize' }}>
            {order.payment_status} · {order.payment_method || '—'}
          </p>
        </aside>
      </div>
    </div>
  );
}

function Row({ label, value }: { label: string; value: string }) {
  return (
    <div className="shop-summary-row">
      <span>{label}</span>
      <span>{value}</span>
    </div>
  );
}
