'use client';

import { useCallback, useEffect, useState } from 'react';
import Link from 'next/link';
import { useParams, useRouter } from 'next/navigation';
import { api, formatMoney, MarketplaceProduct, errorMessage } from '@/lib/api';
import { useAuth } from '@/contexts/AuthContext';
import { useCart } from '@/contexts/CartContext';
import { useToast } from '@/contexts/ToastContext';
import {
  IconArrowRight,
  IconChevronRight,
  IconMinus,
  IconPlus,
  IconRotate,
  IconShare,
  IconShield,
  IconShoppingBag,
  IconStar,
  IconTruck,
  IconX,
  IconZoomIn,
} from '@/components/Icons';

export default function ProductPage() {
  const params = useParams<{ id: string }>();
  const router = useRouter();
  const { token } = useAuth();
  const { addToCart } = useCart();
  const { toast } = useToast();

  const [product, setProduct] = useState<MarketplaceProduct | null>(null);
  const [related, setRelated] = useState<MarketplaceProduct[]>([]);
  const [variationId, setVariationId] = useState<number | null>(null);
  const [quantity, setQuantity] = useState(1);
  const [loading, setLoading] = useState(true);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [notice, setNotice] = useState<string | null>(null);
  const [lightboxOpen, setLightboxOpen] = useState(false);

  const load = useCallback(async () => {
    setLoading(true);
    try {
      const detail = await api.product(params.id);
      setProduct(detail);
      setVariationId(detail.variations?.find((variation) => variation.is_active)?.id ?? null);
      api.related(params.id).then(setRelated).catch(() => undefined);
    } catch {
      setError('This listing could not be loaded.');
    } finally {
      setLoading(false);
    }
  }, [params.id]);

  useEffect(() => {
    load();
  }, [load]);

  const add = async (goToCheckout: boolean) => {
    if (!product) return;
    if (!token) {
      toast('Please sign in to continue', 'info');
      router.push(`/login?redirect=/marketplace/products/${product.id}`);
      return;
    }

    setBusy(true);
    setError(null);
    setNotice(null);
    try {
      await addToCart(product.id, quantity, variationId);
      if (goToCheckout) {
        router.push('/checkout');
      } else {
        setNotice('Added to your cart.');
        toast(`Added ${quantity} × "${product.name}" to cart`, 'success');
      }
    } catch (err) {
      const msg = errorMessage(err, 'Could not add this product to your cart.');
      setError(msg);
      toast(msg, 'error');
    } finally {
      setBusy(false);
    }
  };

  const shareProduct = async () => {
    if (!product) return;
    try {
      await navigator.clipboard.writeText(window.location.href);
      toast('Product link copied to clipboard', 'success');
    } catch {
      toast('Copy the URL from your address bar to share', 'info');
    }
  };

  if (loading) {
    return (
      <div className="shop-container">
        <div className="shop-detail">
          <div className="shop-detail-media shop-skeleton" />
          <div style={{ display: 'flex', flexDirection: 'column', gap: 14 }}>
            <div className="shop-skeleton" style={{ height: 14, width: '30%' }} />
            <div className="shop-skeleton" style={{ height: 34, width: '75%' }} />
            <div className="shop-skeleton" style={{ height: 22, width: '40%' }} />
            <div className="shop-skeleton" style={{ height: 42, width: '35%' }} />
            <div className="shop-skeleton" style={{ height: 110 }} />
          </div>
        </div>
      </div>
    );
  }

  if (!product) {
    return (
      <div className="shop-container">
        <div className="shop-empty">
          <h2>Listing unavailable</h2>
          <p>{error || 'This product is no longer available.'}</p>
          <Link href="/marketplace" className="shop-btn">
            Back to marketplace
          </Link>
        </div>
      </div>
    );
  }

  const variation = product.variations?.find((option) => option.id === variationId) ?? null;
  const unitPrice = variation?.price ?? product.price;
  const stock = variation ? variation.stock : product.stock;

  return (
    <div className="shop-container">
      <nav className="shop-crumbs" aria-label="Breadcrumb">
        <Link href="/marketplace">Marketplace</Link>
        <IconChevronRight size={14} />
        {product.marketplace_category && (
          <>
            <span>{product.marketplace_category.name}</span>
            <IconChevronRight size={14} />
          </>
        )}
        <span>{product.name}</span>
      </nav>

      <div className="shop-detail">
        <div
          className="shop-detail-media"
          onClick={() => product.image && setLightboxOpen(true)}
          role={product.image ? 'button' : undefined}
          tabIndex={product.image ? 0 : undefined}
          onKeyDown={(e) => {
            if (product.image && (e.key === 'Enter' || e.key === ' ')) {
              setLightboxOpen(true);
            }
          }}
        >
          {product.image ? (
            <>
              {/* eslint-disable-next-line @next/next/no-img-element */}
              <img src={product.image} alt={product.name} />
              <span className="shop-zoom-hint">
                <IconZoomIn size={14} />
                Click to zoom
              </span>
            </>
          ) : (
            <span className="shop-card-placeholder">JW</span>
          )}
        </div>

        <div className="shop-detail-info">
          <div className="shop-detail-top-row">
            <span className="shop-card-cat">
              {product.marketplace_category?.name || product.category || 'General'}
            </span>
            <button
              type="button"
              className="shop-copy-btn"
              onClick={shareProduct}
              aria-label="Share product link"
            >
              <IconShare size={13} />
              <span>Share</span>
            </button>
          </div>

          <h1>{product.name}</h1>

          <div className="shop-detail-rating">
            <IconStar size={15} />
            <strong>{product.rating_average ? product.rating_average.toFixed(1) : 'New'}</strong>
            <span>· {product.rating_count} review(s)</span>
            <span>· {product.sold_count} sold</span>
          </div>

          <div className="shop-detail-price-box">
            <div className="shop-detail-price">{formatMoney(unitPrice)}</div>
            {quantity > 1 && (
              <span className="shop-detail-subtotal">
                Total: {formatMoney(unitPrice * quantity)}
              </span>
            )}
          </div>

          <div className="shop-detail-meta">
            <span className={stock > 0 ? 'ok' : 'bad'}>
              {stock > 0 ? `${stock} in stock` : 'Out of stock'}
            </span>
            {product.seller?.name && (
              <span>
                Sold by <strong>{product.seller.name}</strong>
                {product.seller.is_official && <em className="shop-official">Official</em>}
              </span>
            )}
            <span className="capitalize">Condition: {product.condition || 'new'}</span>
          </div>

          {product.variations && product.variations.length > 0 && (
            <div className="shop-variations">
              <span className="shop-label">Select option</span>
              <div className="shop-chips">
                {product.variations
                  .filter((option) => option.is_active)
                  .map((option) => (
                    <button
                      key={option.id}
                      type="button"
                      className={`shop-chip ${variationId === option.id ? 'active' : ''}`}
                      onClick={() => {
                        setVariationId(option.id);
                        setQuantity(1);
                      }}
                    >
                      {option.name}: {option.value}
                      {option.price !== null ? ` · ${formatMoney(option.price)}` : ''}
                    </button>
                  ))}
              </div>
            </div>
          )}

          <div className="shop-quantity">
            <span className="shop-label">Quantity</span>
            <div className="shop-stepper">
              <button
                type="button"
                disabled={quantity <= 1}
                onClick={() => setQuantity((value) => Math.max(1, value - 1))}
                aria-label="Decrease quantity"
              >
                <IconMinus size={15} />
              </button>
              <span>{quantity}</span>
              <button
                type="button"
                disabled={quantity >= Math.max(1, stock)}
                onClick={() => setQuantity((value) => Math.min(Math.max(1, stock), value + 1))}
                aria-label="Increase quantity"
              >
                <IconPlus size={15} />
              </button>
            </div>
          </div>

          {error && (
            <div className="shop-alert" style={{ marginTop: 16 }}>
              {error}
            </div>
          )}
          {notice && (
            <div className="shop-alert success" style={{ marginTop: 16 }}>
              {notice}
            </div>
          )}

          <div className="shop-detail-actions">
            <button
              type="button"
              className="shop-btn shop-btn-outline"
              disabled={stock <= 0 || busy}
              onClick={() => add(false)}
            >
              <IconShoppingBag size={16} />
              <span>Add to cart</span>
            </button>
            <button
              type="button"
              className="shop-btn"
              disabled={stock <= 0 || busy}
              onClick={() => add(true)}
            >
              <span>{busy ? 'Please wait…' : 'Buy now'}</span>
              <IconArrowRight size={16} />
            </button>
          </div>

          <div className="shop-perks-grid">
            <div className="shop-perk-item">
              <IconRotate size={16} />
              <span>
                {product.is_returnable ? `${product.return_window_days}-day returns` : 'Final sale'}
              </span>
            </div>
            <div className="shop-perk-item">
              <IconTruck size={16} />
              <span>
                {product.shipping_fee > 0
                  ? `${formatMoney(product.shipping_fee)} shipping`
                  : 'Free shipping'}
              </span>
            </div>
            <div className="shop-perk-item">
              <IconShield size={16} />
              <span>Buyer protection</span>
            </div>
          </div>

          {product.description && (
            <div className="shop-description">
              <h2>About this item</h2>
              <p>{product.description}</p>
            </div>
          )}
        </div>
      </div>

      {related.length > 0 && (
        <section className="shop-section">
          <h2>You may also like</h2>
          <div className="shop-grid">
            {related.map((item) => (
              <Link key={item.id} href={`/marketplace/products/${item.id}`} className="shop-card compact">
                <div className="shop-card-media">
                  {item.image ? (
                    // eslint-disable-next-line @next/next/no-img-element
                    <img src={item.image} alt={item.name} />
                  ) : (
                    <span className="shop-card-placeholder">JW</span>
                  )}
                </div>
                <div className="shop-card-body">
                  <span className="shop-card-title">{item.name}</span>
                  <div className="shop-card-price">{formatMoney(item.price)}</div>
                </div>
              </Link>
            ))}
          </div>
        </section>
      )}

      {lightboxOpen && product.image && (
        <div
          className="shop-modal-backdrop"
          onClick={() => setLightboxOpen(false)}
          role="dialog"
          aria-modal="true"
          aria-label="Product image preview"
        >
          <div className="shop-modal" onClick={(e) => e.stopPropagation()}>
            <button
              type="button"
              className="icon-btn shop-modal-close"
              onClick={() => setLightboxOpen(false)}
              aria-label="Close image preview"
            >
              <IconX size={18} />
            </button>
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img src={product.image} alt={product.name} className="shop-lightbox-img" />
          </div>
        </div>
      )}
    </div>
  );
}
