import { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router';
import Heart from '../components/Heart.jsx';
import Money from '../components/Money.jsx';
import ReadyMadeCard, { useOrderAsIs } from '../components/ReadyMadeCard.jsx';
import NotFound from './NotFound.jsx';
import { api, jod, t, tc } from '../lib/api.js';
import usePageStyle from '../lib/usePageStyle.js';
import { useToast } from '../context/ToastContext.jsx';
import Skeleton from '../components/Skeleton.jsx';

/** One ready-made gift: photos that zoom, every piece inside with its price, the saving, and "Order as is". */
export default function ReadyMadeShow() {
  usePageStyle('product');
  usePageStyle('ready-made');
  const { slug } = useParams();
  const toast = useToast();
  const { order, busy } = useOrderAsIs();
  const [data, setData] = useState(null);
  const [missing, setMissing] = useState(false);
  const [photo, setPhoto] = useState(0);
  const [zoom, setZoom] = useState(null); // where the mouse points, in % of the photo

  useEffect(() => {
    setData(null);
    setPhoto(0);
    api('GET', '/api/pages/ready-made/' + encodeURIComponent(slug))
      .then(setData)
      .catch((err) => (err.status === 404 ? setMissing(true) : toast.error(err)));
  }, [slug]);

  if (missing) return <NotFound />;
  if (!data)
    return (
      <div className="container">
        <div className="pdp">
          <Skeleton ratio="4 / 5" />
        </div>
      </div>
    );

  const set = data.set;

  function moveZoom(e) {
    const r = e.currentTarget.getBoundingClientRect();
    setZoom(((e.clientX - r.left) / r.width) * 100 + '% ' + ((e.clientY - r.top) / r.height) * 100 + '%');
  }

  return (
    <div className="container">
      <title>{set.name + ' · ' + t('Salla')}</title>

      <nav className="crumbs" aria-label={t('Breadcrumb')}>
        <Link to="/">{t('Home')}</Link>
        <span>/</span>
        <Link to="/ready-made">{t('Ready-made gifts')}</Link>
        <span>/</span>
        <b>{set.name}</b>
      </nav>

      <div className="pdp">
        <div className="pdp-media">
          <div className="pdp-thumbs" role="tablist">
            {set.thumbs.map((src, i) => (
              <button
                key={src}
                type="button"
                className={i === photo ? 'on' : undefined}
                onClick={() => setPhoto(i)}
                aria-label={t('Photo :n', { n: i + 1 })}
              >
                <img src={src} alt="" />
              </button>
            ))}
          </div>
          <div
            className={'pdp-stage' + (zoom ? ' zoom' : '')}
            onMouseMove={moveZoom}
            onMouseLeave={() => setZoom(null)}
          >
            {set.photos.map((src, i) => (
              <img
                key={src}
                src={src}
                alt={set.name}
                className={i === photo ? 'on' : undefined}
                style={i === photo && zoom ? { transformOrigin: zoom } : undefined}
                loading={i ? 'lazy' : undefined}
                fetchPriority={i ? undefined : 'high'}
              />
            ))}
            <Heart type="ready_made" id={set.id} name={set.name} />
          </div>
        </div>

        <div className="pdp-info">
          <span className="eyebrow">{set.occasion_label}</span>
          <h1 className="title">{set.name}</h1>
          <div className="pdp-price">
            <Money value={set.price} />
          </div>

          {set.description && <p className="pdp-desc">{set.description}</p>}

          {/* what's inside: the package's own list, as the team wrote it */}

          <div className="rm-inside">
            <div className="rm-inside-head">
              <h2>{t("What's inside")}</h2>
              <span>{tc(':count piece|:count pieces', set.pieces)}</span>
            </div>
            <ul className="rm-contents">
              {set.items.map((item, i) => (
                <li key={i}>
                  <span className="rm-line">
                    <b>{item.name}</b>
                  </span>
                  <span className="rm-qty">× {item.quantity}</span>
                </li>
              ))}
            </ul>
          </div>

          <div className="rm-buy">
            {set.available ? (
              <button type="button" className="btn btn-block btn-lg" disabled={busy} onClick={() => order(set)}>
                {t('Order it')} — {jod(set.price)} {t('JOD')}
              </button>
            ) : (
              <button type="button" className="btn btn-block btn-lg" disabled>
                {t('Sold out')}
              </button>
            )}
            <p className="muted rm-next">
              {t('Next: add your card (handwritten QR or AI design), then choose the delivery.')}
            </p>
          </div>

          <ul className="pdp-points">
            <li>
              <i className="bi bi-truck"></i>
              <span>
                <b>{t('2 JOD delivery, anywhere in Jordan')}</b>
                {t('Choose your date at checkout — from tomorrow.')}
              </span>
            </li>
            <li>
              <i className="bi bi-qr-code"></i>
              <span>
                <b>{t('Add a handwritten QR card')}</b>
                {t('They scan it and read your words on their phone.')}
              </span>
            </li>
            <li>
              <i className="bi bi-camera"></i>
              <span>
                <b>{t('See it before it leaves')}</b>
                {t('We send you a photo of your wrapped basket.')}
              </span>
            </li>
          </ul>
        </div>
      </div>

      {data.others.length > 0 && (
        <section className="pdp-more">
          <div className="section-head-sm">
            <h2 className="title">
              {t('More')} <span className="it">{t('ready-made')}</span>
            </h2>
            <Link className="text-link" to="/ready-made">
              {t('See all')}
            </Link>
          </div>
          <div className="rm-grid">
            {data.others.map((other) => (
              <ReadyMadeCard key={other.id} set={other} />
            ))}
          </div>
        </section>
      )}
    </div>
  );
}
