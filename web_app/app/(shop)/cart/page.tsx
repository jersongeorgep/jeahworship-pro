'use client';

import Link from 'next/link';
import { useState } from 'react';
import { formatMoney, errorMessage } from '@/lib/api';
import { useAuth } from '@/contexts/AuthContext';
import { useCart } from '@/contexts/CartContext';

export default function CartPage() {
  const { token } = useAuth();
  const { items, totals, loading, itemCount, updateQuantity, removeItem } = useCart();
  const [busyId, setBusyId] = useState<number | null>(null);
  const [error, setError] = useState<string | null>(null);

  const change = async (cartItemId: number, quantity: number) => {
    setBusyId(cartItemId);
    setError(null);
    try {
      await updateQuantity(cartItemId, quantity);
    } catch (err) {
      setError(errorMessage(err, 'Could not update the quantity.'));
    } finally {
      setBusyId(null);
    }
  };

  const remove = async (cartItemId: number) => {
    setBusyId(cartItemId);
    setError(null);
    try {
      await removeItem(cartItemId);
    } catch (err) {
      setError(errorMessage(err, 'Could not remove the item.'));
    } finally {
      setBusyId(null);
    }
  };

  if (!token) {
    return (
      <div className="shop-container">
        <div className="shop-empty">
          <h2>Your cart is waiting</h2>
          <p>Sign in to see your cart and continue to checkout.</p>
          <Link href="/login?redirect=/cart" className="shop-btn">
            Sign in
          </Link>
        </div>
      </div>
    );
  }

  if (loading && items.length === 0) {
    return (
      <div className="shop-container">
        <div className="shop-cart-layout">
          <div className="shop-skeleton" style={{ height: 320 }} />
          <div className="shop-skeleton" style={{ height: 220 }} />
        </div>
      </div>
    );
  }

  if (items.length === 0) {
    return (
      <div className="shop-container">
        <div className="shop-empty">
          <h2>Your cart is empty</h2>
          <p>Browse the marketplace and add the products you need.</p>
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
          <h1>Shopping cart</h1>
          <p>
            {itemCount} item{itemCount === 1 ? '' : 's'} across your sellers
          </p>
        </div>
        <Link href="/orders" className="shop-btn shop-btn-ghost">
          My orders
        </Link>
      </div>

      {error && <div className="shop-alert">{error}</div>}

      <div className="shop-cart-layout">
        <div className="shop-cart-list">
          {items.map((item) => (
            <div key={item.cart_item_id} className="shop-cart-item">
              <div className="shop-cart-thumb">
                {item.image ? (
                  // eslint-disable-next-line @next/next/no-img-element
                  <img src={item.image} alt={item.name} />
                ) : (
                  <span className="shop-card-placeholder">JW</span>
                )}
              </div>

              <div className="shop-cart-info">
                <Link href={`/marketplace/products/${item.product_id}`}>{item.name}</Link>
                {item.variation && <span className="muted">{item.variation}</span>}
                <span className="muted">Seller #{item.seller_id}</span>
                <strong>{formatMoney(item.unit_price)}</strong>
              </div>

              <div className="shop-stepper">
                <button
                  type="button"
                  disabled={busyId === item.cart_item_id}
                  onClick={() => change(item.cart_item_id, item.quantity - 1)}
                >
                  −
                </button>
                <span>{busyId === item.cart_item_id ? '…' : item.quantity}</span>
                <button
                  type="button"
                  disabled={busyId === item.cart_item_id || item.quantity >= item.available_stock}
                  onClick={() => change(item.cart_item_id, item.quantity + 1)}
                >
                  +
                </button>
              </div>

              <div className="shop-cart-line">{formatMoney(item.line_total)}</div>

              <button
                type="button"
                className="shop-link-danger"
                onClick={() => remove(item.cart_item_id)}
              >
                Remove
              </button>
            </div>
          ))}
        </div>

        <aside className="shop-summary">
          <h2>Order summary</h2>
          <Row label="Subtotal" value={formatMoney(totals.subtotal, totals.currency)} />
          {totals.discount > 0 && (
            <Row label="Discount" value={`−${formatMoney(totals.discount, totals.currency)}`} />
          )}
          <Row
            label="Shipping"
            value={totals.shipping > 0 ? formatMoney(totals.shipping, totals.currency) : 'Free'}
          />
          <Row label="Service fee" value={formatMoney(totals.buyer_fee, totals.currency)} />
          {totals.tax > 0 && <Row label="Tax" value={formatMoney(totals.tax, totals.currency)} />}
          <div className="shop-summary-total">
            <span>Total</span>
            <strong>{formatMoney(totals.total, totals.currency)}</strong>
          </div>
          <Link href="/checkout" className="shop-btn shop-btn-block">
            Checkout
          </Link>
          <Link href="/marketplace" className="shop-btn shop-btn-ghost shop-btn-block">
            Continue shopping
          </Link>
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
