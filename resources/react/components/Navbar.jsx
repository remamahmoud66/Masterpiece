import { useEffect, useRef, useState } from 'react';
import { Link, NavLink, useLocation } from 'react-router';
import Logo from './Logo.jsx';
import { useCart } from '../context/CartContext.jsx';
import { csrf, isArabic, t } from '../lib/api.js';

export default function Navbar() {
  const user = window.SALLA.user;
  const { cart } = useCart();
  const count = cart?.count ?? 0; // pieces in the gift being built (shown on the bag, phones)
  const { pathname } = useLocation();
  const [scrolled, setScrolled] = useState(false);
  const [open, setOpen] = useState(false); // the menu on phones
  const [accountOpen, setAccountOpen] = useState(false);
  const accountRef = useRef(null);
  // light is the house default; dark is a choice, remembered in this browser (spa.blade.php applies it before the first paint)
  const [dark, setDark] = useState(() => document.documentElement.dataset.theme === 'dark');

  function toggleTheme() {
    const next = !dark;
    setDark(next);
    if (next) document.documentElement.dataset.theme = 'dark';
    else delete document.documentElement.dataset.theme;
    try {
      localStorage.setItem('salla.theme', next ? 'dark' : 'light');
    } catch {
      /* private mode: it lasts for this page only */
    }
  }

  // On the home page the nav floats over the cover, then turns solid as soon as the page scrolls.
  useEffect(() => {
    const onScroll = () => setScrolled(window.scrollY > 8);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
    return () => window.removeEventListener('scroll', onScroll);
  }, []);

  // a new page closes the menus
  useEffect(() => {
    setOpen(false);
    setAccountOpen(false);
  }, [pathname]);

  // Escape closes the phone menu
  useEffect(() => {
    if (!open) return;
    const close = (e) => e.key === 'Escape' && setOpen(false);
    document.addEventListener('keydown', close);
    return () => document.removeEventListener('keydown', close);
  }, [open]);

  // a click anywhere else closes the account menu
  useEffect(() => {
    if (!accountOpen) return;
    const close = (e) => {
      if (!accountRef.current.contains(e.target)) setAccountOpen(false);
    };
    document.addEventListener('click', close);
    return () => document.removeEventListener('click', close);
  }, [accountOpen]);

  const classes = ['nav'];
  if (pathname === '/') classes.push('nav-over');
  if (scrolled || open) classes.push('scrolled'); // an open menu needs the solid bar: over the cover its words are white
  if (open) classes.push('open');

  const themeAndLanguage = (where) => (
    <>
      <button
        type="button"
        className={'theme-switch ' + where}
        onClick={toggleTheme}
        aria-pressed={dark}
        aria-label={dark ? t('Light mode') : t('Dark mode')}
        title={dark ? t('Light mode') : t('Dark mode')}
      >
        <i className={'bi ' + (dark ? 'bi-sun' : 'bi-moon')} aria-hidden="true"></i>
      </button>
      {/* the language is kept in the Laravel session, so this one is a real page load */}
      <a
        className={'lang-switch ' + where}
        href={'/language/' + (isArabic ? 'en' : 'ar')}
        lang={isArabic ? 'en' : 'ar'}
        aria-label={isArabic ? 'English' : 'العربية'}
        title={t('Language')}
      >
        {isArabic ? 'EN' : 'عربي'}
      </a>
    </>
  );

  return (
    <header className={classes.join(' ')} id="nav">
      <div className="container">
        <Link to="/" className="brand" aria-label={t('Salla')}>
          <Logo />
          <span className="wordmark">{isArabic ? 'سلة' : 'Salla'}</span>
        </Link>

        {/* phones: the menu and the search before the name, the account and the bag after it */}
        <div className="nav-start">
          <button
            className="icon-btn nav-toggle"
            type="button"
            onClick={() => setOpen(!open)}
            aria-label={open ? t('Close') : t('Menu')}
            aria-expanded={open}
          >
            <i className={'bi ' + (open ? 'bi-x-lg' : 'bi-list')} aria-hidden="true"></i>
          </button>
          <Link to="/products" state={{ search: true }} className="nav-icon" aria-label={t('Search…')}>
            <i className="bi bi-search" aria-hidden="true"></i>
          </Link>
        </div>

        <nav className="nav-links">
          <NavLink to="/baskets">{t('Baskets')}</NavLink>
          <NavLink to="/products">{t('Products')}</NavLink>
          <NavLink to="/ready-made">{t('Ready-made gifts')}</NavLink>
          <NavLink to="/cards">{t('Cards')}</NavLink>
          <NavLink to="/favorites">{t('Favorites')}</NavLink>
          <div className="nav-menu-extras">{themeAndLanguage('in-menu')}</div>
        </nav>

        <div className="nav-actions">
          {themeAndLanguage('in-bar')}

          {user ? (
            <div className={'dropdown' + (accountOpen ? ' open' : '')} ref={accountRef}>
              <button
                className="avatar nav-person"
                type="button"
                onClick={() => setAccountOpen(!accountOpen)}
                aria-label={t('Account')}
                aria-expanded={accountOpen}
              >
                <i className="bi bi-person"></i>
              </button>
              <div className="dropdown-menu">
                <div className="who">
                  <strong>{user.name}</strong>
                  <span>{user.email}</span>
                </div>
                {user.is_admin && (
                  <a href="/admin">
                    <i className="bi bi-grid-1x2"></i>
                    {t('Admin dashboard')}
                  </a>
                )}
                <Link to="/profile">
                  <i className="bi bi-person"></i>
                  {t('My Profile')}
                </Link>
                <Link to="/my-basket">
                  <i className="bi bi-bag"></i>
                  {t('My Basket')}
                </Link>
                <Link to="/occasions">
                  <i className="bi bi-calendar-heart"></i>
                  {t('My occasions')}
                </Link>
                <form method="POST" action="/logout">
                  <input type="hidden" name="_token" value={csrf} />
                  <button type="submit">
                    <i className="bi bi-box-arrow-right"></i>
                    {t('Log out')}
                  </button>
                </form>
              </div>
            </div>
          ) : (
            <>
              <Link to="/login" className="nav-text nav-hide-sm">
                {t('Login')}
              </Link>
              <Link to="/login" className="nav-icon nav-phone" aria-label={t('Login')}>
                <i className="bi bi-person" aria-hidden="true"></i>
              </Link>
              <Link to="/register" className="btn btn-sm nav-hide-sm">
                {t('Sign up')}
              </Link>
            </>
          )}
          <Link
            to="/checkout"
            className="nav-icon nav-phone nav-bag"
            aria-label={t('Your gift') + (count ? ' (' + count + ')' : '')}
          >
            <i className="bi bi-bag" aria-hidden="true"></i>
            {count > 0 && <b aria-hidden="true">{count}</b>}
          </Link>
        </div>
      </div>
    </header>
  );
}
