'use client';

import { useEffect, useState } from 'react';
import Link from 'next/link';
import { useAuth } from '@/contexts/AuthContext';
import { useCart } from '@/contexts/CartContext';
import { useToast } from '@/contexts/ToastContext';
import { formatMoney, errorMessage } from '@/lib/api';
import {
  IconArrowRight,
  IconMinus,
  IconPlus,
  IconShoppingBag,
  IconTrash,
  IconX,
} from '@/components/Icons';

export default function CartDrawer({
  open,
  onClose,
}: {
  open: boolean;
  onClose: () => void;
}) {
  const { token } = useAuth();
  const { items, totals, itemCount, updateQuantity, removeItem } = useCart();
  const { toast } = useToast();
  const [busyId, setBusyId] = useState<number | null>(null);

  useEffect(() => {
    if (!open) return;
    const onKey = (e: KeyboardEvent) => {
      if (e.key === 'Escape') onClose();
    };
    document.addEventListener('keydown', onKey);
    document.body.style.overflow = 'hidden';
    return () => {
      document.removeEventListener('keydown', onKey);
      document.body.style.overflow = '';
    };
  }, [open, onClose]);

  if (!open) return null;

  const handleQty = async (id: number, qty: number) => {
    setBusyId(id);
    try {
      await updateQuantity(id, qty);
    } catch (err) {
      toast(errorMessage(err, 'Could not update quantity.'), 'error');
    } finally {
      setBusyId(null);
    }
  };

  const handleRemove = async (id: number) => {
    setBusyId(id);
    try {
      await removeItem(id);
      toast('Removed item from cart', 'info');
    } catch (err) {
      toast(errorMessage(err, 'Could not remove item.'), 'error');
    } finally {
      setBusyId(null);
    }
  };

  return (
    <div className="shop-drawer-backdrop" onClick={onClose} role="dialog" aria-modal="true" aria-label="Shopping cart">
      <aside className="shop-drawer" onClick={(e) => e.stopPropagation()}>
        <div className="shop-drawer-head">
          <div className="shop-drawer-title">
            <IconShoppingBag size={20} />
            <h2>Your Cart</h2>
            {itemCount > 0 && <span className="shop-badge">{itemCount}</span>}
          </div>
          <button
            type="button"
            className="icon-btn"
            onClick={onClose}
            aria-label="Close cart drawer"
          >
            <IconX size={18} />
          </button>
        </div>

        <div className="shop-drawer-body">
          {!token ? (
            <div className="shop-drawer-empty">
              <div className="shop-empty-icon">
                <IconShoppingBag size={28} />
              </div>
              <h3>Sign in to view your cart</h3>
              <p>Your saved items sync across Jeah Worship web and mobile.</p>
              <Link href="/login?redirect=/cart" className="shop-btn" onClick={onClose}>
                Sign in
              </Link>
            </div>
          ) : items.length === 0 ? (
            <div className="shop-drawer-empty">
              <div className="shop-empty-icon">
                <IconShoppingBag size={28} />
              </div>
              <h3>Your cart is empty</h3>
              <p>Discover Bibles, songbooks, and sanctuary gifts in the marketplace.</p>
              <Link href="/marketplace" className="shop-btn" onClick={onClose}>
                Explore marketplace
              </Link>
            </div>
          ) : (
            <div className="shop-drawer-list">
              {items.map((item) => (
                <div key={item.cart_item_id} className="shop-drawer-item">
                  <div className="shop-cart-thumb">
                    {item.image ? (
                      // eslint-disable-next-line @next/next/no-img-element
                      <img src={item.image} alt={item.name} />
                    ) : (
                      <span className="shop-card-placeholder">JW</span>
                    )}
                  </div>
                  <div className="shop-drawer-item-info">
                    <Link
                      href={`/marketplace/products/${item.product_id}`}
                      onClick={onClose}
                      className="shop-drawer-item-name"
                    >
                      {item.name}
                    </Link>
                    {item.variation && <span className="muted">{item.variation}</span>}
                    <div className="shop-drawer-item-row">
                      <div className="shop-stepper compact">
                        <button
                          type="button"
                          disabled={busyId === item.cart_item_id}
                          onClick={() => handleQty(item.cart_item_id, item.quantity - 1)}
                          aria-label="Decrease quantity"
                        >
                          <IconMinus size={13} />
                        </button>
                        <span>{busyId === item.cart_item_id ? '…' : item.quantity}</span>
                        <button
                          type="button"
                          disabled={busyId === item.cart_item_id || item.quantity >= item.available_stock}
                          onClick={() => handleQty(item.cart_item_id, item.quantity + 1)}
                          aria-label="Increase quantity"
                        >
                          <IconPlus size={13} />
                        </button>
                      </div>
                      <strong>{formatMoney(item.line_total)}</strong>
                    </div>
                  </div>
                  <button
                    type="button"
                    className="shop-icon-danger"
                    onClick={() => handleRemove(item.cart_item_id)}
                    aria-label={`Remove ${item.name}`}
                  >
                    <IconTrash size={15} />
                  </button>
                </div>
              ))}
            </div>
          )}
        </div>

        {token && items.length > 0 && (
          <div className="shop-drawer-foot">
            <div className="shop-summary-row">
              <span>Subtotal</span>
              <strong>{formatMoney(totals.subtotal, totals.currency)}</strong>
            </div>
            <div className="shop-summary-total">
              <span>Estimated Total</span>
              <strong>{formatMoney(totals.total, totals.currency)}</strong>
            </div>
            <div className="shop-drawer-actions">
              <Link href="/checkout" className="shop-btn shop-btn-block" onClick={onClose}>
                <span>Proceed to Checkout</span>
                <IconArrowRight size={16} />
              </Link>
              <Link href="/cart" className="shop-btn shop-btn-ghost shop-btn-block" onClick={onClose}>
                View full cart
              </Link>
            </div>
          </div>
        )}
      </aside>
    </div>
  );
}
