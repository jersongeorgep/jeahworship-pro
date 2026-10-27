'use client';

import Link from 'next/link';
import { useCallback, useEffect, useState } from 'react';
import { api, formatMoney, MarketplaceOrder, Paginated, errorMessage } from '@/lib/api';
import { useAuth } from '@/contexts/AuthContext';

const FILTERS = [
  { value: '', label: 'All' },
  { value: 'pending', label: 'Pending' },
  { value: 'shipped', label: 'Shipped' },
  { value: 'delivered', label: 'Delivered' },
  { value: 'cancelled', label: 'Cancelled' },
];

export default function OrdersPage() {
  const { token } = useAuth();
  const [orders, setOrders] = useState<MarketplaceOrder[]>([]);
  const [meta, setMeta] = useState<Paginated<MarketplaceOrder> | null>(null);
  const [status, setStatus] = useState('');
  const [page, setPage] = useState(1);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const load = useCallback(async () => {
    if (!token) {
      setLoading(false);
      return;
    }

    setLoading(true);
    setError(null);
    try {
      const response = await api.orders({ status: status || undefined, page, per_page: 12 });
      setOrders(response.data);
      setMeta(response);
    } catch (err) {
      setError(errorMessage(err, 'Could not load your orders.'));
    } finally {
      setLoading(false);
    }
  }, [token, status, page]);

  useEffect(() => {
    load();
  }, [load]);

  if (!token) {
    return (
      <div className="shop-container">
        <div className="shop-empty">
          <h2>Sign in to view orders</h2>
          <Link href="/login?redirect=/orders" className="shop-btn">
            Sign in
          </Link>
        </div>
      </div>
    );
  }

  return (
    <div className="shop-container">
      <div className="shop-page-head">
        <div>
          <h1>My orders</h1>
          <p>Track every seller shipment in one place.</p>
        </div>
      </div>

      <div className="shop-chips" style={{ marginBottom: 20 }}>
        {FILTERS.map((filter) => (
          <button
            key={filter.value}
            type="button"
            className={`shop-chip ${status === filter.value ? 'active' : ''}`}
            onClick={() => {
              setStatus(filter.value);
              setPage(1);
            }}
          >
            {filter.label}
          </button>
        ))}
      </div>

      {error && <div className="shop-alert">{error}</div>}

      {loading ? (
        <div className="shop-stack">
          <div className="shop-skeleton" style={{ height: 120 }} />
          <div className="shop-skeleton" style={{ height: 120 }} />
        </div>
      ) : orders.length === 0 ? (
        <div className="shop-empty">
          <h2>No orders yet</h2>
          <p>Your purchases will appear here.</p>
          <Link href="/marketplace" className="shop-btn">
            Start shopping
          </Link>
        </div>
      ) : (
        <>
          <div className="shop-stack">
            {orders.map((order) => (
              <Link key={order.id} href={`/orders/${order.id}`} className="shop-order-card">
                <div>
                  <span className="muted">Order</span>
                  <strong>{order.order_number.slice(0, 13)}…</strong>
                  <span className="muted">
                    {order.created_at?.slice(0, 10)} · {order.seller?.name || 'Seller'}
                  </span>
                </div>
                <div>
                  <span className={`shop-status ${order.status}`}>{order.status}</span>
                  <span className="muted">{order.payment_status}</span>
                </div>
                <div>
                  <strong>{formatMoney(order.total_amount)}</strong>
                  <span className="muted">
                    {order.items?.length ?? 0} item{(order.items?.length ?? 0) === 1 ? '' : 's'}
                  </span>
                </div>
                <span className="shop-chevron">›</span>
              </Link>
            ))}
          </div>

          {meta && meta.last_page > 1 && (
            <div className="shop-pagination">
              <button
                type="button"
                className="shop-btn shop-btn-ghost"
                disabled={page <= 1}
                onClick={() => setPage((current) => current - 1)}
              >
                Previous
              </button>
              <span>
                Page {meta.current_page} of {meta.last_page}
              </span>
              <button
                type="button"
                className="shop-btn shop-btn-ghost"
                disabled={page >= meta.last_page}
                onClick={() => setPage((current) => current + 1)}
              >
                Next
              </button>
            </div>
          )}
        </>
      )}
    </div>
  );
}
