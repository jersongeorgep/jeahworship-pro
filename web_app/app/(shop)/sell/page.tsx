'use client';

import { useCallback, useEffect, useState } from 'react';
import Link from 'next/link';
import {
  api,
  errorMessage,
  formatMoney,
  MarketplaceCategory,
  MarketplaceProduct,
  SellerProfile,
} from '@/lib/api';
import { useAuth } from '@/contexts/AuthContext';
import { useToast } from '@/contexts/ToastContext';
import {
  IconCheck,
  IconLock,
  IconPlus,
  IconShield,
  IconSparkles,
  IconStore,
  IconTrash,
} from '@/components/Icons';

const FALLBACK_IMG =
  'https://images.unsplash.com/photo-1544947950-fa07a98d237f?auto=format&fit=crop&q=80&w=400';

export default function SellPage() {
  const { token, user } = useAuth();
  const { toast } = useToast();

  const [loading, setLoading] = useState(true);
  const [status, setStatus] = useState<'none' | 'pending' | 'approved' | 'rejected' | 'suspended'>('none');
  const [seller, setSeller] = useState<SellerProfile | null>(null);
  const [categories, setCategories] = useState<MarketplaceCategory[]>([]);
  const [myProducts, setMyProducts] = useState<MarketplaceProduct[]>([]);

  // Upgrade application form
  const [displayName, setDisplayName] = useState('');
  const [businessName, setBusinessName] = useState('');
  const [phone, setPhone] = useState('');
  const [upiId, setUpiId] = useState('');
  const [bio, setBio] = useState('');
  const [applying, setApplying] = useState(false);

  // Post product form
  const [showPostForm, setShowPostForm] = useState(false);
  const [prodName, setProdName] = useState('');
  const [prodPrice, setProdPrice] = useState('');
  const [prodStock, setProdStock] = useState('1');
  const [prodCategoryId, setProdCategoryId] = useState('');
  const [prodCondition, setProdCondition] = useState<'new' | 'used' | 'refurbished'>('new');
  const [prodBrand, setProdBrand] = useState('');
  const [prodShipping, setProdShipping] = useState('0');
  const [prodDesc, setProdDesc] = useState('');
  const [files, setFiles] = useState<File[]>([]);
  const [posting, setPosting] = useState(false);

  const loadAll = useCallback(async () => {
    if (!token) {
      setLoading(false);
      return;
    }
    setLoading(true);
    try {
      const [profileRes, catList] = await Promise.all([
        api.sellerProfile(),
        api.categories().catch(() => [] as MarketplaceCategory[]),
      ]);
      setCategories(catList);
      if (catList.length > 0 && !prodCategoryId) {
        setProdCategoryId(String(catList[0].id));
      }
      setStatus(profileRes.status || 'none');
      setSeller(profileRes.seller);

      if (profileRes.seller) {
        setDisplayName(profileRes.seller.display_name || user?.name || '');
        setBusinessName(profileRes.seller.business_name || '');
        setPhone(profileRes.seller.phone || user?.mobile || '');
        setUpiId(profileRes.seller.upi_id || '');
        setBio(profileRes.seller.bio || '');
      } else {
        setDisplayName(user?.name || '');
        setPhone(user?.mobile || '');
      }

      if (profileRes.can_sell) {
        const res = await api.sellerProducts({ per_page: 50 });
        setMyProducts(res.data || []);
      } else {
        setMyProducts([]);
      }
    } catch (err) {
      toast(errorMessage(err, 'Could not load seller status.'), 'error');
    } finally {
      setLoading(false);
    }
  }, [token, user?.name, user?.mobile, prodCategoryId, toast]);

  useEffect(() => {
    loadAll();
  }, [loadAll]);

  const handleApply = async (event: React.FormEvent) => {
    event.preventDefault();
    if (!displayName.trim()) {
      toast('Please enter your store or display name.', 'error');
      return;
    }
    setApplying(true);
    try {
      const res = await api.applySeller({
        display_name: displayName.trim(),
        business_name: businessName.trim() || undefined,
        phone: phone.trim() || undefined,
        upi_id: upiId.trim() || undefined,
        bio: bio.trim() || undefined,
      });
      setStatus(res.status);
      setSeller(res.seller);
      toast(
        res.message || 'Seller upgrade request submitted for Admin review!',
        'success'
      );
    } catch (err) {
      toast(errorMessage(err, 'Could not submit seller application.'), 'error');
    } finally {
      setApplying(false);
    }
  };

  const handlePostProduct = async (event: React.FormEvent) => {
    event.preventDefault();
    const numericPrice = Number(prodPrice);
    if (!prodName.trim() || !Number.isFinite(numericPrice) || numericPrice <= 0) {
      toast('Enter a valid product title and price.', 'error');
      return;
    }

    setPosting(true);
    try {
      const formData = new FormData();
      formData.append('name', prodName.trim());
      formData.append('price', String(numericPrice));
      formData.append('stock', String(Math.max(0, parseInt(prodStock || '1', 10) || 1)));
      formData.append('condition', prodCondition);
      if (prodCategoryId) formData.append('marketplace_category_id', prodCategoryId);
      if (prodBrand.trim()) formData.append('brand', prodBrand.trim());
      if (prodShipping.trim()) formData.append('shipping_fee', String(Math.max(0, Number(prodShipping) || 0)));
      if (prodDesc.trim()) formData.append('description', prodDesc.trim());
      files.slice(0, 6).forEach((f) => formData.append('images[]', f));

      const created = await api.createSellerProduct(formData);
      setMyProducts((prev) => [created, ...prev]);
      setShowPostForm(false);
      setProdName('');
      setProdPrice('');
      setProdStock('1');
      setProdBrand('');
      setProdShipping('0');
      setProdDesc('');
      setFiles([]);
      toast(
        created.status === 'approved'
          ? 'Product published to Marketplace!'
          : 'Product submitted for Admin approval!',
        'success'
      );
    } catch (err) {
      toast(errorMessage(err, 'Could not post product.'), 'error');
    } finally {
      setPosting(false);
    }
  };

  const handleDelete = async (product: MarketplaceProduct) => {
    if (!window.confirm(`Remove "${product.name}" from your listings?`)) return;
    try {
      await api.deleteSellerProduct(product.id);
      setMyProducts((prev) => prev.filter((p) => p.id !== product.id));
      toast('Listing removed', 'info');
    } catch (err) {
      toast(errorMessage(err, 'Could not delete product.'), 'error');
    }
  };

  if (!token) {
    return (
      <div className="shop-container">
        <div className="shop-empty">
          <div className="shop-empty-icon">
            <IconLock size={26} />
          </div>
          <h2>Sign in to upgrade &amp; sell</h2>
          <p>
            Upgrade your Jeah Worship member account to a Seller account for free and list products in the Marketplace.
          </p>
          <Link href="/login?redirect=/sell" className="shop-btn">
            Sign in to continue
          </Link>
        </div>
      </div>
    );
  }

  return (
    <div className="shop-container">
      <div className="shop-page-head">
        <div>
          <h1>{status === 'approved' ? 'Seller Studio' : 'Upgrade to Seller'}</h1>
          <p>
            {status === 'approved'
              ? `Verified store: ${seller?.display_name || user?.name} · Post and manage your marketplace products.`
              : 'Apply for a free Seller account to list worship books, instruments, apparel, and gifts.'}
          </p>
        </div>
        {status === 'approved' && (
          <button
            type="button"
            className="shop-btn"
            onClick={() => setShowPostForm((v) => !v)}
          >
            <IconPlus size={16} />
            <span>{showPostForm ? 'Close form' : 'Post new product'}</span>
          </button>
        )}
      </div>

      {loading ? (
        <div className="shop-skeleton" style={{ height: 220 }} />
      ) : status === 'approved' ? (
        <>
          {showPostForm && (
            <section className="shop-panel" style={{ marginBottom: 24 }}>
              <h2>
                <IconPlus size={18} />
                Post a New Product
              </h2>
              <form className="shop-form" onSubmit={handlePostProduct}>
                <div className="shop-form-grid">
                  <label className="shop-field">
                    Product title *
                    <input
                      value={prodName}
                      onChange={(e) => setProdName(e.target.value)}
                      placeholder="e.g. Leather Study Bible"
                      required
                    />
                  </label>
                  <label className="shop-field">
                    Price (₹) *
                    <input
                      type="number"
                      min="1"
                      step="0.01"
                      value={prodPrice}
                      onChange={(e) => setProdPrice(e.target.value)}
                      placeholder="499"
                      required
                    />
                  </label>
                  <label className="shop-field">
                    Stock quantity *
                    <input
                      type="number"
                      min="0"
                      value={prodStock}
                      onChange={(e) => setProdStock(e.target.value)}
                      required
                    />
                  </label>
                  <label className="shop-field">
                    Category
                    <select
                      value={prodCategoryId}
                      onChange={(e) => setProdCategoryId(e.target.value)}
                    >
                      <option value="">Select category</option>
                      {categories.map((cat) => (
                        <option key={cat.id} value={String(cat.id)}>
                          {cat.name}
                        </option>
                      ))}
                    </select>
                  </label>
                  <label className="shop-field">
                    Condition
                    <select
                      value={prodCondition}
                      onChange={(e) => setProdCondition(e.target.value as 'new' | 'used' | 'refurbished')}
                    >
                      <option value="new">Brand New</option>
                      <option value="used">Pre-owned</option>
                      <option value="refurbished">Refurbished</option>
                    </select>
                  </label>
                  <label className="shop-field">
                    Brand (optional)
                    <input
                      value={prodBrand}
                      onChange={(e) => setProdBrand(e.target.value)}
                      placeholder="Brand name"
                    />
                  </label>
                  <label className="shop-field">
                    Shipping fee (₹ — 0 for free)
                    <input
                      type="number"
                      min="0"
                      value={prodShipping}
                      onChange={(e) => setProdShipping(e.target.value)}
                    />
                  </label>
                  <label className="shop-field">
                    Product images (up to 6)
                    <input
                      type="file"
                      accept="image/*"
                      multiple
                      onChange={(e) => setFiles(Array.from(e.target.files || []).slice(0, 6))}
                    />
                  </label>
                </div>

                <label className="shop-field" style={{ marginTop: 12 }}>
                  Description
                  <textarea
                    rows={3}
                    value={prodDesc}
                    onChange={(e) => setProdDesc(e.target.value)}
                    placeholder="Describe your product details, size, or pickup instructions…"
                  />
                </label>

                <div className="shop-detail-actions" style={{ marginTop: 16 }}>
                  <button
                    type="button"
                    className="shop-btn shop-btn-ghost"
                    onClick={() => setShowPostForm(false)}
                  >
                    Cancel
                  </button>
                  <button type="submit" className="shop-btn" disabled={posting}>
                    {posting ? 'Publishing…' : 'Submit product listing'}
                  </button>
                </div>
              </form>
            </section>
          )}

          <section className="shop-panel">
            <div className="shop-panel-head">
              <h2>
                <IconStore size={18} />
                My Posted Products ({myProducts.length})
              </h2>
              <span className="shop-badge" style={{ background: '#D1FAE5', color: '#047857' }}>
                <IconCheck size={12} /> Verified Seller
              </span>
            </div>

            {myProducts.length === 0 ? (
              <div className="shop-empty" style={{ padding: '32px 16px' }}>
                <p>You have not posted any products yet.</p>
                <button
                  type="button"
                  className="shop-btn"
                  onClick={() => setShowPostForm(true)}
                >
                  <IconPlus size={16} />
                  <span>Post your first product</span>
                </button>
              </div>
            ) : (
              <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(250px, 1fr))', gap: 16 }}>
                {myProducts.map((item) => (
                  <div
                    key={item.id}
                    style={{
                      border: '1px solid var(--border)',
                      borderRadius: 16,
                      overflow: 'hidden',
                      background: 'var(--surface)',
                      display: 'flex',
                      flexDirection: 'column',
                    }}
                  >
                    {/* eslint-disable-next-line @next/next/no-img-element */}
                    <img
                      src={item.image || item.media?.[0]?.url || FALLBACK_IMG}
                      alt={item.name}
                      style={{ width: '100%', height: 155, objectFit: 'cover' }}
                    />
                    <div style={{ padding: 14, flex: 1, display: 'flex', flexDirection: 'column', gap: 6 }}>
                      <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: 8 }}>
                        <strong style={{ fontSize: 15 }}>{item.name}</strong>
                        <span
                          style={{
                            fontSize: 11,
                            fontWeight: 700,
                            padding: '2px 8px',
                            borderRadius: 999,
                            textTransform: 'uppercase',
                            background:
                              item.status === 'approved'
                                ? '#D1FAE5'
                                : item.status === 'pending'
                                  ? '#FEF3C7'
                                  : '#FEE2E2',
                            color:
                              item.status === 'approved'
                                ? '#047857'
                                : item.status === 'pending'
                                  ? '#B45309'
                                  : '#B91C1C',
                          }}
                        >
                          {item.status}
                        </span>
                      </div>
                      <div style={{ fontSize: 16, fontWeight: 800, color: 'var(--accent)' }}>
                        {formatMoney(item.price)}
                      </div>
                      <div className="muted" style={{ fontSize: 12 }}>
                        Stock: {item.stock} · Sold: {item.sold_count}
                      </div>
                      <button
                        type="button"
                        className="shop-btn shop-btn-ghost shop-btn-sm"
                        style={{ marginTop: 'auto', color: '#DC2626', justifyContent: 'center' }}
                        onClick={() => handleDelete(item)}
                      >
                        <IconTrash size={14} />
                        <span>Delete listing</span>
                      </button>
                    </div>
                  </div>
                ))}
              </div>
            )}
          </section>
        </>
      ) : (
        <div style={{ maxWidth: 680, margin: '0 auto' }}>
          {status === 'pending' && (
            <div
              className="shop-alert"
              style={{ background: '#FEF3C7', borderColor: '#F59E0B', color: '#92400E', marginBottom: 18 }}
            >
              <strong>Upgrade request under review:</strong> Your seller application for{' '}
              <b>{seller?.display_name}</b> is awaiting Admin approval in Marketplace → Sellers.
            </div>
          )}

          {status === 'rejected' && (
            <div className="shop-alert" style={{ marginBottom: 18 }}>
              <strong>Previous application rejected:</strong>{' '}
              {seller?.rejection_reason || 'Please update your store details below and re-apply.'}
            </div>
          )}

          {status === 'suspended' ? (
            <div className="shop-alert">
              <strong>Seller account suspended:</strong>{' '}
              {seller?.rejection_reason || 'Please contact an administrator for assistance.'}
            </div>
          ) : (
            <section className="shop-panel">
              <h2>
                <IconSparkles size={18} />
                {status === 'pending'
                  ? 'Your Submitted Seller Details'
                  : 'Apply for a Free Seller Upgrade'}
              </h2>
              <p className="muted" style={{ marginBottom: 18 }}>
                Once approved by Admin, you can post products directly to the Jeah Worship Marketplace and receive payouts to your UPI ID.
              </p>

              <form className="shop-form" onSubmit={handleApply}>
                <div className="shop-form-grid">
                  <label className="shop-field">
                    Store / Display name *
                    <input
                      value={displayName}
                      onChange={(e) => setDisplayName(e.target.value)}
                      placeholder="e.g. Grace Books & Gifts"
                      required
                    />
                  </label>
                  <label className="shop-field">
                    Business / Ministry name (optional)
                    <input
                      value={businessName}
                      onChange={(e) => setBusinessName(e.target.value)}
                      placeholder="Optional registered name"
                    />
                  </label>
                  <label className="shop-field">
                    Contact phone *
                    <input
                      value={phone}
                      onChange={(e) => setPhone(e.target.value)}
                      placeholder="10-digit mobile number"
                      required
                    />
                  </label>
                  <label className="shop-field">
                    Payout UPI ID (for earnings)
                    <input
                      value={upiId}
                      onChange={(e) => setUpiId(e.target.value)}
                      placeholder="e.g. yourname@sbi"
                    />
                  </label>
                </div>

                <label className="shop-field" style={{ marginTop: 12 }}>
                  What products will you sell?
                  <textarea
                    rows={3}
                    value={bio}
                    onChange={(e) => setBio(e.target.value)}
                    placeholder="Briefly describe the items you want to post in the Marketplace…"
                  />
                </label>

                <div className="shop-detail-actions" style={{ marginTop: 18 }}>
                  <button type="submit" className="shop-btn" disabled={applying}>
                    <IconShield size={16} />
                    <span>
                      {applying
                        ? 'Submitting…'
                        : status === 'pending'
                          ? 'Update Application'
                          : status === 'rejected'
                            ? 'Re-submit Seller Upgrade'
                            : 'Upgrade to Seller Account'}
                    </span>
                  </button>
                </div>
              </form>
            </section>
          )}
        </div>
      )}
    </div>
  );
}
