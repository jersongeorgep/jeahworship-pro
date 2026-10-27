import Providers from '@/components/Providers';
import SiteHeader from '@/components/SiteHeader';

export default function ShopLayout({ children }: { children: React.ReactNode }) {
  return (
    <Providers>
      <div className="shop-shell">
        <SiteHeader />
        <main className="shop-main">{children}</main>
        <footer className="shop-footer">
          <span>© {new Date().getFullYear()} Jeah Worship Marketplace</span>
          <span>Secure payments · Per-seller fulfilment · Buyer protection</span>
        </footer>
      </div>
    </Providers>
  );
}
