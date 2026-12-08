'use client';

import { useState } from 'react';
import Link from 'next/link';
import { useTheme } from '@/contexts/ThemeContext';
import { useAuth } from '@/contexts/AuthContext';
import { useCart } from '@/contexts/CartContext';
import { useToast } from '@/contexts/ToastContext';
import {
  IconArrowRight,
  IconBook,
  IconCheck,
  IconGlobe,
  IconHeart,
  IconMenu,
  IconMoon,
  IconMusic,
  IconSearch,
  IconShield,
  IconShoppingBag,
  IconSparkles,
  IconStar,
  IconStore,
  IconSun,
  IconX,
} from '@/components/Icons';
import styles from '@/app/page.module.css';

type HymnSample = {
  id: string;
  language: string;
  nativeName: string;
  count: string;
  number: string;
  title: string;
  keySig: string;
  tempo: string;
  chords: string[];
  verses: string[];
};

const HYMN_SAMPLES: HymnSample[] = [
  {
    id: 'ml',
    language: 'Malayalam',
    nativeName: 'മലയാളം',
    count: '2,400+ Hymns',
    number: 'Hymn #104',
    title: 'കൃപയാൽ ജീവിക്കുന്നു ഞാൻ',
    keySig: 'Key of G',
    tempo: '76 BPM',
    chords: ['G', 'D/F#', 'Em7', 'Cadd9'],
    verses: [
      'കൃപയാൽ ജീവിക്കുന്നു ഞാൻ, നിൻ സ്നേഹത്താൽ നിൽക്കുന്നു ഞാൻ',
      'ആരാധനയ്ക്കു യോഗ്യനാം, യേശുവേ എൻ രക്ഷകാ',
      'നിൻ നാമം വാഴ്ത്തിടുന്നു, എന്നെന്നും പാടിടുന്നു ഞാൻ',
    ],
  },
  {
    id: 'en',
    language: 'English',
    nativeName: 'English',
    count: '1,200+ Hymns',
    number: 'Hymn #218',
    title: 'Great Is Thy Faithfulness',
    keySig: 'Key of D',
    tempo: '82 BPM',
    chords: ['D', 'G/D', 'A7', 'Bm7'],
    verses: [
      'Great is Thy faithfulness, O God my Father,',
      'There is no shadow of turning with Thee;',
      'Morning by morning new mercies I see.',
    ],
  },
  {
    id: 'hi',
    language: 'Hindi',
    nativeName: 'हिन्दी',
    count: '750+ Hymns',
    number: 'Hymn #089',
    title: 'तेरी आराधना करूँ',
    keySig: 'Key of E',
    tempo: '74 BPM',
    chords: ['E', 'B/D#', 'C#m7', 'A2'],
    verses: [
      'तेरी आराधना करूँ, पाप क्षमा कर जीवन दे दे',
      'दया की याचना करूँ, तेरी शरण में आऊँ प्रभु',
      'तू ही है मेरा सहारा, तू ही है मेरा उद्धार',
    ],
  },
  {
    id: 'ta',
    language: 'Tamil',
    nativeName: 'தமிழ்',
    count: '680+ Hymns',
    number: 'Hymn #152',
    title: 'ஆராதனை நாயகனே',
    keySig: 'Key of C',
    tempo: '78 BPM',
    chords: ['C', 'G/B', 'Am7', 'Fmaj7'],
    verses: [
      'ஆராதனை நாயகனே, துதிக்கு பாத்திரரே',
      'உம் கிருபை என்றும் உள்ளது, உம் அன்பு மாறாதது',
      'முழு உள்ளத்தோடு பாடுவேன், உம் நாமம் உயர்த்துவேன்',
    ],
  },
];

const EXTRA_LANGUAGES = [
  { name: 'Telugu', native: 'తెలుగు', count: '420+ Hymns' },
  { name: 'Kannada', native: 'ಕನ್ನಡ', count: '310+ Hymns' },
];

