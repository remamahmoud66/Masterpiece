import { Suspense, useEffect, useRef } from 'react';
import { Outlet, useLocation } from 'react-router';
import Navbar from './Navbar.jsx';
import Footer from './Footer.jsx';
import GiftPill from './GiftPill.jsx';
import Assistant from './Assistant.jsx';
import { t } from '../lib/api.js';
import { wrongShell } from '../lib/shell.js';
import { useToast } from '../context/ToastContext.jsx';

// Moving to another page: the translucent house veil passes over it with the small bow (maison.css "veil-pass"),
// so moving between pages feels calm, like turning a page.
export function passVeil() {
  if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  const bow = document.querySelector('#maison-veil .veil-bow');
  const veil = document.createElement('div');
  veil.className = 'maison-veil veil-pass';
  veil.setAttribute('aria-hidden', 'true');
  veil.innerHTML = '<div class="mark">' + (bow ? bow.outerHTML : '') + '</div>';
  document.body.appendChild(veil);
  setTimeout(() => veil.remove(), 900);
}

// Everything around the page: the nav, the footer, the "Your gift" pill and the assistant.
export default function Layout() {
  const { pathname, hash } = useLocation();
  const toast = useToast();
  const first = useRef(true);

  // a message from a redirect on the server ("Welcome back"), once
  useEffect(() => {
    if (window.SALLA.flash) toast(window.SALLA.flash.message, window.SALLA.flash.type);
  }, []);

  useEffect(() => {
    if (!first.current) {
      passVeil();
      // the server's title, description, addresses and structured data were for the first page only
      document.querySelectorAll('[data-seo]').forEach((tag) => tag.remove());
    }
    first.current = false;
    // a link with #part scrolls to it once the page has drawn it; any other new page starts at the top
    if (!hash) window.scrollTo(0, 0);
  }, [pathname]);

  useEffect(() => {
    if (!hash) return;
    const timer = setTimeout(() => document.getElementById(hash.slice(1))?.scrollIntoView({ behavior: 'smooth' }), 300);
    return () => clearTimeout(timer);
  }, [hash, pathname]);

  // came here from the admin dashboard inside the app: load the shop's own page (its styles)
  const reload = wrongShell('shop');
  useEffect(() => { if (reload) window.location.reload(); }, [reload, pathname]);
  if (reload) return null;

  return (
    <>
      <a className="skip-link" href="#main">{t('Skip to content')}</a>
      <Navbar />
      <main id="main">
        {/* a page opened for the first time arrives as its own small file: until then its place is kept,
            so the footer does not jump up and back down */}
        <Suspense fallback={<div className="page-wait" style={{ minHeight: '100vh' }}></div>}>
          <Outlet />
        </Suspense>
      </main>
      <Footer />
      <GiftPill />
      <Assistant />
    </>
  );
}
