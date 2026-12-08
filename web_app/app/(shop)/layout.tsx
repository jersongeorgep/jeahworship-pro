import Link from 'next/link';
import SiteHeader from '@/components/SiteHeader';
import { IconMusic, IconRotate, IconShield, IconTruck } from '@/components/Icons';

export default function ShopLayout({ children }: { children: React.ReactNode }) {
  return (
    <div className="shop-shell">
      <SiteHeader />
      <main className="shop-main">{children}</main>
      <footer className="shop-footer">
        <div className="shop-footer-inner">
          <div className="shop-footer-brand">
            <Link href="/marketplace" className="shop-brand">
              <span className="shop-brand-mark">
                <IconMusic size={16} />
              </span>
              <span>
                Jeah <em>Marketplace</em>
              </span>
            </Link>
            <p>Bibles, hymnals, and sanctuary essentials from verified community sellers.</p>
          </div>

          <div className="shop-footer-trust">
            <span>
              <IconShield size={16} /> Buyer protection
            </span>
            <span>
              <IconTruck size={16} /> Per-seller fulfilment
            </span>
            <span>
              <IconRotate size={16} /> Easy returns
            </span>
          </div>
        </div>

        <div className="shop-footer-bar">
          <span>© {new Date().getFullYear()} Jeah Worship Marketplace</span>
          <div className="shop-footer-links">
            <Link href="/">Hymns Home</Link>
            <Link href="/marketplace">Catalogue</Link>
            <Link href="/orders">Orders</Link>
            <Link href="/cart">Cart</Link>
          </div>
        </div>
      </footer>
    </div>
  );
}
