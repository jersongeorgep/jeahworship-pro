'use client';

import { useState } from 'react';
import Link from 'next/link';
import { useRouter } from 'next/navigation';
import { useAuth } from '@/contexts/AuthContext';
import { useTheme } from '@/contexts/ThemeContext';
import { useToast } from '@/contexts/ToastContext';
import { errorMessage } from '@/lib/api';
import {
  IconArrowRight,
  IconEye,
  IconEyeOff,
  IconMoon,
  IconMusic,
  IconSun,
} from '@/components/Icons';
import styles from './login.module.css';

export default function AuthLoginPage() {
  const { login } = useAuth();
  const { theme, toggleTheme } = useTheme();
  const { toast } = useToast();
  const router = useRouter();

  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const handleLogin = async (e: React.FormEvent) => {
    e.preventDefault();
    setLoading(true);
    setError(null);
    try {
      await login(email.trim(), password);
      toast('Signed in successfully!', 'success');
      router.push('/marketplace');
    } catch (err) {
      setError(errorMessage(err, 'Invalid credentials. Please try again.'));
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className={styles.container}>
      <div className={styles.blob1} aria-hidden="true" />
      <div className={styles.blob2} aria-hidden="true" />

      <div className={styles.topBar}>
        <Link href="/" className={styles.backLink}>
          <span className={styles.miniLogo}>
            <IconMusic size={16} />
          </span>
          <span>Jeah Worship</span>
        </Link>
        <button
          type="button"
          className="icon-btn"
          onClick={toggleTheme}
          aria-label={`Switch to ${theme === 'dark' ? 'light' : 'dark'} mode`}
        >
          {theme === 'dark' ? <IconSun size={17} /> : <IconMoon size={17} />}
        </button>
      </div>

      <main className={`${styles.authCard} glass-card animate-fade`}>
        <div className={styles.header}>
          <div className={styles.logo}>
            <IconMusic size={26} />
          </div>
          <h2>Welcome Back</h2>
          <p>Sign in to access your personalized hymns collection and marketplace orders.</p>
        </div>

        <form onSubmit={handleLogin} className={styles.form}>
          <div className={styles.inputGroup}>
            <label htmlFor="auth-login-id">Mobile or Email</label>
            <input
              id="auth-login-id"
              type="text"
              className="input-field"
              placeholder="Enter your email or mobile number"
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              autoComplete="username"
              required
            />
          </div>

          <div className={styles.inputGroup}>
            <label htmlFor="auth-login-pw">Password</label>
            <div className={styles.passwordWrap}>
              <input
                id="auth-login-pw"
                type={showPassword ? 'text' : 'password'}
                className="input-field"
                placeholder="••••••••"
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                autoComplete="current-password"
                required
              />
              <button
                type="button"
                className={styles.eyeBtn}
                onClick={() => setShowPassword((v) => !v)}
                aria-label={showPassword ? 'Hide password' : 'Show password'}
              >
                {showPassword ? <IconEyeOff size={17} /> : <IconEye size={17} />}
              </button>
            </div>
          </div>

          {error && <div className="shop-alert">{error}</div>}

          <button type="submit" className="btn btn-primary" disabled={loading}>
            <span>{loading ? 'Signing in…' : 'Sign In'}</span>
            {!loading && <IconArrowRight size={16} />}
          </button>
        </form>

        <div className={styles.divider}>
          <span>OR</span>
        </div>

        <div className={styles.socialLogins}>
          <Link href="/marketplace" className="btn btn-social">
            Continue as Guest to Marketplace
          </Link>
        </div>

        <p className={styles.footerLink}>
          Back to <Link href="/">Jeah Worship Home</Link>
        </p>
      </main>
    </div>
  );
}
