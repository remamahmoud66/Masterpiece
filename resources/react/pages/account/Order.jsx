import { useEffect, useRef, useState } from 'react';
import { Link, useParams } from 'react-router';
import NotFound from '../NotFound.jsx';
import Money from '../../components/Money.jsx';
import CardArt from '../../cards/CardArt.jsx';
import Qr from '../../cards/Qr.jsx';
import { api, t, tc } from '../../lib/api.js';
import { dateLocale } from '../../lib/format.js';
import loadScript from '../../lib/loadScript.js';
import usePageStyle from '../../lib/usePageStyle.js';
import useReorder from '../../lib/useReorder.js';
import { useToast } from '../../context/ToastContext.jsx';

const PAYMENT = { unpaid: 'Unpaid', pending: 'Pending', paid: 'Paid', failed: 'Payment failed' };
// "2026-12-04" → "Friday 4 December 2026" (or in Arabic)
const dayFormat = new Intl.DateTimeFormat(dateLocale, {
  weekday: 'long',
  day: 'numeric',
  month: 'long',
  year: 'numeric',
});
const longDay = (date) => (date ? dayFormat.format(new Date(date + 'T00:00:00')) : '');

// A small map that only shows where the gift goes (it cannot be moved). Leaflet works on the page, so it lives in a ref.
function PlaceMap({ lat, lng }) {
  usePageStyle('/vendor/leaflet/leaflet.min.css');
  const boxRef = useRef(null);

  useEffect(() => {
    let map = null;
    let cancelled = false;
    loadScript('/vendor/leaflet/leaflet.min.js').then(() => {
      if (cancelled) return;
      const L = window.L;
      map = L.map(boxRef.current, { zoomControl: false, dragging: false, scrollWheelZoom: false }).setView(
        [lat, lng],
        15,
      );
      L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap' }).addTo(
        map,
      );
      L.circleMarker([lat, lng], { radius: 9, color: '#9b4433', fillOpacity: 0.9 }).addTo(map);
    });
    return () => {
      cancelled = true;
      map?.remove();
    };
  }, [lat, lng]);

  return <div id="order-map" ref={boxRef}></div>;
}

// The gift's journey: five calm stages; the photo of the wrapped gift appears at its own stage.
function Journey({ order }) {
  const to = order.delivery.recipient_name || '';
  // where the gift is now (0..4); "wrapped" is reached once the studio photo exists
  const reached = { pending: 0, confirmed: 0, preparing: 1, out_for_delivery: 3, delivered: 4 }[order.status] || 0;
  const now = order.status === 'preparing' && order.packed_photo ? 2 : reached;

  const stages = [
    {
      title: t('We have your order'),
      note:
        order.status === 'confirmed' ? t('Confirmed — the studio has it on its list.') : t('It is in our hands now.'),
      when: order.placed_at,
    },
    { title: t('Being prepared'), note: t('Fresh pieces chosen and placed in the basket by hand.') },
    {
      title: t('Wrapped'),
      note: t('Closed with our ribbon, the card tied on.'),
      when: order.packed_at,
      photo: order.packed_photo,
    },
    { title: t('On its way'), note: t('With our driver, heading to :name.', { name: to }) },
    { title: t('Delivered'), note: t("In :name's hands.", { name: to }), when: order.delivered_at },
  ];
  const headline = [
    t('Your gift is in our hands'),
    t('Your gift is being prepared'),
    t('Your gift is wrapped'),
    t('Your gift is on its way to :name', { name: to }),
    t('Your gift has arrived'),
  ][now];
  const STATE_WORD = { done: t('done'), now: t('now'), next: t('next') };

  return (
    <div className="journey">
      <span className="eyebrow">{t("Your gift's journey")}</span>
      <h2 className="journey-title">{headline}</h2>
      <ol className="journey-steps">
        {stages.map((stage, i) => {
          const state = i < now ? 'done' : i === now ? 'now' : 'next';
          const reachedIt = i <= now;
          return (
            <li className={state} key={stage.title}>
              <span className="journey-dot" aria-hidden="true"></span>
              <div>
                <b>{stage.title}</b>
                {stage.when && reachedIt && <time>{stage.when}</time>}
                {reachedIt && <p>{stage.note}</p>}
                {stage.photo && reachedIt && (
                  <figure className="journey-photo">
                    <img src={stage.photo} alt={t('Your wrapped gift')} loading="lazy" />
                    <figcaption>
                      {t('Taken in our studio on :date, just before it left.', { date: order.packed_at })}
                    </figcaption>
                  </figure>
                )}
              </div>
              <span className="sr-only">{STATE_WORD[state]}</span>
            </li>
          );
        })}
      </ol>
    </div>
  );
}

