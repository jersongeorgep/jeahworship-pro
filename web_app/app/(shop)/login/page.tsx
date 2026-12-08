'use client';

import { Suspense, useState } from 'react';
import Link from 'next/link';
import { useRouter, useSearchParams } from 'next/navigation';
import { useAuth } from '@/contexts/AuthContext';
import { useToast } from '@/contexts/ToastContext';
import { errorMessage } from '@/lib/api';
import { IconArrowRight, IconEye, IconEyeOff, IconMusic } from '@/components/Icons';

export default function LoginPage() {
  return (
    <Suspense fallback={<div className="shop-container shop-auth" />}>
      <LoginForm />
    </Suspense>
  );
}

function LoginForm() {
  const { login } = useAuth();
  const { toast } = useToast();
  const router = useRouter();
  const params = useSearchParams();
  const redirect = params.get('redirect') || '/marketplace';

  const [loginField, setLoginField] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const submit = async (event: React.FormEvent) => {
    event.preventDefault();
    setBusy(true);
    setError(null);
    try {
      await login(loginField.trim(), password);
      toast('Welcome back to Jeah Worship!', 'success');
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
      <div className="shop-auth-card animate-fade">
        <div className="shop-auth-brand">
          <IconMusic size={24} />
        </div>
        <h1>Welcome back</h1>
        <p>Sign in with your Jeah Worship account to shop, manage your cart, and track orders.</p>

        <form onSubmit={submit}>
          <label>
            Email or mobile
            <div className="shop-input-wrap">
              <input
                value={loginField}
                onChange={(event) => setLoginField(event.target.value)}
                placeholder="name@example.com or phone"
                autoComplete="username"
                required
              />
            </div>
          </label>

          <label>
            Password
            <div className="shop-input-wrap">
              <input
                type={showPassword ? 'text' : 'password'}
                value={password}
                onChange={(event) => setPassword(event.target.value)}
                placeholder="Enter your password"
                autoComplete="current-password"
                required
              />
              <button
                type="button"
                className="shop-input-eye"
                onClick={() => setShowPassword((v) => !v)}
                aria-label={showPassword ? 'Hide password' : 'Show password'}
              >
                {showPassword ? <IconEyeOff size={17} /> : <IconEye size={17} />}
              </button>
            </div>
          </label>

          {error && <div className="shop-alert">{error}</div>}

          <button type="submit" className="shop-btn shop-btn-block" disabled={busy}>
            <span>{busy ? 'Signing in…' : 'Sign in'}</span>
            {!busy && <IconArrowRight size={16} />}
          </button>
        </form>

        <p className="shop-auth-foot">
          New here? Create an account in the Jeah Worship mobile app or{' '}
          <Link href="/">explore the home page</Link>.
        </p>
      </div>
    </div>
  );
}
