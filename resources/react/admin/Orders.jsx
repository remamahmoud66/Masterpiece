import { useEffect, useState } from 'react';
import { useLocation, useOutletContext } from 'react-router';
import { AdminPage, EmptyRow, LoadingRow, StatusBadge, STATUS_LABELS, codeLabel, useDebounced } from './parts.jsx';
import Pager from '../components/Pager.jsx';
import Money from '../components/Money.jsx';
import { api, jod, t, tc } from '../lib/api.js';
import { dayText } from '../lib/format.js';
import { useToast } from '../context/ToastContext.jsx';
import Skeleton from '../components/Skeleton.jsx';

// the button for each next step of an order
const NEXT_LABEL = {
  confirmed: 'Confirm',
  preparing: 'Start preparing',
  out_for_delivery: 'Send out',
  delivered: 'Mark delivered',
  cancelled: 'Cancel order',
};

// The next step as a small button; cancelling as a quiet icon (less risk of a wrong click)
function NextButtons({ order, onMove }) {
  return order.next.map((status) =>
    status === 'cancelled' ? (
      <button
        key={status}
        type="button"
        className="icon-btn danger"
        title={t(NEXT_LABEL[status])}
        aria-label={t(NEXT_LABEL[status]) + ' — ' + order.reference}
        onClick={(e) => {
          e.stopPropagation();
          onMove(order.id, status);
        }}
      >
        <i className="bi bi-x-circle"></i>
      </button>
    ) : (
      <button
        key={status}
        type="button"
        className="btn btn-sm btn-accent"
        onClick={(e) => {
          e.stopPropagation();
          onMove(order.id, status);
        }}
        aria-label={t(NEXT_LABEL[status]) + ' — ' + order.reference}
      >
        {t(NEXT_LABEL[status])}
      </button>
    ),
  );
}

