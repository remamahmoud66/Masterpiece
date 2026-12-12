import { useEffect, useRef, useState } from 'react';
import { Link, Navigate, Outlet, useLocation } from 'react-router';
import Logo from '../../components/Logo.jsx';
import { passVeil } from '../../components/Layout.jsx';
import { api, isArabic, t } from '../../lib/api.js';
import usePageStyle from '../../lib/usePageStyle.js';
import { useToast } from '../../context/ToastContext.jsx';
import Skeleton from '../../components/Skeleton.jsx';

/**
 * Around the login, sign-up and forgot-password pages: gift pictures gliding in two columns on one side,
 * the form on the other (no navbar, the customer is here for one thing).
 * The pages read { reset_email, reset_verified, google } from useOutletContext().
 */
export default function AuthLayout() {
  usePageStyle('auth');
  const { pathname } = useLocation();
  const toast = useToast();
  const [info, setInfo] = useState(null);
  const first = useRef(true);

  // a message from the server ("We sent a 6-digit code"), once
  useEffect(() => {
    if (window.SALLA.flash) toast(window.SALLA.flash.message, window.SALLA.flash.type);
    api('GET', '/api/pages/auth')
      .then(setInfo)
      .catch(() => setInfo({ columns: [[], []] }));
  }, []);

  useEffect(() => {
    if (!first.current) passVeil();
    first.current = false;
    window.scrollTo(0, 0);
  }, [pathname]);

  // already signed in (the server's "guest" rule, for a move inside the app): nothing to do here
  if (window.SALLA.user) return <Navigate to="/" replace />;

  return (
    <div className="auth">
      <aside className="auth-art" aria-hidden="true">
        <Link to="/" className="brand light" tabIndex={-1}>
          <Logo />
          <span className="wordmark">{isArabic ? 'سلة' : 'Salla'}</span>
        </Link>
        <div className="columns">
          {(info?.columns || [[], []]).map((column, c) => (
            <div key={c} className={'col col-' + c}>
              {/* each column twice, so the gliding loops without a gap */}
              {[...column, ...column].map((src, i) => (
                <figure key={i}>
                  <img src={src} alt="" />
                </figure>
              ))}
            </div>
          ))}
        </div>
        <div className="auth-quote">
          <p className="serif">
            {t('Gifts built by you,')} {t('wrapped by us.')}
          </p>
          <span>{t('Baskets · fresh products · handwritten QR cards · delivery across Jordan')}</span>
        </div>
      </aside>

      <main className="auth-main" id="main">
        <div className="auth-top">
          <Link to="/" className="muted">
            <i className="bi bi-arrow-left"></i> {t('Back to shop')}
          </Link>
          <a
            className="lang-switch"
            href={'/language/' + (isArabic ? 'en' : 'ar')}
            aria-label={isArabic ? 'English' : 'العربية'}
            lang={isArabic ? 'en' : 'ar'}
          >
            {isArabic ? 'EN' : 'ع'}
          </a>
        </div>
        <div className="auth-box">
          {/* the grey block is as tall as the form that replaces it (sign-up is longer), so nothing jumps (QA: layout shift) */}
          {info ? (
            <Outlet context={info} />
          ) : (
            <Skeleton height={pathname === '/register' ? (isArabic ? 711 : 704) : 360} />
          )}
        </div>
      </main>
    </div>
  );
}
