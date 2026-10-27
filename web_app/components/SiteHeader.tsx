'use client';

import Link from 'next/link';
import { usePathname, useRouter } from 'next/navigation';
import { useAuth } from '@/contexts/AuthContext';
import { useCart } from '@/contexts/CartContext';

export default function SiteHeader() {
  const { user, logout } = useAuth();
  const { itemCount } = useCart();
  const pathname = usePathname();
  const router = useRouter();

  const isActive = (href: string) => pathname === href || pathname.startsWith(`${href}/`);

  return (
    <header className="shop-header">
      <div className="shop-header-inner">
        <Link href="/marketplace" className="shop-brand">
          <span className="shop-brand-mark">JW</span>
          <span>
            Jeah <em>Marketplace</em>
          </span>
        </Link>

        <nav className="shop-nav">
          <Link href="/marketplace" className={isActive('/marketplace') ? 'active' : ''}>
            Shop
          </Link>
          <Link href="/orders" className={isActive('/orders') ? 'active' : ''}>
            Orders
          </Link>
          <Link href="/cart" className={isActive('/cart') ? 'active' : ''}>
            Cart
            {itemCount > 0 && <span className="shop-badge">{itemCount}</span>}
          </Link>
          <Link href="/" className="shop-nav-muted">
            Hymns
          </Link>
        </nav>

        <div className="shop-account">
          {user ? (
            <>
              <span className="shop-user">{user.name}</span>
              <button
                type="button"
                className="shop-btn shop-btn-ghost"
                onClick={() => {
                  logout();
                  router.push('/marketplace');
                }}
              >
                Sign out
              </button>
            </>
          ) : (
            <Link href="/login" className="shop-btn">
              Sign in
            </Link>
          )}
        </div>
      </div>
    </header>
  );
}
