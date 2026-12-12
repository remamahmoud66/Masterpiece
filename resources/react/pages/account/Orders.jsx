import { useEffect, useState } from 'react';
import { Link } from 'react-router';
import Money from '../../components/Money.jsx';
import { api, t, tc } from '../../lib/api.js';
import { dayText } from '../../lib/format.js';
import usePageStyle from '../../lib/usePageStyle.js';
import useReorder from '../../lib/useReorder.js';
import { useToast } from '../../context/ToastContext.jsx';
import Skeleton from '../../components/Skeleton.jsx';

// these orders are still moving; the rest (delivered, cancelled) are "past"
const ACTIVE = ['pending', 'confirmed', 'preparing', 'out_for_delivery'];

// "Let them choose" orders have no day until the recipient picks one
function DeliveryDay({ date }) {
  return dayText(date) || <span className="muted">{t('They will choose')}</span>;
}

/** My Basket: the customer's orders, in two tabs (on the way / past). GET /api/orders */
export default function Orders() {
  usePageStyle('account');
  const toast = useToast();
  const [orders, setOrders] = useState(null);
  const [tab, setTab] = useState('active');
  const { reorder, busy } = useReorder();

  useEffect(() => {
    api('GET', '/api/orders')
      .then((res) => setOrders(res.data))
      .catch((err) => toast.error(err));
  }, []);

  const list = (orders || []).filter((o) => ACTIVE.includes(o.status) === (tab === 'active'));

  return (
    <div className="container">
      <title>{t('My Basket') + ' · ' + t('Salla')}</title>
      <div className="account-head">
        <div>
          <span className="eyebrow">{t('My Basket')}</span>
          <h1 className="title">
            {t('Your')} <span className="it">{t('gifts')}</span>
          </h1>
        </div>
        <div className="tabs" role="tablist">
          <button
            type="button"
            role="tab"
            aria-selected={tab === 'active'}
            className={tab === 'active' ? 'active' : undefined}
            onClick={() => setTab('active')}
          >
            {t('Active')}
          </button>
          <button
            type="button"
            role="tab"
            aria-selected={tab === 'past'}
            className={tab === 'past' ? 'active' : undefined}
            onClick={() => setTab('past')}
          >
            {t('Past')}
          </button>
        </div>
      </div>

      <div className="order-list">
        {!orders && (
          <>
            <Skeleton minHeight={104} />
            <Skeleton minHeight={104} />
          </>
        )}

        {orders && !list.length && (
          <div className="empty">
            <i className="bi bi-basket"></i>
            <h3>{tab === 'active' ? t('No gifts on the way') : t('No past orders yet')}</h3>
            <p>{t('Your next gift is a few clicks away.')}</p>
            <Link className="btn btn-accent" to="/baskets">
              {t('Build a gift')}
            </Link>
          </div>
        )}

        {list.map((o) => (
          <div className="order-row-wrap" key={o.reference}>
            <Link className="order-row" to={o.url}>
              <img src={o.basket_image} alt="" />
              <div>
                <b>{o.basket}</b>
                <span className="small">
                  {o.reference} · {tc(':count piece|:count pieces', o.items_count)}
                  {o.has_card && (
                    <>
                      {' '}
                      · <i className="bi bi-qr-code"></i>
                    </>
                  )}
                </span>
              </div>
              <div>
                <span className="small">{t('Delivery')}</span>
                <b>
                  <DeliveryDay date={o.delivery_date} />
                </b>
              </div>
              <div>
                <span className={'badge ' + o.status}>{o.status_label}</span>
              </div>
              <div className="price">
                <Money value={o.total} />
              </div>
            </Link>
            {o.can_reorder && (
              <button type="button" className="o-again" disabled={!!busy} onClick={() => reorder(o.reference)}>
                <i
                  className={'bi ' + (busy === o.reference ? 'bi-hourglass-split' : 'bi-arrow-repeat')}
                  aria-hidden="true"
                ></i>
                {t('Order it again')}
              </button>
            )}
          </div>
        ))}
      </div>
    </div>
  );
}
