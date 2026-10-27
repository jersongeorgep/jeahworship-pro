'use client';

import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import { api, AuthUser, getToken, setToken } from '@/lib/api';

type AuthContextValue = {
  user: AuthUser | null;
  token: string | null;
  loading: boolean;
  login: (login: string, password: string) => Promise<void>;
  logout: () => void;
};

const AuthContext = createContext<AuthContextValue | undefined>(undefined);

export function AuthProvider({ children }: { children: React.ReactNode }) {
  const [user, setUser] = useState<AuthUser | null>(null);
  const [token, setTokenState] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    let active = true;

    const hydrate = async () => {
      await Promise.resolve();
      const stored = getToken();
      if (!active) return;

      setTokenState(stored);

      if (!stored) {
        setLoading(false);
        return;
      }

      try {
        const profile = await api.me();
        if (active) setUser(profile);
      } catch {
        setToken(null);
        if (active) setTokenState(null);
      } finally {
        if (active) setLoading(false);
      }
    };

    hydrate();

    return () => {
      active = false;
    };
  }, []);

  const login = useCallback(async (loginField: string, password: string) => {
    const response = await api.login(loginField, password);
    setToken(response.token);
    setTokenState(response.token);
    setUser(response.user);
  }, []);

  const logout = useCallback(() => {
    setToken(null);
    setTokenState(null);
    setUser(null);
  }, []);

  const value = useMemo(
    () => ({ user, token, loading, login, logout }),
    [user, token, loading, login, logout]
  );

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth() {
  const context = useContext(AuthContext);
  if (!context) {
    throw new Error('useAuth must be used inside AuthProvider');
  }
  return context;
}
