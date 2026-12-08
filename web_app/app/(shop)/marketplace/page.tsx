'use client';

import { useCallback, useEffect, useState } from 'react';
import Link from 'next/link';
import { useRouter } from 'next/navigation';
import {
  api,
  formatMoney,
  MarketplaceCategory,
  MarketplaceProduct,
  Paginated,
  errorMessage,
} from '@/lib/api';
import { useAuth } from '@/contexts/AuthContext';
import { useCart } from '@/contexts/CartContext';
import { useToast } from '@/contexts/ToastContext';
import {
  IconArrowRight,
  IconColumns,
  IconEye,
  IconGrid,
  IconSearch,
  IconShoppingBag,
  IconSparkles,
  IconStar,
  IconX,
} from '@/components/Icons';

const SORTS = [
  { value: 'newest', label: 'Newest arrivals' },
  { value: 'popular', label: 'Most popular' },
  { value: 'price_asc', label: 'Price: Low to high' },
  { value: 'price_desc', label: 'Price: High to low' },
  { value: 'rating', label: 'Top rated' },
];

const QUICK_SEARCHES = ['Bible', 'Songbook', 'Gift', 'Worship'];

export default function MarketplacePage() {
  const router = useRouter();
  const { token } = useAuth();
  const { addToCart } = useCart();
  const { toast } = useToast();

  const [products, setProducts] = useState<MarketplaceProduct[]>([]);
  const [categories, setCategories] = useState<MarketplaceCategory[]>([]);
  const [categoryId, setCategoryId] = useState<number | null>(null);
  const [search, setSearch] = useState('');
  const [appliedSearch, setAppliedSearch] = useState('');
  const [sort, setSort] = useState('newest');
  const [viewMode, setViewMode] = useState<'grid' | 'list'>('grid');
  const [page, setPage] = useState(1);
  const [meta, setMeta] = useState<Paginated<MarketplaceProduct> | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [addingId, setAddingId] = useState<number | null>(null);
  const [quickView, setQuickView] = useState<MarketplaceProduct | null>(null);

  const load = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      const response = await api.products({
        search: appliedSearch || undefined,
        category_id: categoryId ?? undefined,
        sort,
        page,
        per_page: 12,
      });
      setProducts(response.data);
      setMeta(response);
    } catch (err) {
      setError(errorMessage(err, 'The catalogue could not be loaded.'));
    } finally {
      setLoading(false);
    }
  }, [appliedSearch, categoryId, sort, page]);

  useEffect(() => {
    api.categories().then(setCategories).catch(() => undefined);
  }, []);

  useEffect(() => {
    load();
  }, [load]);

  const submit = (event: React.FormEvent) => {
    event.preventDefault();
    setPage(1);
    setAppliedSearch(search.trim());
  };

  const applyQuickTag = (term: string) => {
    setSearch(term);
    setAppliedSearch(term);
    setPage(1);
  };

  const clearFilters = () => {
    setSearch('');
    setAppliedSearch('');
    setCategoryId(null);
    setSort('newest');
    setPage(1);
  };

  const handleQuickAdd = async (product: MarketplaceProduct) => {
    if (!token) {
      toast('Please sign in to add items to your cart', 'info');
      router.push(`/login?redirect=/marketplace/products/${product.id}`);
      return;
    }
    setAddingId(product.id);
    try {
      await addToCart(product.id, 1, null);
      toast(`Added "${product.name}" to cart`, 'success');
    } catch (err) {
      toast(errorMessage(err, 'Could not add item to cart.'), 'error');
    } finally {
      setAddingId(null);
    }
  };

  return (
    <div className="shop-container">
      <section className="shop-hero">
        <div className="shop-hero-copy">
          <span className="shop-eyebrow">
            <IconSparkles size={13} />
            Faith · Books · Gifts
          </span>
          <h1>
            Everything for your <em>worship space</em>
          </h1>
          <p>
            Bibles, multilingual hymnals, gifts, and sanctuary essentials — fulfilled by verified
            sellers with secure checkout and buyer protection.
          </p>
          <div style={{ marginTop: 14 }}>
            <Link href="/sell" className="shop-btn shop-btn-outline shop-btn-sm">
              <span>Sell your products · Upgrade to Seller</span>
              <IconArrowRight size={14} />
            </Link>
          </div>
        </div>

        <div className="shop-hero-search-wrap">
          <form className="shop-search" onSubmit={submit}>
            <IconSearch size={18} />
            <input
              value={search}
              onChange={(event) => setSearch(event.target.value)}
              placeholder="Search Bibles, songbooks, gifts…"
              aria-label="Search listings"
            />
            {search && (
              <button
                type="button"
                className="shop-search-clear"
                onClick={() => {
                  setSearch('');
                  setAppliedSearch('');
                  setPage(1);
                }}
                aria-label="Clear search"
              >
                <IconX size={14} />
              </button>
            )}
            <button type="submit" className="shop-btn shop-btn-sm">
              Search
            </button>
          </form>

          <div className="shop-quick-tags">
            <span>Popular:</span>
            {QUICK_SEARCHES.map((term) => (
              <button key={term} type="button" onClick={() => applyQuickTag(term)}>
                {term}
              </button>
            ))}
          </div>
        </div>
      </section>

      <div className="shop-toolbar">
        <div className="shop-chips">
          <button
            type="button"
            className={`shop-chip ${categoryId === null ? 'active' : ''}`}
            onClick={() => {
              setCategoryId(null);
              setPage(1);
            }}
          >
            All
          </button>
          {categories.map((category) => (
            <button
              key={category.id}
              type="button"
              className={`shop-chip ${categoryId === category.id ? 'active' : ''}`}
              onClick={() => {
                setCategoryId(category.id);
                setPage(1);
              }}
            >
              {category.name}
            </button>
          ))}
        </div>

        <div className="shop-toolbar-right">
          <select
            className="shop-select"
            value={sort}
            onChange={(event) => {
              setSort(event.target.value);
              setPage(1);
            }}
            aria-label="Sort listings"
          >
            {SORTS.map((option) => (
              <option key={option.value} value={option.value}>
                {option.label}
              </option>
            ))}
          </select>

          <div className="shop-view-toggle" role="group" aria-label="Layout view">
            <button
              type="button"
              className={viewMode === 'grid' ? 'active' : ''}
              onClick={() => setViewMode('grid')}
              aria-label="Grid view"
              title="Grid view"
            >
              <IconGrid size={16} />
            </button>
            <button
              type="button"
              className={viewMode === 'list' ? 'active' : ''}
              onClick={() => setViewMode('list')}
              aria-label="List view"
              title="List view"
            >
              <IconColumns size={16} />
            </button>
          </div>
        </div>
      </div>

      {!loading && meta && (
        <div className="shop-results-bar">
          <span>
            Showing <strong>{products.length}</strong> of <strong>{meta.total}</strong> listing
            {meta.total === 1 ? '' : 's'}
            {appliedSearch ? ` for “${appliedSearch}”` : ''}
          </span>
          {(appliedSearch || categoryId !== null) && (
            <button type="button" className="shop-btn shop-btn-ghost shop-btn-sm" onClick={clearFilters}>
              Reset filters
            </button>
          )}
        </div>
      )}

      {error && <div className="shop-alert">{error}</div>}

      {loading ? (
        <div className="shop-grid">
          {Array.from({ length: 8 }).map((_, index) => (
            <div key={index} className="shop-skeleton-card">
              <div className="shop-skeleton shop-skeleton-media" />
              <div className="shop-skeleton-lines">
                <div className="shop-skeleton" style={{ height: 12, width: '40%' }} />
                <div className="shop-skeleton" style={{ height: 18, width: '85%' }} />
                <div className="shop-skeleton" style={{ height: 22, width: '45%' }} />
              </div>
            </div>
          ))}
        </div>
      ) : products.length === 0 ? (
        <div className="shop-empty">
          <div className="shop-empty-icon">
            <IconSearch size={28} />
          </div>
          <h2>No listings found</h2>
          <p>Try a different search term or browse another category. New items appear once approved.</p>
          {(appliedSearch || categoryId !== null) && (
            <button type="button" className="shop-btn" onClick={clearFilters}>
              Show all listings
            </button>
          )}
        </div>
      ) : (
        <>
          <div className={`shop-grid ${viewMode === 'list' ? 'list-view' : ''}`}>
            {products.map((product) => {
              const outOfStock = product.stock <= 0;
              const lowStock = product.stock > 0 && product.stock <= 5;
              const hasVariations = (product.variations?.length ?? 0) > 0;

              return (
                <article key={product.id} className="shop-card">
                  <div className="shop-card-media">
                    <Link
                      href={`/marketplace/products/${product.id}`}
                      style={{ width: '100%', height: '100%', display: 'grid', placeItems: 'center' }}
                    >
                      {product.image ? (
                        // eslint-disable-next-line @next/next/no-img-element
                        <img src={product.image} alt={product.name} />
                      ) : (
                        <span className="shop-card-placeholder">JW</span>
                      )}
                    </Link>

                    <div className="shop-card-badges">
                      {outOfStock ? (
                        <span className="shop-pill-overlay out">Out of stock</span>
                      ) : lowStock ? (
                        <span className="shop-pill-overlay low">Only {product.stock} left</span>
                      ) : (
                        <span />
                      )}

                      {product.rating_average > 0 && (
                        <span className="shop-pill-overlay shop-pill-rating">
                          <IconStar size={12} />
                          <strong>{product.rating_average.toFixed(1)}</strong>
                        </span>
                      )}
                    </div>

                    <div className="shop-card-overlay-actions">
                      {hasVariations ? (
                        <Link
                          href={`/marketplace/products/${product.id}`}
                          className="shop-quick-btn"
                        >
                          <span>Choose options</span>
                        </Link>
                      ) : (
                        <button
                          type="button"
                          className="shop-quick-btn"
                          disabled={outOfStock || addingId === product.id}
                          onClick={() => handleQuickAdd(product)}
                        >
                          <IconShoppingBag size={14} />
                          <span>
                            {addingId === product.id
                              ? 'Adding…'
                              : outOfStock
                                ? 'Sold out'
                                : 'Quick add'}
                          </span>
                        </button>
                      )}
                      <button
                        type="button"
                        className="shop-quick-btn shop-quick-icon-btn"
                        onClick={() => setQuickView(product)}
                        aria-label={`Quick view ${product.name}`}
                        title="Quick view"
                      >
                        <IconEye size={15} />
                      </button>
                    </div>
                  </div>

                  <div className="shop-card-body">
                    <span className="shop-card-cat">
                      {product.marketplace_category?.name || product.category || 'General'}
                    </span>
                    <Link href={`/marketplace/products/${product.id}`} className="shop-card-title">
                      {product.name}
                    </Link>
                    <div className="shop-card-price-row">
                      <div className="shop-card-price">{formatMoney(product.price)}</div>
                      {product.shipping_fee === 0 && (
                        <span className="shop-card-shipping">Free shipping</span>
                      )}
                    </div>
                    <div className="shop-card-meta">
                      <span>{outOfStock ? 'Out of stock' : `${product.stock} in stock`}</span>
                      {product.seller?.name && (
                        <span>
                          {product.seller.name}
                          {product.seller.is_official && <em className="shop-official">Official</em>}
                        </span>
                      )}
                    </div>
                  </div>
                </article>
              );
            })}
          </div>

          {meta && meta.last_page > 1 && (
            <div className="shop-pagination">
              <button
                type="button"
                className="shop-btn shop-btn-ghost"
                disabled={page <= 1}
                onClick={() => setPage((current) => Math.max(1, current - 1))}
              >
                Previous
              </button>
              <span>
                Page <strong>{meta.current_page}</strong> of <strong>{meta.last_page}</strong> ·{' '}
                {meta.total} listings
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

      {/* Quick View Modal */}
      {quickView && (
        <div
          className="shop-modal-backdrop"
          onClick={() => setQuickView(null)}
          role="dialog"
          aria-modal="true"
          aria-label={quickView.name}
        >
          <div className="shop-modal" onClick={(e) => e.stopPropagation()}>
            <button
              type="button"
              className="icon-btn shop-modal-close"
              onClick={() => setQuickView(null)}
              aria-label="Close quick view"
            >
              <IconX size={18} />
            </button>

            <div className="shop-quickview-grid">
              <div className="shop-detail-media" style={{ cursor: 'default' }}>
                {quickView.image ? (
                  // eslint-disable-next-line @next/next/no-img-element
                  <img src={quickView.image} alt={quickView.name} />
                ) : (
                  <span className="shop-card-placeholder">JW</span>
                )}
              </div>

              <div>
                <span className="shop-card-cat">
                  {quickView.marketplace_category?.name || quickView.category || 'General'}
                </span>
                <h2
                  style={{
                    fontFamily: 'var(--font-header)',
                    fontSize: 24,
                    margin: '8px 0 10px',
                    lineHeight: 1.2,
                  }}
                >
                  {quickView.name}
                </h2>
                <div className="shop-detail-rating">
                  <IconStar size={14} />
                  <strong>{quickView.rating_average ? quickView.rating_average.toFixed(1) : 'New'}</strong>
                  <span>· {quickView.sold_count} sold</span>
                </div>
                <div className="shop-detail-price" style={{ margin: '14px 0 10px' }}>
                  {formatMoney(quickView.price)}
                </div>
                {quickView.description && (
                  <p style={{ color: 'var(--text-dim)', fontSize: 14, lineHeight: 1.65 }}>
                    {quickView.description.slice(0, 220)}
                    {quickView.description.length > 220 ? '…' : ''}
                  </p>
                )}

                <div className="shop-detail-actions">
                  <button
                    type="button"
                    className="shop-btn"
                    disabled={quickView.stock <= 0 || addingId === quickView.id}
                    onClick={async () => {
                      await handleQuickAdd(quickView);
                      setQuickView(null);
                    }}
                  >
                    <IconShoppingBag size={16} />
                    <span>{quickView.stock <= 0 ? 'Out of stock' : 'Add to cart'}</span>
                  </button>
                  <Link
                    href={`/marketplace/products/${quickView.id}`}
                    className="shop-btn shop-btn-outline"
                    onClick={() => setQuickView(null)}
                  >
                    <span>Full details</span>
                    <IconArrowRight size={15} />
                  </Link>
                </div>
              </div>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
