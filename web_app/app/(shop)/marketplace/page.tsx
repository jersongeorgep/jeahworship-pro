'use client';

import { useCallback, useEffect, useState } from 'react';
import Link from 'next/link';
import { api, formatMoney, MarketplaceCategory, MarketplaceProduct, Paginated, errorMessage } from '@/lib/api';

const SORTS = [
  { value: 'newest', label: 'Newest' },
  { value: 'popular', label: 'Popular' },
  { value: 'price_asc', label: 'Price: low to high' },
  { value: 'price_desc', label: 'Price: high to low' },
  { value: 'rating', label: 'Top rated' },
];

export default function MarketplacePage() {
  const [products, setProducts] = useState<MarketplaceProduct[]>([]);
  const [categories, setCategories] = useState<MarketplaceCategory[]>([]);
  const [categoryId, setCategoryId] = useState<number | null>(null);
  const [search, setSearch] = useState('');
  const [appliedSearch, setAppliedSearch] = useState('');
  const [sort, setSort] = useState('newest');
  const [page, setPage] = useState(1);
  const [meta, setMeta] = useState<Paginated<MarketplaceProduct> | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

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

  return (
    <div className="shop-container">
      <section className="shop-hero">
        <div>
          <span className="shop-eyebrow">Faith · Books · Gifts</span>
          <h1>Everything for your worship space</h1>
          <p>
            Bibles, hymnals, gifts and more — fulfilled by approved sellers with secure payments and
            buyer protection.
          </p>
        </div>
        <form className="shop-search" onSubmit={submit}>
          <input
            value={search}
            onChange={(event) => setSearch(event.target.value)}
            placeholder="Search Bibles, songbooks, gifts…"
            aria-label="Search listings"
          />
          <button type="submit" className="shop-btn">
            Search
          </button>
        </form>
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

        <select className="shop-select" value={sort} onChange={(event) => setSort(event.target.value)}>
          {SORTS.map((option) => (
            <option key={option.value} value={option.value}>
              {option.label}
            </option>
          ))}
        </select>
      </div>

      {error && <div className="shop-alert">{error}</div>}

      {loading ? (
        <div className="shop-grid">
          {Array.from({ length: 8 }).map((_, index) => (
            <div key={index} className="shop-card shop-skeleton" />
          ))}
        </div>
      ) : products.length === 0 ? (
        <div className="shop-empty">
          <h2>No listings found</h2>
          <p>Try a different search or category. New listings appear once approved.</p>
        </div>
      ) : (
        <>
          <div className="shop-grid">
            {products.map((product) => (
              <Link key={product.id} href={`/marketplace/products/${product.id}`} className="shop-card">
                <div className="shop-card-media">
                  {product.image ? (
                    // eslint-disable-next-line @next/next/no-img-element
                    <img src={product.image} alt={product.name} />
                  ) : (
                    <span className="shop-card-placeholder">JW</span>
                  )}
                </div>
                <div className="shop-card-body">
                  <span className="shop-card-cat">
                    {product.marketplace_category?.name || product.category || 'General'}
                  </span>
                  <h3>{product.name}</h3>
                  <div className="shop-card-price">{formatMoney(product.price)}</div>
                  <div className="shop-card-meta">
                    <span>{product.stock > 0 ? `${product.stock} in stock` : 'Out of stock'}</span>
                    {product.seller?.name && (
                      <span>
                        {product.seller.name}
                        {product.seller.is_official && <em className="shop-official">Official</em>}
                      </span>
                    )}
                  </div>
                </div>
              </Link>
            ))}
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
                Page {meta.current_page} of {meta.last_page} · {meta.total} listings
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
