import { useEffect, useRef, useState } from 'react';
import { Link } from 'react-router';
import BasketStage from './BasketStage.jsx';
import Money from './Money.jsx';
import { t, tc } from '../lib/api.js';
import { useCart } from '../context/CartContext.jsx';
import { useToast } from '../context/ToastContext.jsx';

/**
 * "Your gift": the basket, the pieces inside it, the card and the total (the same box on every builder page).
 * next / nextLabel: the button to the next step. requireValid: that button waits until the gift has no problems.
 * children: what a page adds under it (the card step: "Skip the card"; checkout: "Place order").
 */
export default function GiftSummary({ next, nextLabel, showErrors = true, requireValid = false, style, children }) {
  const { cart, change } = useCart();
  const toast = useToast();
  const [asking, setAsking] = useState(false); // "Remove the basket?" asked in place
  const keepRef = useRef(null);
  const totalRef = useRef(null);

  useEffect(() => {
    if (asking) keepRef.current?.focus();
  }, [asking]);

  // the total gives a small bump every time it changes
  useEffect(() => {
    const el = totalRef.current;
    if (!el) return;
    el.classList.remove('bump');
    void el.offsetWidth;
    el.classList.add('bump');
  }, [cart?.total]);

  async function run(method, url, body, message) {
    try {
      await change(method, url, body);
      if (message) toast(message);
    } catch (err) {
      toast.error(err);
    }
  }

  if (!cart) return <div className="summary" style={style}></div>;

  if (cart.ready_made && !cart.basket)
    return <PackageSummary {...{ cart, next, nextLabel, showErrors, requireValid, style, children, run, totalRef }} />;

  if (!cart.basket) {
    return (
      <div className="summary" style={style}>
        <h2>{t('Your gift')}</h2>
        <div className="summary-empty">
          <svg viewBox="0 0 40 40" fill="none">
            <path d="M11 17c0-7 18-7 18 0" stroke="#8a7b70" strokeWidth="1.6" />
            <path
              d="M6 17h28l-3.2 14.2A3 3 0 0 1 27.9 34H12.1a3 3 0 0 1-2.9-2.8L6 17Z"
              stroke="#8a7b70"
              strokeWidth="1.6"
            />
          </svg>
          {t('Choose a basket to start your gift.')}
        </div>
      </div>
    );
  }

  const b = cart.basket;
  const percent = Math.min(100, Math.round((cart.count / b.max_items) * 100));
  const over = cart.count > b.max_items;
  const blocked = requireValid && cart.errors.length > 0;

  function setQuantity(item, to) {
    if (to > 0) run('PUT', '/api/cart/items/' + item.id, { quantity: to });
    else run('DELETE', '/api/cart/items/' + item.id);
  }

  return (
    <div className="summary" style={style}>
      <h2>
        {t('Your gift')} <small>{tc(':count piece|:count pieces', cart.count)}</small>
      </h2>

      <div className={'s-basket' + (asking ? ' asking' : '')}>
        <img src={b.image} alt="" />
        <div>
          <b>{b.name}</b>
          <span>
            {b.type} · <Money value={b.price} />
          </span>
        </div>
        <button
          type="button"
          className="x s-basket-x"
          onClick={() => setAsking(true)}
          aria-label={t('Remove the basket')}
        >
          <i className="bi bi-x"></i>
        </button>
        {/* removing the basket empties the whole gift, so it asks once, in place */}
        {asking && (
          <div className="s-confirm" role="alert">
            <span>{t('Remove the basket? Your gift will be emptied.')}</span>
            <button type="button" ref={keepRef} onClick={() => setAsking(false)}>
              {t('Keep it')}
            </button>
            <button
              type="button"
              className="danger"
              onClick={() => {
                setAsking(false);
                run('DELETE', '/api/cart', undefined, t('Your gift was emptied.'));
              }}
            >
              {t('Remove')}
            </button>
          </div>
        )}
      </div>

      <BasketStage summary={cart} />

      <div className={'meter' + (over ? ' over' : '')}>
        <div className="meter-bar">
          <i style={{ width: percent + '%' }}></i>
        </div>
        <div className="meter-text">
          <span>{t('Basket space')}</span>
          <span>
            {cart.count} / {b.max_items}
          </span>
        </div>
      </div>

      {cart.items.length > 0 && (
        <ul className="s-lines">
          {cart.items.map((item) => (
            <li key={item.id}>
              <div>
                {item.name}
                <span className="s-qty">
                  <button
                    type="button"
                    onClick={() => setQuantity(item, item.quantity - 1)}
                    aria-label={t('Less') + ' — ' + item.name}
                  >
                    <i className="bi bi-dash"></i>
                  </button>
                  <output>{item.quantity}</output>
                  <button
                    type="button"
                    onClick={() => setQuantity(item, item.quantity + 1)}
                    aria-label={t('More') + ' — ' + item.name}
                  >
                    <i className="bi bi-plus"></i>
                  </button>
                </span>
              </div>
              <div>
                <Money value={item.line_total} />
                <button
                  type="button"
                  className="x"
                  onClick={() => run('DELETE', '/api/cart/items/' + item.id)}
                  aria-label={t('Remove') + ' — ' + item.name}
                >
                  <i className="bi bi-x"></i>
                </button>
              </div>
            </li>
          ))}
        </ul>
      )}

      {cart.card && (
        <ul className="s-lines">
          <li>
            <div>
              <i className="bi bi-envelope-heart"></i> {cart.card.name} <span>{t('QR card')}</span>
              {cart.card.voice && (
                <>
                  {' '}
                  <span className="s-voice">
                    <i className="bi bi-mic-fill"></i> {t('with your voice')}
                  </span>
                </>
              )}
            </div>
            <div>
              <Money value={cart.card.price} />
              <button
                type="button"
                className="x"
                onClick={() => run('DELETE', '/api/cart/card')}
                aria-label={t('Remove') + ' — ' + cart.card.name}
              >
                <i className="bi bi-x"></i>
              </button>
            </div>
          </li>
        </ul>
      )}

      <div className="s-total">
        <div>
          <span>{t('Basket')}</span>
          <span>
            <Money value={cart.basket_price} />
          </span>
        </div>
        <div>
          <span>{t('Products')}</span>
          <span>
            <Money value={cart.products_total} />
          </span>
        </div>
        {cart.card && (
          <div>
            <span>{t('Greeting card')}</span>
            <span>
              <Money value={cart.card_price} />
            </span>
          </div>
        )}
        <div>
          <span>{t('Delivery')}</span>
          <span>
            <Money value={cart.delivery_fee} />
          </span>
        </div>
        <div className="grand">
          <span>{t('Total')}</span>
          <span ref={totalRef}>
            <Money value={cart.total} />
          </span>
        </div>
      </div>

      {showErrors && cart.errors.length > 0 && (
        <div className="s-alert">
          <i className="bi bi-info-circle"></i> {cart.errors[0]}
        </div>
      )}

      {next && (
        <Link
          to={next}
          className="btn btn-accent btn-block"
          aria-disabled={blocked || undefined}
          onClick={(e) => {
            if (!blocked) return;
            e.preventDefault();
            toast(cart.errors[0], 'error');
          }}
        >
          {nextLabel} <i className="bi bi-arrow-right"></i>
        </Link>
      )}
      {children}
    </div>
  );
}

