import Link from 'next/link';
import styles from './page.module.css';

export default function LandingPage() {
  return (
    <main className={styles.main}>
      {/* Navigation */}
      <nav className={styles.nav}>
        <div className={styles.logoContainer}>
          <div className={styles.logoPlaceholder}>JW</div>
          <span>Jeah Worship</span>
        </div>
        <div className={styles.navLinks}>
          <Link href="#hymns">Hymns</Link>
          <Link href="/marketplace">Marketplace</Link>
          <Link href="#about">About</Link>
          <Link href="/auth/login" className="btn btn-primary">Login</Link>
        </div>
      </nav>

      {/* Hero Section */}
      <header className={styles.heroSection}>
        <div className={styles.heroContent}>
          <h1 className="animate-fade">Lift Up Your Voice <br /> <span>with Jeah Worship</span></h1>
          <p className="animate-fade">Access the largest collection of Pentecostal hymns and lyrics in Malayalam, English, Hindi, and more than 6 languages.</p>
          <div className={`${styles.ctaContainer} animate-fade`}>
            <Link href="/hymns" className="btn btn-primary">Browse Hymns</Link>
            <Link href="/auth/register" className="btn btn-social">Create Account</Link>
          </div>
        </div>

        {/* Background visual element */}
        <div className={styles.heroVisual}>
          <div className={styles.glassBlob1}></div>
          <div className={styles.glassBlob2}></div>
        </div>
      </header>

      {/* Stats Section */}
      <section className={styles.statsSection}>
        <div className={styles.statCard}>
          <h3>5,000+</h3>
          <p>Hymns</p>
        </div>
        <div className={styles.statCard}>
          <h3>6+</h3>
          <p>Languages</p>
        </div>
        <div className={styles.statCard}>
          <h3>50k+</h3>
          <p>Worshipers</p>
        </div>
      </section>

      {/* Footer */}
      <footer className={styles.footer}>
        <div className={styles.footerBottom}>
          <p>&copy; {new Date().getFullYear()} Jeah Worship. Managed by JeahTech Business Solution.</p>
        </div>
      </footer>
    </main>
  );
}