/** Everything about one order, sliding in from the side: the gift, the card, the photo, the delivery. */
function Drawer({ id, onClose, onMove, onChanged }) {
  const toast = useToast();
  const [o, setOrder] = useState(null);

  function load() {
    api('GET', '/api/admin/orders/' + id)
      .then((res) => setOrder(res.data))
      .catch((err) => {
        toast.error(err);
        onClose();
      });
  }
  useEffect(load, [id]);

  // Escape closes it, like the windows
  useEffect(() => {
    const onKey = (e) => {
      if (e.key === 'Escape') onClose();
    };
    document.addEventListener('keydown', onKey);
    return () => document.removeEventListener('keydown', onKey);
  }, []);

  async function move(orderId, status) {
    if (await onMove(orderId, status)) load();
  }

  async function uploadPhoto(file) {
    if (!file) return;
    const form = new FormData();
    form.append('photo', file);
    try {
      toast((await api('POST', '/api/admin/orders/' + id + '/packed-photo', form)).message);
      load();
      onChanged();
    } catch (err) {
      toast.error(err);
    }
  }

  async function refunded() {
    try {
      toast((await api('PATCH', '/api/admin/orders/' + id + '/refunded')).message);
      load();
      onChanged();
    } catch (err) {
      toast.error(err);
    }
  }

  return (
    <div className="drawer">
      <div className="modal-backdrop" onClick={onClose}></div>
      <div className="drawer-box" role="dialog" aria-modal="true" aria-label={o?.reference || t('Order')}>
        {!o ? (
          <Skeleton minHeight={300} />
        ) : (
          <>
            <div className="drawer-head">
              <div>
                <span className="muted cell-sub">{o.created_at}</span>
                <h2>{o.reference}</h2>
              </div>
              <button type="button" className="icon-btn" onClick={onClose} aria-label={t('Close')}>
                <i className="bi bi-x-lg"></i>
              </button>
            </div>

            <section>
              <div className="drawer-status">
                <StatusBadge status={o.status} />
                <div className="status-actions">
                  <NextButtons order={o} onMove={move} />
                </div>
              </div>
            </section>

            <section>
              <h4>{t('Customer')}</h4>
              <b>{o.customer.name}</b>
              <div className="muted">
                {o.customer.email} · <span dir="ltr">{o.customer.phone || ''}</span>
              </div>
            </section>

            <section>
              <h4>{t('Gift')}</h4>
              <b>{o.basket}</b>
              {/* a ready-made package: the list of what was inside when it was ordered (it has no product lines) */}
              <div className="muted contents-kind">
                {o.is_package ? t('Ready-made basket') : t('Built by the customer')}
              </div>
              <ul className="s-lines s-lines-full">
                {o.is_package
                  ? o.contents.map((c, n) => (
                      <li key={n}>
                        <div>
                          {c.name} <span>× {c.quantity}</span>
                        </div>
                      </li>
                    ))
                  : o.items.map((i, n) => (
                      <li key={n}>
                        <div>
                          {i.name} <span>× {i.quantity}</span>
                        </div>
                        <div>
                          <Money value={i.line_total} />
                        </div>
                      </li>
                    ))}
              </ul>
              <div className="s-total">
                {o.is_package ? (
                  <div>
                    <span>{t('Ready-made basket')}</span>
                    <span>
                      <Money value={o.basket_price} />
                    </span>
                  </div>
                ) : (
                  <>
                    <div>
                      <span>{t('Basket')}</span>
                      <span>
                        <Money value={o.basket_price} />
                      </span>
                    </div>
                    <div>
                      <span>{t('Products')}</span>
                      <span>
                        <Money value={o.products_total} />
                      </span>
                    </div>
                  </>
                )}
                <div>
                  <span>{t('Greeting card')}</span>
                  <span>
                    <Money value={o.card_price} />
                  </span>
                </div>
                <div>
                  <span>{t('Delivery')}</span>
                  <span>
                    <Money value={o.delivery_fee} />
                  </span>
                </div>
                <div className="grand">
                  <span>{t('Total')}</span>
                  <span>
                    <Money value={o.total} />
                  </span>
                </div>
                <div>
                  <span>{t('Payment')}</span>
                  <span>
                    {t(o.payment_method === 'card' ? 'Card' : 'Cash on delivery')} · {codeLabel(o.payment_status)}
                  </span>
                </div>
              </div>
            </section>

            {/* paid, then cancelled: the money must go back. Paid by card: the button refunds it through Stripe. Otherwise it records a refund done by hand */}
            {o.refund_due && (
              <section className="refund-box">
                <h4>{t('Refund due')}</h4>
                <p className="muted drawer-hint">
                  {o.refund_by_stripe
                    ? t(
                        "This order was paid by card and then cancelled. The button returns :x JOD to the customer's card through Stripe.",
                        { x: jod(o.total) },
                      )
                    : t(
                        'This order was paid and then cancelled. Return :x JOD to the customer (Stripe dashboard → the payment → Refund), then record it here.',
                        { x: jod(o.total) },
                      )}
                </p>
                <button type="button" className="btn btn-sm" onClick={refunded}>
                  {o.refund_by_stripe ? t('Refund to the card') : t('Mark as refunded')}
                </button>
              </section>
            )}
            {o.refunded_at && (
              <section>
                <h4>{t('Refunded')}</h4>
                <div className="muted">{o.refunded_at}</div>
              </section>
            )}

            {o.card && (
              <section>
                <h4>{t('Greeting card')}</h4>
                <b>{o.card.name}</b>
                <p className="card-message">{o.card.message || ''}</p>
                <div className="muted small-note">
                  {o.card.sender_name && <>— {o.card.sender_name} · </>}
                  {tc('Opened :count time|Opened :count times', o.card.views)}
                </div>
                {o.card.voice && (
                  <div className="voice-note">
                    <span className="muted small-note">
                      <i className="bi bi-mic-fill text-accent"></i> {t('Voice message')}
                    </span>
                    <audio className="voice-player" controls preload="none" src={o.card.voice}></audio>
                  </div>
                )}
                {o.card.reply && (
                  <div className="reply-box">
                    <i className="bi bi-heart-fill"></i>
                    <div>
                      <b>{o.card.reply.name || o.delivery.recipient}</b> {t('replied')} ·{' '}
                      <span className="muted">{o.card.reply.at}</span>
                      <p>
                        <bdi>“{o.card.reply.message}”</bdi>
                      </p>
                    </div>
                  </div>
                )}
                <a className="link link-sm" target="_blank" rel="noopener" href={o.card.qr_url}>
                  {t('Open card page')}
                </a>
              </section>
            )}

            <section>
              <h4>{t('Photo before it leaves')}</h4>
              {o.packed_photo ? (
                <>
                  <img src={o.packed_photo} alt="" className="packed-img" />
                  <div className="muted small-note sent-at">
                    {t('Sent to the customer')} · {o.packed_at}
                  </div>
                </>
              ) : (
                <p className="muted drawer-hint">
                  {t('Take a photo of the wrapped basket. The customer gets it by email and on their order page.')}
                </p>
              )}
              <label className="btn btn-ghost btn-sm">
                <i className="bi bi-camera"></i> {o.packed_photo ? t('Replace photo') : t('Upload photo')}
                <input
                  type="file"
                  accept="image/*"
                  hidden
                  onChange={(e) => {
                    uploadPhoto(e.target.files[0]);
                    e.target.value = '';
                  }}
                />
              </label>
            </section>

            <section>
              <h4>{t('Delivery')}</h4>
              <b>{o.delivery.recipient}</b> · <span dir="ltr">{o.delivery.phone}</span>
              {o.delivery.awaiting_recipient ? (
                <>
                  <div className="badge-wait drawer-row">
                    <i className="bi bi-phone"></i> {t('Waiting for the recipient to choose the address and day')}
                  </div>
                  <div className="drawer-row">
                    <a className="link link-sm" target="_blank" rel="noopener" href={o.delivery.recipient_url}>
                      {t('Open their link')}
                    </a>
                  </div>
                </>
              ) : (
                <>
                  <div>{o.delivery.address}</div>
                  {o.delivery.mode === 'recipient' && (
                    <div className="muted small-note">
                      <i className="bi bi-phone"></i> {t('Chosen by the recipient')}
                    </div>
                  )}
                  {o.delivery.notes && <div className="muted">{o.delivery.notes}</div>}
                  <div className="delivery-day">
                    <i className="bi bi-calendar3"></i> {dayText(o.delivery.date)}
                  </div>
                </>
              )}
              {o.delivery.latitude && (
                <a
                  className="btn btn-ghost btn-sm map-link"
                  target="_blank"
                  rel="noopener"
                  href={'https://www.google.com/maps?q=' + o.delivery.latitude + ',' + o.delivery.longitude}
                >
                  <i className="bi bi-geo-alt"></i>
                  {t('Open in Maps')}
                </a>
              )}
            </section>
          </>
        )}
      </div>
    </div>
  );
}

