'use client';

import { useState } from 'react';
import Link from 'next/link';
import styles from './login.module.css';

export default function LoginPage() {
     const [email, setEmail] = useState('');
     const [password, setPassword] = useState('');
     const [loading, setLoading] = useState(false);

     const handleLogin = (e: React.FormEvent) => {
          e.preventDefault();
          setLoading(true);
          // Simulate login
          setTimeout(() => {
               setLoading(false);
               alert('Login successful! (Simulation)');
          }, 1500);
     };

     return (
          <div className={styles.container}>
               {/* Background blobs for depth */}
               <div className={styles.blob1}></div>
               <div className={styles.blob2}></div>

               <main className={`${styles.authCard} glass-card animate-fade`}>
                    <div className={styles.header}>
                         <div className={styles.logo}>JW</div>
                         <h2>Welcome Back</h2>
                         <p>Login to access your personalized hymns collection.</p>
                    </div>

                    <form onSubmit={handleLogin} className={styles.form}>
                         <div className={styles.inputGroup}>
                              <label>Mobile or Email</label>
                              <input
                                   type="text"
                                   className="input-field"
                                   placeholder="Enter your email"
                                   value={email}
                                   onChange={(e) => setEmail(e.target.value)}
                                   required
                              />
                         </div>

                         <div className={styles.inputGroup}>
                              <label>Password</label>
                              <input
                                   type="password"
                                   className="input-field"
                                   placeholder="••••••••"
                                   value={password}
                                   onChange={(e) => setPassword(e.target.value)}
                                   required
                              />
                         </div>

                         <div className={styles.forgotPass}>
                              <Link href="/auth/forgot">Forgot password?</Link>
                         </div>

                         <button type="submit" className="btn btn-primary" disabled={loading}>
                              {loading ? 'Signing in...' : 'Sign In'}
                         </button>
                    </form>

                    <div className={styles.divider}>
                         <span>OR</span>
                    </div>

                    <div className={styles.socialLogins}>
                         <button className="btn btn-social">Continue with Google</button>
                         <button className="btn btn-social">Continue with Facebook</button>
                    </div>

                    <p className={styles.footerLink}>
                         Don&apos;t have an account? <Link href="/auth/register">Sign Up</Link>
                    </p>
               </main>
          </div>
     );
}
