'use client';

import Link from 'next/link';
import { useState } from 'react';
import { formatMoney, errorMessage } from '@/lib/api';
import { useAuth } from '@/contexts/AuthContext';
import { useCart } from '@/contexts/CartContext';
import { useToast } from '@/contexts/ToastContext';
import {
  IconArrowRight,
  IconMinus,
  IconPackage,
  IconPlus,
  IconShield,
  IconShoppingBag,
  IconTrash,
} from '@/components/Icons';

export default function CartPage() {
  const { token } = useAuth();
  const { items, totals, loading, itemCount, updateQuantity, removeItem, clear } = useCart();
  const { toast } = useToast();
  const [busyId, setBusyId] = useState<number | null>(null);
  const [clearing, setClearing] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const change = async (cartItemId: number, quantity: number) => {
    setBusyId(cartItemId);
    setError(null);
    try {
      await updateQuantity(cartItemId, quantity);
    } catch (err) {
      const msg = errorMessage(err, 'Could not update the quantity.');
      setError(msg);
      toast(msg, 'error');
    } finally {
      setBusyId(null);
    }
  };

  const remove = async (cartItemId: number, name: string) => {
    setBusyId(cartItemId);
    setError(null);
    try {
      await removeItem(cartItemId);
      toast(`Removed "${name}" from cart`, 'info');
    } catch (err) {
      const msg = errorMessage(err, 'Could not remove the item.');
      setError(msg);
      toast(msg, 'error');
    } finally {
      setBusyId(null);
    }
  };

  const handleClear = async () => {
    setClearing(true);
    setError(null);
    try {
      await clear();
      toast('Cart cleared', 'info');
    } catch (err) {
      const msg = errorMessage(err, 'Could not clear cart.');
      setError(msg);
      toast(msg, 'error');
    } finally {
      setClearing(false);
    }
  };

  if (!token) {
    return (
      <div className="shop-container">
        <div className="shop-empty">
          <div className="shop-empty-icon">
            <IconShoppingBag size={28} />
          </div>
          <h2>Your cart is waiting</h2>
          <p>Sign in to see your saved cart items and continue to checkout.</p>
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
          <div className="shop-skeleton" style={{ height: 240 }} />
        </div>
      </div>
    );
  }

  if (items.length === 0) {
    return (
      <div className="shop-container">
        <div className="shop-empty">
          <div className="shop-empty-icon">
            <IconShoppingBag size={28} />
          </div>
          <h2>Your cart is empty</h2>
          <p>Browse the marketplace and add Bibles, hymnals, or sanctuary gifts.</p>
          <Link href="/marketplace" className="shop-btn">
            <span>Start shopping</span>
            <IconArrowRight size={16} />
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
            {itemCount} item{itemCount === 1 ? '' : 's'} ready for checkout
          </p>
        </div>
        <div style={{ display: 'flex', gap: 10 }}>
          <button
            type="button"
            className="shop-btn shop-btn-ghost shop-btn-sm"
            disabled={clearing}
            onClick={handleClear}
          >
            <IconTrash size={14} />
            <span>{clearing ? 'Clearing…' : 'Clear cart'}</span>
          </button>
          <Link href="/orders" className="shop-btn shop-btn-ghost shop-btn-sm">
            <IconPackage size={15} />
            <span>My orders</span>
          </Link>
        </div>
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
                <strong>{formatMoney(item.unit_price)} each</strong>
              </div>

              <div className="shop-stepper">
                <button
                  type="button"
                  disabled={busyId === item.cart_item_id}
                  onClick={() => change(item.cart_item_id, item.quantity - 1)}
                  aria-label="Decrease quantity"
                >
                  <IconMinus size={14} />
                </button>
                <span>{busyId === item.cart_item_id ? '…' : item.quantity}</span>
                <button
                  type="button"
                  disabled={busyId === item.cart_item_id || item.quantity >= item.available_stock}
                  onClick={() => change(item.cart_item_id, item.quantity + 1)}
                  aria-label="Increase quantity"
                >
                  <IconPlus size={14} />
                </button>
              </div>

              <div className="shop-cart-line">{formatMoney(item.line_total)}</div>

              <button
                type="button"
                className="shop-icon-danger"
                onClick={() => remove(item.cart_item_id, item.name)}
                aria-label={`Remove ${item.name}`}
                title="Remove item"
              >
                <IconTrash size={16} />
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
            <span>Proceed to Checkout</span>
            <IconArrowRight size={16} />
          </Link>
          <Link href="/marketplace" className="shop-btn shop-btn-ghost shop-btn-block">
            Continue shopping
          </Link>
          <div className="shop-summary-trust">
            <IconShield size={14} />
            <span>Protected by Jeah Worship Buyer Guarantee</span>
          </div>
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