/** All orders: search, filter by status or delivery day, 20 a page, and move each one to its next step. */
export default function Orders() {
  const toast = useToast();
  const { options, refreshPending } = useOutletContext();
  const params = new URLSearchParams(useLocation().search);
  const [status, setStatus] = useState(params.get('status') || ''); // from a notification: ?status=pending
  const [date, setDate] = useState('');
  const [search, setSearch] = useState('');
  const [page, setPage] = useState(1);
  const [result, setResult] = useState(null);
  const [open, setOpen] = useState(params.get('open')); // from the dashboard: ?open=12
  const query = useDebounced(search.trim());

  // a new filter goes back to page 1 (in each filter's onChange)
  function load() {
    const q = new URLSearchParams({ page });
    if (status) q.set('status', status);
    if (query) q.set('search', query);
    if (date) q.set('date', date);
    api('GET', '/api/admin/orders?' + q)
      .then(setResult)
      .catch((err) => toast.error(err));
  }
  useEffect(load, [page, status, query, date]);

  async function move(id, next) {
    if (next === 'cancelled' && !confirm(t('Cancel this order? Stock goes back to the shelf.'))) return false;
    try {
      toast((await api('PATCH', '/api/admin/orders/' + id + '/status', { status: next })).message);
      load();
      refreshPending();
      return true;
    } catch (err) {
      toast.error(err);
      return false;
    }
  }

  const meta = result?.meta;

  return (
    <AdminPage title={t('Orders')}>
      <div className="toolbar-a">
        <div className="search">
          <i className="bi bi-search"></i>
          <input
            className="input"
            type="search"
            value={search}
            onChange={(e) => {
              setSearch(e.target.value);
              setPage(1);
            }}
            placeholder={t('Reference, customer or recipient…')}
            aria-label={t('Reference, customer or recipient…')}
          />
        </div>
        <select
          className="select"
          value={status}
          onChange={(e) => {
            setStatus(e.target.value);
            setPage(1);
          }}
          aria-label={t('All statuses')}
        >
          <option value="">{t('All statuses')}</option>
          {options.statuses.map((s) => (
            <option key={s} value={s}>
              {t(STATUS_LABELS[s])}
            </option>
          ))}
        </select>
        <input
          className="input date-filter"
          type="date"
          value={date}
          onChange={(e) => {
            setDate(e.target.value);
            setPage(1);
          }}
          title={t('Delivery date')}
          aria-label={t('Delivery date')}
        />
        <span className="spacer"></span>
        {meta && <span className="muted">{tc(':count order|:count orders', meta.total)}</span>}
      </div>

      <div className="table-wrap">
        <table className="t orders-table">
          <thead>
            <tr>
              <th className="num col-num">#</th>
              <th>{t('Order')}</th>
              <th>{t('Customer')}</th>
              <th>{t('Recipient')}</th>
              <th>{t('Delivery')}</th>
              <th className="col-pieces">{t('Pieces')}</th>
              <th>{t('Payment')}</th>
              <th>{t('Status')}</th>
              <th>{t('Total')}</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            {!result && <LoadingRow colSpan={10} />}
            {result?.data.length === 0 && <EmptyRow colSpan={10} text="No orders match" />}
            {result?.data.map((o, i) => (
              <tr key={o.id} className="clickable" onClick={() => setOpen(o.id)}>
                <td className="num col-num">{(meta.from || 1) + i}</td>
                <td>
                  <b>{o.reference}</b>
                  <div className="muted cell-sub">
                    {o.created_at}
                    {/* on laptop screens the Pieces column folds in here (admin.css), so the table fits */}
                    <span className="pieces-inline">{tc(':count piece|:count pieces', o.pieces)}</span>
                  </div>
                </td>
                <td>{o.customer}</td>
                <td>
                  {o.recipient}
                  <div className="muted cell-sub">{t(o.city)}</div>
                </td>
                <td>
                  {o.awaiting_recipient ? (
                    <span className="badge-wait">
                      <i className="bi bi-phone"></i> {t('Recipient choosing')}
                    </span>
                  ) : (
                    dayText(o.delivery_date)
                  )}
                  {o.has_photo && (
                    <>
                      {' '}
                      <i className="bi bi-camera-fill text-accent" title={t('Photo sent')}></i>
                    </>
                  )}
                </td>
                <td className="col-pieces">{o.pieces}</td>
                <td>
                  <i className={'bi ' + (o.payment_method === 'card' ? 'bi-credit-card' : 'bi-cash')}></i>{' '}
                  <span className="muted">{codeLabel(o.payment_status)}</span>
                  {o.refund_due && (
                    <>
                      {' '}
                      <span className="badge-refund">{t('Refund due')}</span>
                    </>
                  )}
                </td>
                <td>
                  <StatusBadge status={o.status} />
                </td>
                <td className="price">
                  <Money value={o.total} />
                </td>
                <td>
                  {/* every row ends the same way: one word of the same size (the next step, or how it ended), then the cancel icon or its empty place */}
                  <div className="row-actions">
                    {o.next.length ? (
                      <NextButtons order={o} onMove={move} />
                    ) : (
                      <span className={'row-done ' + o.status}>
                        <i
                          className={'bi ' + (o.status === 'delivered' ? 'bi-check2' : 'bi-x-lg')}
                          aria-hidden="true"
                        ></i>
                        {t(STATUS_LABELS[o.status])}
                      </span>
                    )}
                    {!o.next.includes('cancelled') && <span className="icon-spacer" aria-hidden="true"></span>}
                  </div>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
        {meta && <Pager page={meta.current_page} pages={meta.last_page} total={meta.total} turn={setPage} summary />}
      </div>

      {open && <Drawer key={open} id={open} onClose={() => setOpen(null)} onMove={move} onChanged={load} />}
    </AdminPage>
  );
}