// The greeting card as it was printed: an animated design, or a photo card with the message under it
function CardPreview({ card }) {
  const drawing = card.drawing && <img className="draw" src={card.drawing} alt="" />;
  if (card.design)
    return (
      <>
        <CardArt design={card.design} message={card.message} sender={card.sender_name} />
        {drawing}
      </>
    );
  return (
    <>
      <img src={card.image} alt="" />
      {drawing}
      <div className="message">
        <bdi>{card.message}</bdi>
        {card.sender_name && (
          <>
            <br />
            <small>— {card.sender_name}</small>
          </>
        )}
      </div>
    </>
  );
}

function CardSection({ card }) {
  return (
    <section className="panel panel-gap">
      <h3 className="card-heading">{t('Greeting card')}</h3>
      <div className="card-box">
        <div className="card-preview">
          <CardPreview card={card} />
        </div>
        <div className="qr-box">
          <Qr text={card.qr_url} />
          <small>{t('Printed on the wrap')}</small>
          <a className="link open-card-link" target="_blank" rel="noopener" href={card.qr_url}>
            {t('Open card')}
          </a>
          {card.views > 0 && <small>{tc('Opened :count time|Opened :count times', card.views)}</small>}
        </div>
      </div>

      {card.voice && (
        <div className="o-voice">
          <i className="bi bi-mic-fill"></i>
          <span>{t('Your voice message')}</span>
          <audio controls preload="none" src={card.voice}></audio>
        </div>
      )}

      {/* their thank-you, or at least the moment they opened it */}
      {card.reply ? (
        <div className="o-reply">
          <i className="bi bi-heart-fill"></i>
          <div>
            <b>{t(':name replied', { name: card.reply.name })}</b> <span className="muted">· {card.reply.at}</span>
            <p>
              <bdi>“{card.reply.message}”</bdi>
            </p>
          </div>
        </div>
      ) : (
        card.opened_at && (
          <p className="o-opened">
            <i className="bi bi-envelope-open-heart"></i>{' '}
            {t('They opened your card on :date', { date: card.opened_at })}
          </p>
        )
      )}
    </section>
  );
}

