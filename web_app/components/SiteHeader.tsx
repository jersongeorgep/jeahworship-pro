'use client';

import { useState } from 'react';
import Link from 'next/link';
import { usePathname, useRouter } from 'next/navigation';
import { useAuth } from '@/contexts/AuthContext';
import { useCart } from '@/contexts/CartContext';
import { useTheme } from '@/contexts/ThemeContext';
import { useToast } from '@/contexts/ToastContext';
import CartDrawer from '@/components/CartDrawer';
import {
  IconLogOut,
  IconMoon,
  IconMusic,
  IconPackage,
  IconShoppingBag,
  IconStore,
  IconSun,
  IconUser,
} from '@/components/Icons';

export default function SiteHeader() {
  const { user, logout } = useAuth();
  const { itemCount } = useCart();
  const { theme, toggleTheme } = useTheme();
  const { toast } = useToast();
  const pathname = usePathname();
  const router = useRouter();
  const [drawerOpen, setDrawerOpen] = useState(false);

  const isActive = (href: string) => pathname === href || pathname.startsWith(`${href}/`);
  const initials = user?.name
    ? user.name
        .split(' ')
        .map((n) => n[0])
        .join('')
        .slice(0, 2)
        .toUpperCase()
    : '';

  return (
    <>
      <header className="shop-header">
        <div className="shop-header-inner">
          <Link href="/marketplace" className="shop-brand">
            <span className="shop-brand-mark">
              <IconMusic size={17} />
            </span>
            <span>
              Jeah <em>Marketplace</em>
            </span>
          </Link>

          <nav className="shop-nav" aria-label="Marketplace navigation">
            <Link href="/marketplace" className={isActive('/marketplace') ? 'active' : ''}>
              <IconStore size={15} />
              <span>Shop</span>
            </Link>
            <Link href="/sell" className={isActive('/sell') ? 'active' : ''}>
              <IconStore size={15} />
              <span>Sell</span>
            </Link>
            <Link href="/orders" className={isActive('/orders') ? 'active' : ''}>
              <IconPackage size={15} />
              <span>Orders</span>
            </Link>
            <Link href="/cart" className={isActive('/cart') ? 'active' : ''}>
              <IconShoppingBag size={15} />
              <span>Cart</span>
              {itemCount > 0 && <span className="shop-badge">{itemCount}</span>}
            </Link>
            <Link href="/" className="shop-nav-muted">
              <IconMusic size={15} />
              <span>Hymns</span>
            </Link>
          </nav>

          <div className="shop-account">
            <button
              type="button"
              className="icon-btn"
              onClick={toggleTheme}
              aria-label={`Switch to ${theme === 'dark' ? 'light' : 'dark'} mode`}
              title={`Switch to ${theme === 'dark' ? 'light' : 'dark'} mode`}
            >
              {theme === 'dark' ? <IconSun size={17} /> : <IconMoon size={17} />}
            </button>

            <button
              type="button"
              className="icon-btn"
              onClick={() => setDrawerOpen(true)}
              aria-label="Open quick cart"
              title="Quick cart"
            >
              <IconShoppingBag size={17} />
              {itemCount > 0 && <span className="shop-icon-badge">{itemCount}</span>}
            </button>

            {user ? (
              <div className="shop-user-pill">
                <span className="shop-avatar" aria-hidden="true">
                  {initials || <IconUser size={14} />}
                </span>
                <span className="shop-user">{user.name}</span>
                <button
                  type="button"
                  className="shop-signout-btn"
                  title="Sign out"
                  aria-label="Sign out"
                  onClick={() => {
                    logout();
                    toast('Signed out of Jeah Worship', 'info');
                    router.push('/marketplace');
                  }}
                >
                  <IconLogOut size={15} />
                </button>
              </div>
            ) : (
              <Link href="/login" className="shop-btn">
                <IconUser size={15} />
                <span>Sign in</span>
              </Link>
            )}
          </div>
        </div>
      </header>

      <CartDrawer open={drawerOpen} onClose={() => setDrawerOpen(false)} />
    </>
  );
}
