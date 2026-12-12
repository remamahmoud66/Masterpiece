import { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router';
import NotFound from './NotFound.jsx';
import Qr from '../cards/Qr.jsx';
import { api, jod, t } from '../lib/api.js';
import usePageStyle from '../lib/usePageStyle.js';
import { useToast } from '../context/ToastContext.jsx';
import Skeleton from '../components/Skeleton.jsx';

const COLORS = ['#9b4433', '#1c1b1a', '#e7c79a', '#edece9'];
const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;

// 70 pieces of confetti, each with its own place, speed and delay (made once, when the page opens)
const PIECES = Array.from({ length: 70 }, (_, i) => ({
  left: Math.random() * 100 + 'vw',
  background: COLORS[i % COLORS.length],
  animationDuration: 2.5 + Math.random() * 2 + 's',
  animationDelay: Math.random() * 0.8 + 's',
}));

/**
 * After the order: a drawn tick, the receipt, and a collage of the real photos of what was ordered
 * (the basket, each product dropping in, then the QR tag swinging on its string). Confetti once it has all landed.
 */
export default function ThankYou() {
  usePageStyle('success');
  const { reference } = useParams();
  const toast = useToast();
  const [order, setOrder] = useState(null);
  const [missing, setMissing] = useState(false);
  const [confetti, setConfetti] = useState(false);

  useEffect(() => {
    api('GET', '/api/pages/orders/' + encodeURIComponent(reference) + '/thank-you')
      .then(setOrder)
      .catch(() => setMissing(true));
  }, [reference]);

  // the confetti falls after the collage has landed, then goes away
  useEffect(() => {
    if (!order || reduceMotion) return;
    const show = setTimeout(() => setConfetti(true), 3800);
    const hide = setTimeout(() => setConfetti(false), 9800);
    return () => {
      clearTimeout(show);
      clearTimeout(hide);
    };
  }, [order]);

  if (missing) return <NotFound />;
  if (!order)
    return (
      <div className="container">
        <div className="success">
          <Skeleton height={320} />
        </div>
      </div>
    );

  async function copy() {
    await navigator.clipboard?.writeText(order.recipient_link);
    toast(t('Link copied'));
  }

  return (
    <>
      <div className="container">
        <title>{t('Order placed') + ' · ' + t('Salla')}</title>
        <div className="success">
          <div>
            <svg className="check" viewBox="0 0 80 80">
              <circle cx="40" cy="40" r="36" />
              <path d="M24 41 L36 53 L57 29" />
            </svg>
            <span className="eyebrow">{t('Order :ref', { ref: order.reference })}</span>
            <h1 className="title thanks-title">
              {t('Thank you!')} <span className="it">{t('Your gift is on its way to being made.')}</span>
            </h1>
            <p className="muted thanks-lead">
              {order.paid_online
                ? t('Payment received. We will confirm and start preparing it.')
                : t('We will confirm your order shortly. You pay cash when it arrives.')}
            </p>

            {/* "Let them choose": the next step is sending them the private link */}
            {order.recipient_link && (
              <div className="share-box">
                <b>
                  <i className="bi bi-phone"></i>{' '}
                  {t('One last step: send :name the link', { name: order.recipient_name })}
                </b>
                <p>{t('They pick the address and the day. You get an email when they do.')}</p>
                <div className="share-row">
                  <input
                    className="input"
                    readOnly
                    dir="ltr"
                    value={order.recipient_link}
                    onFocus={(e) => e.target.select()}
                    aria-label={t('Link')}
                  />
                  <button type="button" className="btn btn-ghost" onClick={copy}>
                    <i className="bi bi-copy"></i> {t('Copy')}
                  </button>
                  <a className="btn btn-accent" target="_blank" rel="noopener" href={order.whatsapp}>
                    <i className="bi bi-whatsapp"></i> {t('Send on WhatsApp')}
                  </a>
                </div>
              </div>
            )}

            <div className="receipt">
              <div>
                <span>{t('Delivery date')}</span>
                <b>{order.delivery_date || t('They will choose')}</b>
              </div>
              <div>
                <span>{t('To')}</span>
                <b>{order.recipient_name}</b>
              </div>
              <div>
                <span>{t('Total')}</span>
                <b>
                  {jod(order.total)} {t('JOD')}
                </b>
              </div>
            </div>

            <div className="thanks-actions">
              <Link to={'/my-basket/' + order.reference} className="btn btn-accent">
                {t('Track my order')} <i className="bi bi-arrow-right"></i>
              </Link>
              <Link to="/" className="btn btn-ghost">
                {t('Back to home')}
              </Link>
            </div>
          </div>

          <div className="collage">
            <figure className="c-basket">
              <img src={order.basket.image} alt={order.basket.name} />
            </figure>
            {order.items.map((item, i) => (
              <figure key={i} className={'c-item c-item-' + (i + 1)}>
                <img src={item.image} alt={item.name} />
              </figure>
            ))}
            {order.card_url && (
              <div className="c-tag">
                <Qr text={order.card_url} className="s-qr" />
                <small>{t('scan me')}</small>
              </div>
            )}
          </div>
        </div>
      </div>
      {confetti && (
        <div className="confetti" aria-hidden="true">
          {PIECES.map((style, i) => (
            <i key={i} style={style}></i>
          ))}
        </div>
      )}
    </>
  );
}