/**
 * "Your gift" when it is a ready-made package: the package itself (its photo, name, what is inside), the card and the total.
 * Nothing to build here: removing the package empties the gift.
 */
function PackageSummary({ cart, next, nextLabel, showErrors, requireValid, style, children, run, totalRef }) {
  const toast = useToast();
  const p = cart.ready_made;
  const blocked = requireValid && cart.errors.length > 0;

  return (
    <div className="summary" style={style}>
      <h2>
        {t('Your gift')} <small>{t('Ready-made')}</small>
      </h2>

      <div className="s-basket s-package">
        <img src={p.image} alt="" />
        <div>
          <Link to={'/ready-made/' + p.slug}>
            <b>{p.name}</b>
          </Link>
          <span>
            <Money value={p.price} />
          </span>
        </div>
        <button
          type="button"
          className="x s-basket-x"
          onClick={() => run('DELETE', '/api/cart', undefined, t('Your gift was emptied.'))}
          aria-label={t('Remove') + ' — ' + p.name}
        >
          <i className="bi bi-x"></i>
        </button>
      </div>

      {p.contents.length > 0 && (
        <ul className="s-contents" aria-label={t("What's inside")}>
          {p.contents.map((c, i) => (
            <li key={i}>
              <span>{c.name}</span>
              {c.quantity > 1 && <b>× {c.quantity}</b>}
            </li>
          ))}
        </ul>
      )}

      {cart.card && (
        <ul className="s-lines">
          <li>
            <div>
              <i className="bi bi-envelope-heart"></i> {cart.card.name} <span>{t('QR card')}</span>
              {cart.card.voice && (
                <>
                  {' '}
                  <span className="s-voice">
                    <i className="bi bi-mic-fill"></i> {t('with your voice')}
                  </span>
                </>
              )}
            </div>
            <div>
              <Money value={cart.card.price} />
              <button
                type="button"
                className="x"
                onClick={() => run('DELETE', '/api/cart/card')}
                aria-label={t('Remove') + ' — ' + cart.card.name}
              >
                <i className="bi bi-x"></i>
              </button>
            </div>
          </li>
        </ul>
      )}

      <div className="s-total">
        <div>
          <span>{t('Ready-made basket')}</span>
          <span>
            <Money value={cart.gift_price} />
          </span>
        </div>
        {cart.card && (
          <div>
            <span>{t('Greeting card')}</span>
            <span>
              <Money value={cart.card_price} />
            </span>
          </div>
        )}
        <div>
          <span>{t('Delivery')}</span>
          <span>
            <Money value={cart.delivery_fee} />
          </span>
        </div>
        <div className="grand">
          <span>{t('Total')}</span>
          <span ref={totalRef}>
            <Money value={cart.total} />
          </span>
        </div>
      </div>

      {showErrors && cart.errors.length > 0 && (
        <div className="s-alert">
          <i className="bi bi-info-circle"></i> {cart.errors[0]}
        </div>
      )}

      {next && (
        <Link
          to={next}
          className="btn btn-accent btn-block"
          aria-disabled={blocked || undefined}
          onClick={(e) => {
            if (!blocked) return;
            e.preventDefault();
            toast(cart.errors[0], 'error');
          }}
        >
          {nextLabel} <i className="bi bi-arrow-right"></i>
        </Link>
      )}
      {children}
    </div>
  );
}
