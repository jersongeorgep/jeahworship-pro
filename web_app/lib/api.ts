const API_BASE =
  process.env.NEXT_PUBLIC_API_BASE_URL?.replace(/\/$/, '') ?? 'http://localhost:8000/api';

export const TOKEN_KEY = 'jeah_token';

export function getToken(): string | null {
  if (typeof window === 'undefined') return null;
  return window.localStorage.getItem(TOKEN_KEY);
}

export function setToken(token: string | null) {
  if (typeof window === 'undefined') return;
  if (token) {
    window.localStorage.setItem(TOKEN_KEY, token);
  } else {
    window.localStorage.removeItem(TOKEN_KEY);
  }
}

export class ApiError extends Error {
  status: number;
  payload: unknown;

  constructor(message: string, status: number, payload: unknown) {
    super(message);
    this.status = status;
    this.payload = payload;
  }
}

export async function apiFetch<T>(path: string, options: RequestInit & { auth?: boolean } = {}): Promise<T> {
  const { auth = true, headers, ...rest } = options;
  const token = auth ? getToken() : null;

  const response = await fetch(`${API_BASE}${path}`, {
    ...rest,
    headers: {
      Accept: 'application/json',
      ...(rest.body ? { 'Content-Type': 'application/json' } : {}),
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
      ...headers,
    },
  });

  const text = await response.text();
  const payload = text ? safeJson(text) : null;

  if (!response.ok) {
    throw new ApiError(payloadMessage(payload) ?? `Request failed (${response.status})`, response.status, payload);
  }

  return payload as T;
}

function safeJson(text: string): unknown {
  try {
    return JSON.parse(text);
  } catch {
    return text;
  }
}

function payloadMessage(payload: unknown): string | null {
  if (payload && typeof payload === 'object') {
    const message = (payload as { message?: unknown }).message;
    if (typeof message === 'string' && message) return message;
  }
  return null;
}

export function errorMessage(err: unknown, fallback = 'Something went wrong.'): string {
  if (err instanceof ApiError || err instanceof Error) return err.message || fallback;
  if (typeof err === 'string' && err) return err;
  return fallback;
}

export type MarketplaceCategory = {
  id: number;
  name: string;
  slug: string;
  icon?: string | null;
  children?: MarketplaceCategory[];
};

export type MarketplaceProduct = {
  id: number;
  slug: string | null;
  name: string;
  description: string | null;
  price: number;
  stock: number;
  sku: string | null;
  brand: string | null;
  condition: string | null;
  status: string;
  is_published: boolean;
  shipping_fee: number;
  is_returnable: boolean;
  return_window_days: number;
  rating_average: number;
  rating_count: number;
  sold_count: number;
  image: string | null;
  category: string | null;
  marketplace_category?: { id: number; name: string; slug: string } | null;
  is_official?: boolean;
  seller?: { id: number; name: string; is_official?: boolean } | null;
  variations?: {
    id: number;
    name: string;
    value: string;
    price: number | null;
    stock: number;
    is_active: boolean;
  }[];
};

export type CartLine = {
  cart_item_id: number;
  product_id: number;
  product_variation_id: number | null;
  name: string;
  variation: string | null;
  image: string | null;
  seller_id: number;
  unit_price: number;
  quantity: number;
  line_total: number;
  available_stock: number;
};

export type PriceTotals = {
  currency: string;
  subtotal: number;
  discount: number;
  shipping: number;
  buyer_fee: number;
  tax: number;
  total: number;
  coupon_code: string | null;
};

export type CartSummary = { items: CartLine[]; totals: PriceTotals };

export type MarketplaceAddress = {
  id: number;
  label: string | null;
  recipient_name: string;
  phone: string;
  line1: string;
  line2: string | null;
  area: string | null;
  city: string;
  state: string;
  pincode: string;
  country: string | null;
  landmark: string | null;
  is_default: boolean;
  type: string | null;
};

export type OrderAddress = {
  recipient_name?: string;
  phone?: string;
  line1?: string;
  line2?: string | null;
  area?: string | null;
  city?: string;
  state?: string;
  pincode?: string;
  country?: string | null;
};

export type PaymentIntent = {
  driver?: string;
  gateway?: string;
  reference?: string | null;
  amount?: number;
  currency?: string;
  client_secret?: string | null;
  key?: string | null;
  payload?: unknown;
};

export type MarketplaceOrder = {
  id: number;
  order_number: string;
  status: string;
  payment_status: string;
  settlement_status: string;
  currency: string;
  subtotal: number;
  discount_amount: number;
  shipping_amount: number;
  buyer_fee_amount: number;
  seller_fee_amount: number;
  tax_amount: number;
  total_amount: number;
  seller_payout_amount: number;
  payment_method: string | null;
  payment_reference: string | null;
  carrier: string | null;
  tracking_number: string | null;
  tracking_url: string | null;
  address: OrderAddress | null;
  notes: string | null;
  created_at: string | null;
  items?: {
    id: number;
    product_id: number;
    product_name: string;
    variation_name: string | null;
    image: string | null;
    quantity: number;
    unit_price: number;
    line_total: number;
  }[];
  seller?: { id: number; name: string } | null;
  buyer?: { id: number; name: string } | null;
  events?: { id: number; type: string; description: string | null; created_at: string | null }[];
};

