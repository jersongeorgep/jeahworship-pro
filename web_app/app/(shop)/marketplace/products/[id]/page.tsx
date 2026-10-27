'use client';

import { useCallback, useEffect, useState } from 'react';
import Link from 'next/link';
import { useParams, useRouter } from 'next/navigation';
import { api, formatMoney, MarketplaceProduct, errorMessage } from '@/lib/api';
import { useAuth } from '@/contexts/AuthContext';
import { useCart } from '@/contexts/CartContext';

export default function ProductPage() {
  const params = useParams<{ id: string }>();
  const router = useRouter();
  const { token } = useAuth();
  const { addToCart } = useCart();

  const [product, setProduct] = useState<MarketplaceProduct | null>(null);
  const [related, setRelated] = useState<MarketplaceProduct[]>([]);
  const [variationId, setVariationId] = useState<number | null>(null);
  const [quantity, setQuantity] = useState(1);
  const [loading, setLoading] = useState(true);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [notice, setNotice] = useState<string | null>(null);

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
      }
    } catch (err) {
      setError(errorMessage(err, 'Could not add this product to your cart.'));
    } finally {
      setBusy(false);
    }
  };

  if (loading) {
    return (
      <div className="shop-container">
        <div className="shop-detail">
          <div className="shop-detail-media shop-skeleton" />
          <div>
            <div className="shop-skeleton" style={{ height: 28, width: '60%', marginBottom: 12 }} />
            <div className="shop-skeleton" style={{ height: 18, width: '30%', marginBottom: 24 }} />
            <div className="shop-skeleton" style={{ height: 120 }} />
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
      <nav className="shop-crumbs">
        <Link href="/marketplace">Marketplace</Link>
        <span>/</span>
        {product.marketplace_category && (
          <>
            <span>{product.marketplace_category.name}</span>
            <span>/</span>
          </>
        )}
        <span>{product.name}</span>
      </nav>

      <div className="shop-detail">
        <div className="shop-detail-media">
          {product.image ? (
            // eslint-disable-next-line @next/next/no-img-element
            <img src={product.image} alt={product.name} />
          ) : (
            <span className="shop-card-placeholder">JW</span>
          )}
        </div>

        <div className="shop-detail-info">
          <span className="shop-card-cat">
            {product.marketplace_category?.name || product.category || 'General'}
          </span>
          <h1>{product.name}</h1>

          <div className="shop-detail-rating">
            ★ {product.rating_average ? product.rating_average.toFixed(1) : 'New'}
            <span>· {product.rating_count} review(s)</span>
            <span>· {product.sold_count} sold</span>
          </div>

          <div className="shop-detail-price">{formatMoney(unitPrice)}</div>

          <div className="shop-detail-meta">
            <span className={stock > 0 ? 'ok' : 'bad'}>
              {stock > 0 ? `${stock} in stock` : 'Out of stock'}
            </span>
            {product.seller?.name && (
              <span>
                Sold by {product.seller.name}
                {product.seller.is_official && <em className="shop-official">Official</em>}
              </span>
            )}
            <span className="capitalize">{product.condition || 'new'}</span>
          </div>

          {product.variations && product.variations.length > 0 && (
            <div className="shop-variations">
              <span className="shop-label">Options</span>
              <div className="shop-chips">
                {product.variations
                  .filter((option) => option.is_active)
                  .map((option) => (
                    <button
                      key={option.id}
                      type="button"
                      className={`shop-chip ${variationId === option.id ? 'active' : ''}`}
                      onClick={() => setVariationId(option.id)}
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
              <button type="button" onClick={() => setQuantity((value) => Math.max(1, value - 1))}>
                −
              </button>
              <span>{quantity}</span>
              <button
                type="button"
                onClick={() => setQuantity((value) => Math.min(Math.max(1, stock), value + 1))}
              >
                +
              </button>
            </div>
          </div>

          {error && <div className="shop-alert">{error}</div>}
          {notice && <div className="shop-alert success">{notice}</div>}

          <div className="shop-detail-actions">
            <button
              type="button"
              className="shop-btn shop-btn-outline"
              disabled={stock <= 0 || busy}
              onClick={() => add(false)}
            >
              Add to cart
            </button>
            <button
              type="button"
              className="shop-btn"
              disabled={stock <= 0 || busy}
              onClick={() => add(true)}
            >
              {busy ? 'Please wait…' : 'Buy now'}
            </button>
          </div>

          <div className="shop-perks">
            <span>{product.is_returnable ? `${product.return_window_days}-day returns` : 'No returns'}</span>
            <span>
              {product.shipping_fee > 0 ? `${formatMoney(product.shipping_fee)} shipping` : 'Free shipping'}
            </span>
            <span>Secure checkout</span>
          </div>

          {product.description && (
            <div className="shop-description">
              <h2>Description</h2>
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
                  <h3>{item.name}</h3>
                  <div className="shop-card-price">{formatMoney(item.price)}</div>
                </div>
              </Link>
            ))}
          </div>
        </section>
      )}
    </div>
  );
}
