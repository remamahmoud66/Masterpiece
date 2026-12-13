import { useState } from 'react';
import { Link, useNavigate } from 'react-router';
import Gallery from './Gallery.jsx';
import Heart from './Heart.jsx';
import Money from './Money.jsx';
import { api, t, tc } from '../lib/api.js';
import { useCart } from '../context/CartContext.jsx';
import { useToast } from '../context/ToastContext.jsx';

// "Order as is": the ready-made gift is copied into the customer's gift, then on to the card step.
// Shared by the card in the grid and the big button on the gift's own page.
export function useOrderAsIs() {
  const { setCart } = useCart();
  const toast = useToast();
  const navigate = useNavigate();
  const [busy, setBusy] = useState(false);

  async function order(set) {
    setBusy(true);
    try {
      setCart(await api('POST', '/api/cart/ready-made/' + set.id));
      navigate('/cards');
    } catch (err) {
      toast.error(err);
      setBusy(false);
    }
  }

  return { order, busy };
}

/** A ready-made package in a grid: photos, the occasion, what is inside, the price and "Order it". */
export default function ReadyMadeCard({ set, near = false, first = false }) {
  const { order, busy } = useOrderAsIs();
  const url = '/ready-made/' + set.slug;
  const names = set.items.map((i) => i.name);

  return (
    <article className={'item rm-card' + (near ? ' near' : '')} style={near ? { order: 2 } : undefined}>
      <Heart type="ready_made" id={set.id} name={set.name} />
      <Gallery images={set.images} alt={set.name} to={url} first={first}>
        <span className="rm-peek">
          {t("See what's inside")} <i className="bi bi-arrow-right"></i>
        </span>
      </Gallery>
      <div className="item-body">
        <span className="occasion">{set.occasion_label}</span>
        <Link to={url} className="rm-name">
          {set.name}
        </Link>
        <p className="contents">
          {tc(':count piece|:count pieces', set.pieces)} · {names.slice(0, 3).join(' · ')}
          {names.length > 3 ? ' …' : ''}
        </p>
        <div className="item-row">
          <span className="price">
            <Money value={set.price} />
          </span>
          {set.available ? (
            <button
              type="button"
              className="btn btn-sm"
              disabled={busy}
              onClick={() => order(set)}
              aria-label={t('Order it') + ' — ' + set.name}
            >
              {t('Order it')}
            </button>
          ) : (
            <span className="badge">{t('Sold out')}</span>
          )}
        </div>
      </div>
    </article>
  );
}
