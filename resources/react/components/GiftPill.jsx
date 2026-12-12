import { useEffect, useRef, useState } from 'react';
import { useLocation } from 'react-router';
import GiftSummary from './GiftSummary.jsx';
import Money from './Money.jsx';
import { t } from '../lib/api.js';
import { useCart } from '../context/CartContext.jsx';

// The steps that show the gift in their own summary box: there the button only shows while that box is off screen.
const HAS_SUMMARY = ['/baskets', '/products', '/cards', '/checkout'];

// The right next step for the gift as it is now.
function nextStep(cart) {
  if (cart.basket && cart.count < cart.basket.min_items) return ['/products', t('Continue: add products')];
  if (!cart.card) return ['/cards', t('Next: the card')];
  return ['/checkout', t('Next: delivery')];
}

/**
 * The floating "Your gift" button, on pages that have no summary box of their own (home, a product, favorites).
 * It shows the pieces and the total; a click opens the gift in a side drawer.
 */
export default function GiftPill() {
  const { cart } = useCart();
  const { pathname } = useLocation();
  const [open, setOpen] = useState(false);
  const pillRef = useRef(null);

  useEffect(() => setOpen(false), [pathname]);

  // Escape closes the drawer; the page behind does not scroll while it is open
  useEffect(() => {
    if (!open) return;
    const onKey = (e) => e.key === 'Escape' && setOpen(false);
    document.addEventListener('keydown', onKey);
    document.body.style.overflow = 'hidden';
    return () => {
      document.removeEventListener('keydown', onKey);
      document.body.style.overflow = '';
    };
  }, [open]);

  // a small bump when the gift changes
  useEffect(() => {
    const el = pillRef.current;
    if (!el) return;
    el.classList.remove('bump');
    void el.offsetWidth;
    el.classList.add('bump');
  }, [cart?.count, cart?.total]);

  // On a step page the summary sits under the list on tablets and phones: while it is off screen the button
  // becomes a shortcut down to it (on wide screens the summary stays beside the list, so it never shows).
  const [summaryShown, setSummaryShown] = useState(true);
  useEffect(() => {
    setSummaryShown(true);
    if (!HAS_SUMMARY.includes(pathname)) return;
    // looked up again each time: the page redraws its summary once its data arrives
    function check() {
      const box = document.querySelector('.summary-col');
      if (!box) return setSummaryShown(true);
      const r = box.getBoundingClientRect();
      setSummaryShown(r.top < window.innerHeight && r.bottom > 0);
    }
    const late = setTimeout(check, 1200); // once the products and the summary are drawn
    window.addEventListener('scroll', check, { passive: true });
    window.addEventListener('resize', check);
    return () => {
      clearTimeout(late);
      window.removeEventListener('scroll', check);
      window.removeEventListener('resize', check);
    };
  }, [pathname]);

  if (!cart || (!cart.basket && !cart.ready_made)) return null;
  const pieces = cart.ready_made ? 1 : cart.count; // a ready-made package is one piece
  if (HAS_SUMMARY.includes(pathname)) {
    if (summaryShown) return null;
    return (
      <button
        type="button"
        className="gift-pill"
        onClick={() => document.querySelector('.summary-col')?.scrollIntoView({ behavior: 'smooth', block: 'start' })}
      >
        <i className="bi bi-basket2"></i>
        <span>{t('Your gift')}</span>
        <b>{pieces}</b>
        <em>
          <Money value={cart.total} />
        </em>
      </button>
    );
  }
  const [next, nextLabel] = nextStep(cart);

  return (
    <>
      <button type="button" className="gift-pill" ref={pillRef} onClick={() => setOpen(true)} aria-haspopup="dialog">
        <i className="bi bi-basket2"></i>
        <span>{t('Your gift')}</span>
        <b>{pieces}</b>
        <em>
          <Money value={cart.total} />
        </em>
      </button>
      {open && (
        <div className="side-drawer" role="dialog" aria-label={t('Your gift')}>
          <div className="modal-backdrop" onClick={() => setOpen(false)}></div>
          <aside className="side-drawer-box">
            <button
              type="button"
              className="icon-btn modal-close"
              onClick={() => setOpen(false)}
              aria-label={t('Close')}
            >
              <i className="bi bi-x-lg"></i>
            </button>
            <GiftSummary
              next={next}
              nextLabel={nextLabel}
              showErrors={false}
              style={{ position: 'static', border: 0, padding: 0 }}
            />
          </aside>
        </div>
      )}
    </>
  );
}
