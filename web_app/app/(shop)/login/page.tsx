'use client';

import { Suspense, useState } from 'react';
import Link from 'next/link';
import { useRouter, useSearchParams } from 'next/navigation';
import { useAuth } from '@/contexts/AuthContext';
import { errorMessage } from '@/lib/api';

export default function LoginPage() {
  return (
    <Suspense fallback={<div className="shop-container shop-auth" />}>
      <LoginForm />
    </Suspense>
  );
}

function LoginForm() {
  const { login } = useAuth();
  const router = useRouter();
  const params = useSearchParams();
  const redirect = params.get('redirect') || '/marketplace';

  const [loginField, setLoginField] = useState('');
  const [password, setPassword] = useState('');
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const submit = async (event: React.FormEvent) => {
    event.preventDefault();
    setBusy(true);
    setError(null);
    try {
      await login(loginField.trim(), password);
      router.push(redirect);
      router.refresh();
    } catch (err) {
      setError(errorMessage(err, 'Could not sign in. Check your credentials.'));
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="shop-container shop-auth">
      <div className="shop-auth-card">
        <h1>Sign in</h1>
        <p>Use your Jeah Worship account to shop and track orders.</p>

        <form onSubmit={submit}>
          <label>
            Email or mobile
            <input
              value={loginField}
              onChange={(event) => setLoginField(event.target.value)}
              autoComplete="username"
              required
            />
          </label>
          <label>
            Password
            <input
              type="password"
              value={password}
              onChange={(event) => setPassword(event.target.value)}
              autoComplete="current-password"
              required
            />
          </label>

          {error && <div className="shop-alert">{error}</div>}

          <button type="submit" className="shop-btn shop-btn-block" disabled={busy}>
            {busy ? 'Signing in…' : 'Sign in'}
          </button>
        </form>

        <p className="shop-auth-foot">
          New here? Create an account in the Jeah Worship app or <Link href="/">visit the home page</Link>.
        </p>
      </div>
    </div>
  );
}