/** One order: its journey, what is inside, the card and its QR, delivery, totals, and cancel / pay. GET /api/orders/{ref} */
export default function Order() {
  usePageStyle('account');
  const { reference } = useParams();
  const toast = useToast();
  const [order, setOrder] = useState(null);
  const [missing, setMissing] = useState(false);
  const [busy, setBusy] = useState(false);
  const { reorder, busy: reordering } = useReorder();
  const url = '/api/orders/' + encodeURIComponent(reference);

  function load() {
    api('GET', url)
      .then((res) => setOrder(res.data))
      .catch(() => setMissing(true));
  }
  useEffect(load, [reference]);

  // cancel, or switch a card order to cash: ask the server, then read the order again
  async function change(path, message, question) {
    if (question && !confirm(question)) return;
    setBusy(true);
    try {
      await api('PATCH', url + path);
      toast(message);
      load();
    } catch (err) {
      toast.error(err);
    } finally {
      setBusy(false);
    }
  }

  async function copyLink() {
    await navigator.clipboard?.writeText(order.delivery.recipient_url);
    toast(t('Link copied'));
  }

  if (missing) return <NotFound />;

  const d = order?.delivery;
  const theyChoose = <span className="muted">{t('They will choose')}</span>;

  return (
    <div className="container">
      <title>{t('Order :ref', { ref: reference }) + ' · ' + t('Salla')}</title>
      <div className="account-head">
        <div>
          <Link to="/my-basket" className="muted back-link">
            <i className="bi bi-arrow-left"></i> {t('My Basket')}
          </Link>
          <h1 className="title order-title">
            {t('Order')} <span className="it">{reference}</span>
          </h1>
        </div>
        {order && (
          <div className="button-row">
            {order.pay_url && (
              <>
                <a className="btn btn-accent" href={order.pay_url}>
                  <i className="bi bi-credit-card"></i> {t('Pay now')}
                </a>
                <button
                  type="button"
                  className="btn btn-ghost"
                  disabled={busy}
                  onClick={() => change('/payment-method', t('Switched to cash on delivery.'))}
                >
                  {t('Pay cash instead')}
                </button>
              </>
            )}
            {order.can_reorder && (
              <button
                type="button"
                className="btn btn-accent"
                disabled={!!reordering}
                onClick={() => reorder(order.reference)}
              >
                <i className={'bi ' + (reordering ? 'bi-hourglass-split' : 'bi-arrow-repeat')}></i>{' '}
                {t('Order it again')}
              </button>
            )}
            {order.can_cancel && (
              <button
                type="button"
                className="btn btn-ghost"
                disabled={busy}
                onClick={() => change('/cancel', t('Order cancelled.'), t('Cancel this order? This cannot be undone.'))}
              >
                {t('Cancel order')}
              </button>
            )}
          </div>
        )}
      </div>

      {!order ? (
        <div className="skeleton"></div>
      ) : (
        <div className="order-page">
          <div>
            {d.awaiting_recipient && (
              <section className="panel o-waiting panel-before">
                <div className="o-waiting-head">
                  <i className="bi bi-phone"></i>
                  <div>
                    <h3>{t('Waiting for :name to choose', { name: d.recipient_name })}</h3>
                    <p className="muted">
                      {t(
                        'Send them this private link. They pick the address and the day; you get an email when they do.',
                      )}
                    </p>
                  </div>
                </div>
                <div className="o-share">
                  <input
                    className="input"
                    readOnly
                    value={d.recipient_url}
                    dir="ltr"
                    aria-label={t('Link')}
                    onFocus={(e) => e.target.select()}
                  />
                  <button type="button" className="btn btn-ghost" onClick={copyLink}>
                    <i className="bi bi-copy"></i> {t('Copy')}
                  </button>
                  <a className="btn btn-accent" target="_blank" rel="noopener" href={d.whatsapp_url}>
                    <i className="bi bi-whatsapp"></i> {t('Send on WhatsApp')}
                  </a>
                </div>
              </section>
            )}

            <section className="panel">
              {order.status === 'cancelled' ? (
                <div className="s-alert flush">
                  <i className="bi bi-x-circle"></i> {t('This order was cancelled.')}
                </div>
              ) : (
                <Journey order={order} />
              )}
            </section>

            <section className="panel panel-gap">
              {order.is_package ? (
                <>
                  {/* a ready-made package: its photo, name and price, then what was inside when it was ordered */}
                  <div className="package-head">
                    {order.basket_image && <img src={order.basket_image} alt="" />}
                    <div>
                      <span className="muted">{t('Ready-made basket')}</span>
                      <h3>{order.basket}</h3>
                    </div>
                    <div className="end price">
                      <Money value={order.basket_price} />
                    </div>
                  </div>
                  {order.contents.length > 0 && (
                    <ul className="package-contents">
                      {order.contents.map((c, i) => (
                        <li key={i}>
                          <span>{c.name}</span>
                          <b>× {c.quantity}</b>
                        </li>
                      ))}
                    </ul>
                  )}
                </>
              ) : (
                <>
                  <h3 className="basket-name">{order.basket}</h3>
                  <ul className="line-items">
                    {order.items.map((item, i) => (
                      <li key={i}>
                        <img src={item.image || '/images/placeholder.svg'} alt="" />
                        <div>
                          <b>{item.name}</b>
                          <div className="muted small-note">
                            <Money value={item.unit_price} /> × {item.quantity}
                          </div>
                        </div>
                        <div className="end price">
                          <Money value={item.line_total} />
                        </div>
                      </li>
                    ))}
                  </ul>
                </>
              )}
            </section>

            {order.card && <CardSection card={order.card} />}
          </div>

          <aside>
            <section className="panel">
              <h3 className="delivery-heading">{t('Delivery')}</h3>
              <dl className="kv">
                <dt>{t('Date')}</dt>
                <dd>{d.awaiting_recipient ? theyChoose : longDay(order.delivery_date)}</dd>
                <dt>{t('To')}</dt>
                <dd>
                  {d.recipient_name}
                  <br />
                  <span dir="ltr">{d.recipient_phone}</span>
                </dd>
                <dt>{t('Address')}</dt>
                <dd>
                  {d.awaiting_recipient ? (
                    theyChoose
                  ) : (
                    <>
                      {d.address}
                      {d.mode === 'recipient' && (
                        <>
                          <br />
                          <span className="muted small-note">
                            <i className="bi bi-phone"></i> {t('Chosen by the recipient')}
                          </span>
                        </>
                      )}
                      {d.notes && (
                        <>
                          <br />
                          <span className="muted">{d.notes}</span>
                        </>
                      )}
                    </>
                  )}
                </dd>
              </dl>
              {d.latitude && <PlaceMap lat={+d.latitude} lng={+d.longitude} />}
            </section>

            <section className="panel panel-gap">
              <div className="s-total flush-total">
                {order.is_package ? (
                  <div>
                    <span>{t('Ready-made basket')}</span>
                    <span>
                      <Money value={order.basket_price} />
                    </span>
                  </div>
                ) : (
                  <>
                    <div>
                      <span>{t('Basket')}</span>
                      <span>
                        <Money value={order.basket_price} />
                      </span>
                    </div>
                    <div>
                      <span>{t('Products')}</span>
                      <span>
                        <Money value={order.products_total} />
                      </span>
                    </div>
                  </>
                )}
                {order.card_price > 0 && (
                  <div>
                    <span>{t('Greeting card')}</span>
                    <span>
                      <Money value={order.card_price} />
                    </span>
                  </div>
                )}
                <div>
                  <span>{t('Delivery')}</span>
                  <span>
                    <Money value={order.delivery_fee} />
                  </span>
                </div>
                <div className="grand">
                  <span>{t('Total')}</span>
                  <span>
                    <Money value={order.total} />
                  </span>
                </div>
                <div>
                  <span>{t('Payment')}</span>
                  <span>
                    {order.payment_method === 'card' ? t('Card') : t('Cash on delivery')} ·{' '}
                    {t(PAYMENT[order.payment_status])}
                  </span>
                </div>
              </div>
            </section>
          </aside>
        </div>
      )}
    </div>
  );
}