export type Checkout = {
  id: number;
  reference: string;
  status: string;
  currency: string;
  subtotal: number;
  discount_amount: number;
  shipping_amount: number;
  buyer_fee_amount: number;
  tax_amount: number;
  total_amount: number;
  coupon_code: string | null;
  payment_method: string | null;
  address: OrderAddress | null;
  orders?: MarketplaceOrder[];
};

export type Paginated<T> = {
  data: T[];
  current_page: number;
  last_page: number;
  total: number;
  per_page: number;
};

export type AuthUser = {
  id: number;
  name: string;
  email?: string | null;
  mobile?: string | null;
};

export const api = {
  login: (login: string, password: string) =>
    apiFetch<{ token: string; user: AuthUser; role?: string }>('/auth/login', {
      method: 'POST',
      body: JSON.stringify({ login, password }),
      auth: false,
    }),

  me: () => apiFetch<AuthUser>('/auth/me'),

  categories: async () => (await apiFetch<{ data: MarketplaceCategory[] }>('/v1/marketplace/categories')).data,

  products: (params: Record<string, string | number | undefined> = {}) =>
    apiFetch<Paginated<MarketplaceProduct>>(`/v1/marketplace/products${query(params)}`, { auth: false }),

  product: async (id: number | string) =>
    (await apiFetch<{ data: MarketplaceProduct }>(`/v1/marketplace/products/${id}`, { auth: false })).data,

  related: async (id: number | string) =>
    (await apiFetch<{ data: MarketplaceProduct[] }>(`/v1/marketplace/products/${id}/related`, { auth: false })).data,

  cart: () => apiFetch<CartSummary>('/v1/marketplace/cart'),

  addToCart: (product_id: number, quantity = 1, product_variation_id?: number | null) =>
    apiFetch<CartSummary>('/v1/marketplace/cart', {
      method: 'POST',
      body: JSON.stringify({ product_id, quantity, product_variation_id }),
    }),

  updateCartItem: (id: number, quantity: number) =>
    apiFetch<CartSummary>(`/v1/marketplace/cart/${id}`, {
      method: 'PATCH',
      body: JSON.stringify({ quantity }),
    }),

  removeCartItem: (id: number) =>
    apiFetch<CartSummary>(`/v1/marketplace/cart/${id}`, { method: 'DELETE' }),

  clearCart: () => apiFetch<CartSummary>('/v1/marketplace/cart', { method: 'DELETE' }),

  addresses: async () =>
    (await apiFetch<{ data: MarketplaceAddress[] }>('/v1/marketplace/addresses')).data,

  createAddress: async (payload: Record<string, unknown>) =>
    (await apiFetch<{ address: MarketplaceAddress }>('/v1/marketplace/addresses', {
      method: 'POST',
      body: JSON.stringify(payload),
    })).address,

  createCheckout: (payload: Record<string, unknown>) =>
    apiFetch<{ checkout: Checkout; payment: PaymentIntent; totals: PriceTotals }>('/v1/marketplace/checkouts', {
      method: 'POST',
      body: JSON.stringify(payload),
    }),

  payCheckout: async (id: number, method: string) =>
    (await apiFetch<{ checkout: Checkout }>(`/v1/marketplace/checkouts/${id}/pay`, {
      method: 'POST',
      body: JSON.stringify({ method }),
    })).checkout,

  orders: (params: Record<string, string | number | undefined> = {}) =>
    apiFetch<Paginated<MarketplaceOrder>>(`/v1/marketplace/orders${query(params)}`),

  order: async (id: number | string) =>
    (await apiFetch<{ data: MarketplaceOrder }>(`/v1/marketplace/orders/${id}`)).data,

  cancelOrder: async (id: number, reason: string) =>
    (await apiFetch<{ order: MarketplaceOrder }>(`/v1/marketplace/orders/${id}/cancel`, {
      method: 'POST',
      body: JSON.stringify({ reason }),
    })).order,

  returnOrder: async (id: number, reason: string) =>
    (await apiFetch<{ order: MarketplaceOrder }>(`/v1/marketplace/orders/${id}/return`, {
      method: 'POST',
      body: JSON.stringify({ reason }),
    })).order,
};

function query(params: Record<string, string | number | undefined>) {
  const search = new URLSearchParams();
  Object.entries(params).forEach(([key, value]) => {
    if (value !== undefined && value !== '' && value !== null) {
      search.set(key, String(value));
    }
  });
  const encoded = search.toString();
  return encoded ? `?${encoded}` : '';
}

export function formatMoney(value: number | string | null | undefined, currency = 'INR') {
  const amount = Number(value ?? 0);
  return new Intl.NumberFormat('en-IN', {
    style: 'currency',
    currency: currency || 'INR',
    maximumFractionDigits: 2,
  }).format(amount);
}
