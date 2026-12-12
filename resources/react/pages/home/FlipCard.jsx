import { useState } from 'react';
import { Link, useNavigate } from 'react-router';
import Money from '../../components/Money.jsx';
import { api, t } from '../../lib/api.js';
import { useCart } from '../../context/CartContext.jsx';
import { useToast } from '../../context/ToastContext.jsx';

/**
 * One ready-made gift on the shelf. The front: photo, occasion, name, price.
 * It turns over (hover on a mouse, Enter or Space on a keyboard, a tap on a phone) to show what is inside,
 * with "Order as is" on its back. copy = a second copy for the endless loop: for the eye only.
 */
export default function FlipCard({ set, flipped, onFlip, onClick, copy = false }) {
  const navigate = useNavigate();
  const { setCart } = useCart();
  const toast = useToast();
  const [busy, setBusy] = useState(false);
  const skip = copy ? -1 : undefined; // the copy is hidden from screen readers and the Tab key

  // "Order as is": the ready-made basket is copied into the gift, then on to the card step
  async function order() {
    setBusy(true);
    try {
      setCart(await api('POST', '/api/cart/ready-made/' + set.id));
      navigate('/cards');
    } catch (err) {
      toast.error(err);
      setBusy(false);
    }
  }

  return (
    <article
      className={'flip' + (flipped ? ' flipped' : '')}
      onClick={onClick}
      tabIndex={copy ? undefined : 0}
      aria-hidden={copy || undefined}
      aria-label={copy ? undefined : set.name + ' — ' + t('turn over to see what is inside')}
      onKeyDown={(e) => {
        if (e.target === e.currentTarget && (e.key === 'Enter' || e.key === ' ')) {
          e.preventDefault();
          onFlip();
        }
      }}
    >
      <div className="flip-in">
        <div className="flip-face flip-front">
          <div className="flip-photo">
            <img src={set.images[0] ?? ''} alt={set.name} loading="lazy" decoding="async" draggable="false" />
          </div>
          <div className="flip-cap">
            <span className="flip-occ">{set.occasion_label}</span>
            <h3 className="flip-name">{set.name}</h3>
            <span className="flip-price">
              <Money value={set.price} />
            </span>
          </div>
          <span className="flip-hint" aria-hidden="true">
            {t("What's inside")} <i className="bi bi-arrow-repeat"></i>
          </span>
        </div>

        <div className="flip-face flip-back">
          <span className="flip-occ">{t('Inside the basket')}</span>
          <h3 className="flip-name">{set.name}</h3>
          <ul className="flip-list">
            {set.items.slice(0, 5).map((item, i) => (
              <li key={i}>
                <span>{item.name}</span>
                {item.quantity > 1 && <b>× {item.quantity}</b>}
              </li>
            ))}
            {set.items.length > 5 && <li className="more">{t('+ :n more', { n: set.items.length - 5 })}</li>}
          </ul>
          <div className="flip-sum">
            <span>
              <Money value={set.price} />
            </span>
          </div>
          <div className="flip-actions">
            {set.available ? (
              <button
                type="button"
                className="flip-order"
                onClick={order}
                disabled={busy}
                tabIndex={skip}
                aria-label={t('Order it') + ' — ' + set.name}
              >
                {t('Order it')}
              </button>
            ) : (
              <span className="badge">{t('Sold out')}</span>
            )}
            <Link
              className="flip-more"
              to={'/ready-made/' + set.slug}
              tabIndex={skip}
              aria-label={t('See the basket') + ' — ' + set.name}
            >
              {t('See the basket')}
            </Link>
          </div>
        </div>
      </div>
    </article>
  );
}
