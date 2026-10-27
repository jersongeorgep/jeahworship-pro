'use client';

import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import { api, CartLine, CartSummary, PriceTotals } from '@/lib/api';
import { useAuth } from './AuthContext';

const emptyTotals = (): PriceTotals => ({
  currency: 'INR',
  subtotal: 0,
  discount: 0,
  shipping: 0,
  buyer_fee: 0,
  tax: 0,
  total: 0,
  coupon_code: null,
});

type CartContextValue = {
  items: CartLine[];
  totals: PriceTotals;
  loading: boolean;
  itemCount: number;
  refresh: () => Promise<void>;
  addToCart: (productId: number, quantity?: number, variationId?: number | null) => Promise<void>;
  updateQuantity: (cartItemId: number, quantity: number) => Promise<void>;
  removeItem: (cartItemId: number) => Promise<void>;
  clear: () => Promise<void>;
};

const CartContext = createContext<CartContextValue | undefined>(undefined);

export function CartProvider({ children }: { children: React.ReactNode }) {
  const { token } = useAuth();
  const [items, setItems] = useState<CartLine[]>([]);
  const [totals, setTotals] = useState<PriceTotals>(emptyTotals());
  const [loading, setLoading] = useState(false);

  const apply = useCallback((summary: CartSummary) => {
    setItems(summary.items ?? []);
    setTotals(summary.totals ?? emptyTotals());
  }, []);

  const refresh = useCallback(async () => {
    if (!token) {
      setItems([]);
      setTotals(emptyTotals());
      return;
    }

    setLoading(true);
    try {
      apply(await api.cart());
    } finally {
      setLoading(false);
    }
  }, [apply, token]);

  useEffect(() => {
    refresh().catch(() => undefined);
  }, [refresh]);

  const addToCart = useCallback(
    async (productId: number, quantity = 1, variationId?: number | null) => {
      if (!token) {
        throw new Error('Please sign in to add products to your cart.');
      }
      apply(await api.addToCart(productId, quantity, variationId));
    },
    [apply, token]
  );

  const updateQuantity = useCallback(
    async (cartItemId: number, quantity: number) => {
      if (quantity <= 0) {
        apply(await api.removeCartItem(cartItemId));
        return;
      }
      apply(await api.updateCartItem(cartItemId, quantity));
    },
    [apply]
  );

  const removeItem = useCallback(
    async (cartItemId: number) => {
      apply(await api.removeCartItem(cartItemId));
    },
    [apply]
  );

  const clear = useCallback(async () => {
    if (!token) {
      setItems([]);
      setTotals(emptyTotals());
      return;
    }
    apply(await api.clearCart());
  }, [apply, token]);

  const itemCount = useMemo(() => items.reduce((sum, item) => sum + item.quantity, 0), [items]);

  const value = useMemo(
    () => ({ items, totals, loading, itemCount, refresh, addToCart, updateQuantity, removeItem, clear }),
    [items, totals, loading, itemCount, refresh, addToCart, updateQuantity, removeItem, clear]
  );

  return <CartContext.Provider value={value}>{children}</CartContext.Provider>;
}

export function useCart() {
  const context = useContext(CartContext);
  if (!context) {
    throw new Error('useCart must be used inside CartProvider');
  }
  return context;
}