export default function LandingClient() {
  const { theme, toggleTheme } = useTheme();
  const { user } = useAuth();
  const { itemCount } = useCart();
  const { toast } = useToast();

  const [activeLang, setActiveLang] = useState<string>('ml');
  const [fontScale, setFontScale] = useState<number>(1);
  const [showChords, setShowChords] = useState<boolean>(true);
  const [liked, setLiked] = useState<Record<string, boolean>>({});
  const [quickQuery, setQuickQuery] = useState('');
  const [mobileMenuOpen, setMobileMenuOpen] = useState(false);

  const currentHymn = HYMN_SAMPLES.find((h) => h.id === activeLang) ?? HYMN_SAMPLES[0];
  const isLiked = !!liked[currentHymn.id];

  const toggleLike = () => {
    const next = !isLiked;
    setLiked((prev) => ({ ...prev, [currentHymn.id]: next }));
    toast(
      next ? `Saved "${currentHymn.title}" to favorites` : 'Removed from favorites',
      next ? 'success' : 'info'
    );
  };

  const filteredSamples = HYMN_SAMPLES.filter((item) => {
    if (!quickQuery.trim()) return true;
    const q = quickQuery.toLowerCase();
    return (
      item.title.toLowerCase().includes(q) ||
      item.language.toLowerCase().includes(q) ||
      item.number.toLowerCase().includes(q) ||
      item.verses.some((v) => v.toLowerCase().includes(q))
    );
  });

  return (
    <div className={styles.page}>
      {/* Ambient Mesh Background */}
      <div className={styles.ambientWrap} aria-hidden="true">
        <div className={styles.orbPrimary} />
        <div className={styles.orbGold} />
        <div className={styles.gridOverlay} />
      </div>

      {/* Navigation */}
      <header className={styles.navWrap}>
        <nav className={styles.nav}>
          <Link href="/" className={styles.brand}>
            <span className={styles.brandMark}>
              <IconMusic size={18} />
            </span>
            <span className={styles.brandText}>
              Jeah <em>Worship</em>
            </span>
          </Link>

          <div className={styles.navLinks}>
            <a href="#preview">Hymn Reader</a>
            <a href="#languages">Languages</a>
            <a href="#features">Features</a>
            <Link href="/marketplace" className={styles.navHighlight}>
              <IconStore size={15} />
              Marketplace
            </Link>
          </div>

          <div className={styles.navActions}>
            <button
              type="button"
              className="icon-btn"
              onClick={toggleTheme}
              aria-label={`Switch to ${theme === 'dark' ? 'light' : 'dark'} mode`}
              title={`Switch to ${theme === 'dark' ? 'light' : 'dark'} mode`}
            >
              {theme === 'dark' ? <IconSun size={18} /> : <IconMoon size={18} />}
            </button>

            <Link href="/cart" className="icon-btn" aria-label="Shopping cart">
              <IconShoppingBag size={18} />
              {itemCount > 0 && <span className={styles.cartDot}>{itemCount}</span>}
            </Link>

            {user ? (
              <Link href="/marketplace" className="btn btn-primary">
                <span>{user.name.split(' ')[0]}</span>
                <IconArrowRight size={15} />
              </Link>
            ) : (
              <Link href="/login" className="btn btn-primary">
                <span>Sign In</span>
                <IconArrowRight size={15} />
              </Link>
            )}

            <button
              type="button"
              className={`icon-btn ${styles.mobileToggle}`}
              onClick={() => setMobileMenuOpen((v) => !v)}
              aria-label="Toggle navigation menu"
            >
              {mobileMenuOpen ? <IconX size={20} /> : <IconMenu size={20} />}
            </button>
          </div>
        </nav>

        {mobileMenuOpen && (
          <div className={styles.mobileDrawer}>
            <a href="#preview" onClick={() => setMobileMenuOpen(false)}>
              Hymn Reader
            </a>
            <a href="#languages" onClick={() => setMobileMenuOpen(false)}>
              Languages
            </a>
            <a href="#features" onClick={() => setMobileMenuOpen(false)}>
              Features
            </a>
            <Link href="/marketplace" onClick={() => setMobileMenuOpen(false)}>
              Marketplace
            </Link>
            <Link href="/orders" onClick={() => setMobileMenuOpen(false)}>
              My Orders
            </Link>
            <Link href="/login" className="btn btn-primary" onClick={() => setMobileMenuOpen(false)}>
              {user ? `Continue as ${user.name}` : 'Sign In'}
            </Link>
          </div>
        )}
      </header>

      {/* Hero Section */}
      <section className={styles.hero} id="preview">
        <div className={styles.heroLeft}>
          <div className={styles.eyebrowPill}>
            <IconSparkles size={14} />
            <span>Multilingual Worship & Marketplace Ecosystem</span>
          </div>

          <h1 className={styles.heroTitle}>
            Lift Up Your Voice <br />
            <span className={styles.heroAccent}>in Every Tongue.</span>
          </h1>

          <p className={styles.heroSubtitle}>
            Explore over 5,000 curated Pentecostal hymns and lyrics across Malayalam, English, Hindi,
            Tamil, and more — paired with an official marketplace for Bibles, songbooks, and
            sanctuary essentials.
          </p>

          <div className={styles.heroCtas}>
            <Link href="/marketplace" className="btn btn-primary">
              <IconStore size={17} />
              <span>Explore Marketplace</span>
              <IconArrowRight size={16} />
            </Link>
            <a href="#languages" className="btn btn-social">
              <IconBook size={17} />
              <span>Browse Languages</span>
            </a>
          </div>

          <div className={styles.trustRow}>
            <div className={styles.avatarStack} aria-hidden="true">
              <span>J</span>
              <span>M</span>
              <span>A</span>
              <span>S</span>
            </div>
            <div>
              <div className={styles.starsRow}>
                {[0, 1, 2, 3, 4].map((i) => (
                  <IconStar key={i} size={13} />
                ))}
                <strong>4.9 / 5</strong>
              </div>
              <p>Trusted by 50,000+ worshipers & local faith homes</p>
            </div>
          </div>
        </div>

        {/* Interactive Live Hymn Reader Preview */}
        <div className={styles.heroRight}>
          <div className={styles.hymnCard}>
            <div className={styles.hymnTopBar}>
              <div className={styles.langTabs} role="tablist" aria-label="Sample hymn languages">
                {HYMN_SAMPLES.map((sample) => (
                  <button
                    key={sample.id}
                    type="button"
                    role="tab"
                    aria-selected={activeLang === sample.id}
                    className={`${styles.langTab} ${activeLang === sample.id ? styles.langTabActive : ''}`}
                    onClick={() => setActiveLang(sample.id)}
                  >
                    {sample.language}
                  </button>
                ))}
              </div>
            </div>

            <div className={styles.hymnHeader}>
              <div>
                <span className={styles.hymnBadge}>
                  {currentHymn.number} · {currentHymn.keySig} · {currentHymn.tempo}
                </span>
                <h2 className={styles.hymnTitle}>{currentHymn.title}</h2>
              </div>

              <button
                type="button"
                className={`${styles.likeBtn} ${isLiked ? styles.likeBtnActive : ''}`}
                onClick={toggleLike}
                aria-label="Favorite hymn"
              >
                <IconHeart size={18} filled={isLiked} />
              </button>
            </div>

            {/* Interactive Controls */}
            <div className={styles.hymnControls}>
              <div className={styles.controlGroup}>
                <button
                  type="button"
                  className={styles.pillBtn}
                  onClick={() => setFontScale((s) => Math.max(0.85, Number((s - 0.1).toFixed(2))))}
                  aria-label="Decrease lyric font size"
                >
                  A−
                </button>
                <span className={styles.scaleLabel}>{Math.round(fontScale * 100)}%</span>
                <button
                  type="button"
                  className={styles.pillBtn}
                  onClick={() => setFontScale((s) => Math.min(1.3, Number((s + 0.1).toFixed(2))))}
                  aria-label="Increase lyric font size"
                >
                  A+
                </button>
              </div>

              <button
                type="button"
                className={`${styles.pillBtn} ${showChords ? styles.pillBtnActive : ''}`}
                onClick={() => setShowChords((v) => !v)}
              >
                <IconMusic size={13} />
                <span>{showChords ? 'Chords On' : 'Chords Off'}</span>
              </button>
            </div>

            {showChords && (
              <div className={styles.chordStrip}>
                {currentHymn.chords.map((chord) => (
                  <span key={chord} className={styles.chordPill}>
                    {chord}
                  </span>
                ))}
              </div>
            )}

            <div className={styles.verseBox} style={{ fontSize: `${15.5 * fontScale}px` }}>
              {currentHymn.verses.map((line, idx) => (
                <p key={idx}>{line}</p>
              ))}
            </div>

            <div className={styles.hymnFooter}>
              <span>Interactive Preview · Try switching languages & font scale</span>
              <Link href="/login" className={styles.hymnFooterLink}>
                Open full library <IconArrowRight size={14} />
              </Link>
            </div>
          </div>

          <div className={styles.floatingChipTop}>
            <span className={styles.liveDot} />
            <span>Instant Multilingual Search</span>
          </div>
          <div className={styles.floatingChipBottom}>
            <IconShield size={15} />
            <span>Verified Official Lyrics</span>
          </div>
        </div>
      </section>

      {/* Stats Strip */}
      <section className={styles.statsSection} aria-label="Platform statistics">
        <div className={styles.statCard}>
          <span className={styles.statIcon}>
            <IconMusic size={22} />
          </span>
          <h3>5,000+</h3>
          <p>Curated Hymns & Lyrics</p>
        </div>
        <div className={styles.statCard}>
          <span className={styles.statIcon}>
            <IconGlobe size={22} />
          </span>
          <h3>6+</h3>
          <p>Regional & Global Languages</p>
        </div>
        <div className={styles.statCard}>
          <span className={styles.statIcon}>
            <IconHeart size={22} />
          </span>
          <h3>50k+</h3>
          <p>Active Worshipers</p>
        </div>
        <div className={styles.statCard}>
          <span className={styles.statIcon}>
            <IconStore size={22} />
          </span>
          <h3>100%</h3>
          <p>Protected Marketplace Orders</p>
        </div>
      </section>

      {/* Interactive Language Explorer */}
      <section className={styles.section} id="languages">
        <div className={styles.sectionHead}>
          <div>
            <span className={styles.sectionEyebrow}>Multilingual Library</span>
            <h2>Sing together in the language of your heart</h2>
          </div>

          <div className={styles.inlineSearch}>
            <IconSearch size={16} />
            <input
              type="text"
              value={quickQuery}
              onChange={(e) => setQuickQuery(e.target.value)}
              placeholder="Filter sample hymns or languages…"
              aria-label="Filter sample hymns"
            />
            {quickQuery && (
              <button
                type="button"
                className={styles.clearInline}
                onClick={() => setQuickQuery('')}
                aria-label="Clear filter"
              >
                <IconX size={14} />
              </button>
            )}
          </div>
        </div>

        <div className={styles.langGrid}>
          {filteredSamples.map((item) => (
            <button
              key={item.id}
              type="button"
              className={`${styles.langCard} ${activeLang === item.id ? styles.langCardActive : ''}`}
              onClick={() => {
                setActiveLang(item.id);
                document.getElementById('preview')?.scrollIntoView({ behavior: 'smooth' });
              }}
            >
              <div className={styles.langCardTop}>
                <span className={styles.langNative}>{item.nativeName}</span>
                <span className={styles.langCount}>{item.count}</span>
              </div>
              <h3>{item.language}</h3>
              <p className={styles.langSampleTitle}>{item.title}</p>
              <span className={styles.langCta}>
                Preview in reader <IconArrowRight size={14} />
              </span>
            </button>
          ))}

          {!quickQuery.trim() &&
            EXTRA_LANGUAGES.map((lang) => (
              <Link key={lang.name} href="/login" className={styles.langCard}>
                <div className={styles.langCardTop}>
                  <span className={styles.langNative}>{lang.native}</span>
                  <span className={styles.langCount}>{lang.count}</span>
                </div>
                <h3>{lang.name}</h3>
                <p className={styles.langSampleTitle}>Full hymnbook collection in Jeah Worship</p>
                <span className={styles.langCta}>
                  Sign in to access <IconArrowRight size={14} />
                </span>
              </Link>
            ))}
        </div>
      </section>

      {/* Bento Features + Marketplace Spotlight */}
      <section className={styles.section} id="features">
        <div className={styles.sectionHead}>
          <div>
            <span className={styles.sectionEyebrow}>Designed for Worship</span>
            <h2>Built for congregations, choirs & daily devotion</h2>
          </div>
        </div>

        <div className={styles.bentoGrid}>
          <div className={`${styles.bentoCard} ${styles.bentoWide}`}>
            <div className={styles.bentoIcon}>
              <IconStore size={24} />
            </div>
            <span className={styles.bentoTag}>Official Store</span>
            <h3>Jeah Worship Marketplace</h3>
            <p>
              Shop study Bibles, multilingual hymnals, acoustic worship tools, and meaningful
              Christian gifts — directly from verified sellers with transparent tracking and buyer
              protection.
            </p>
            <div className={styles.bentoPerks}>
              <span>
                <IconCheck size={14} /> Verified Sellers
              </span>
              <span>
                <IconCheck size={14} /> Per-Seller Fulfilment
              </span>
              <span>
                <IconCheck size={14} /> Easy Returns
              </span>
            </div>
            <div className={styles.bentoAction}>
              <Link href="/marketplace" className="btn btn-primary">
                <span>Browse Marketplace</span>
                <IconArrowRight size={16} />
              </Link>
              <Link href="/orders" className="btn btn-social">
                Track Orders
              </Link>
            </div>
          </div>

          <div className={styles.bentoCard}>
            <div className={styles.bentoIcon}>
              <IconBook size={24} />
            </div>
            <h3>Smart Hymn Indexing</h3>
            <p>
              Jump directly to any hymn number, refrain, or transliterated lyric in milliseconds
              during live service.
            </p>
          </div>

          <div className={styles.bentoCard}>
            <div className={styles.bentoIcon}>
              <IconSparkles size={24} />
            </div>
            <h3>Sanctuary Dark Mode</h3>
            <p>
              Designed for dimly lit evening meetings and stage tablets — toggle seamlessly between
              daylight and midnight themes.
            </p>
            <button type="button" className={styles.inlineActionBtn} onClick={toggleTheme}>
              {theme === 'dark' ? <IconSun size={15} /> : <IconMoon size={15} />}
              <span>Try {theme === 'dark' ? 'Light' : 'Dark'} Mode</span>
            </button>
          </div>
        </div>
      </section>

      {/* Footer */}
      <footer className={styles.footer}>
        <div className={styles.footerInner}>
          <div className={styles.footerBrand}>
            <div className={styles.brand}>
              <span className={styles.brandMark}>
                <IconMusic size={17} />
              </span>
              <span className={styles.brandText}>
                Jeah <em>Worship</em>
              </span>
            </div>
            <p>
              Empowering churches and believers with multilingual hymns, lyrics, and trusted
              worship resources.
            </p>
          </div>

          <div className={styles.footerCols}>
            <div>
              <h4>Platform</h4>
              <a href="#preview">Hymn Reader</a>
              <a href="#languages">Languages</a>
              <a href="#features">Features</a>
            </div>
            <div>
              <h4>Marketplace</h4>
              <Link href="/marketplace">Browse Catalogue</Link>
              <Link href="/cart">Shopping Cart</Link>
              <Link href="/orders">My Orders</Link>
            </div>
            <div>
              <h4>Account</h4>
              <Link href="/login">Marketplace Sign In</Link>
              <Link href="/auth/login">Worship Account Login</Link>
            </div>
          </div>
        </div>

        <div className={styles.footerBottom}>
          <span>
            &copy; {new Date().getFullYear()} Jeah Worship. Managed by JeahTech Business Solution.
          </span>
          <span>Made with reverence for worship communities worldwide</span>
        </div>
      </footer>
    </div>
  );
}
