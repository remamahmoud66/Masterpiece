import { useEffect, useRef, useState } from 'react';
import { Link, useParams } from 'react-router';
import Heart from '../components/Heart.jsx';
import Money from '../components/Money.jsx';
import NotFound from './NotFound.jsx';
import { api, jod, t, tc } from '../lib/api.js';
import usePageStyle from '../lib/usePageStyle.js';
import { useCart } from '../context/CartContext.jsx';
import { useToast } from '../context/ToastContext.jsx';
import Skeleton from '../components/Skeleton.jsx';

// A small product card that links to its page ("Customers also added", "More …").
function SmallCard({ product }) {
  return (
    <article className="item">
      <Heart type="product" id={product.id} name={product.name} />
      <Link to={'/products/' + product.slug} className="gallery" aria-label={product.name}>
        <img src={product.images[0]} alt={product.name} className="on" loading="lazy" decoding="async" />
      </Link>
      <div className="item-body">
        <div className="item-meta">
          <span>{product.category}</span>
        </div>
        <Link to={'/products/' + product.slug} className="item-name">
          {product.name}
        </Link>
        <div className="item-row">
          <span className="price">
            <Money value={product.price} />
          </span>
        </div>
      </div>
    </article>
  );
}

// A product page: photos that zoom where the mouse points, the details, "Add to your gift", and suggestions.
export default function Product() {
  usePageStyle('product');
  const { slug } = useParams();
  const { cart, setCart, change } = useCart();
  const toast = useToast();
  const [data, setData] = useState(null);
  const [missing, setMissing] = useState(false);
  const [photo, setPhoto] = useState(0);
  const [zoom, setZoom] = useState(null); // where the mouse points, in % of the photo
  const [qty, setQty] = useState(1);
  const [busy, setBusy] = useState(false);
  const [added, setAdded] = useState(false); // the button says "Added" for a moment
  const [askBasket, setAskBasket] = useState(false);
  const basketsRef = useRef(null);

  // a new product (a suggestion was clicked): start again from the first photo
  useEffect(() => {
    setData(null);
    setPhoto(0);
    setQty(1);
    setAskBasket(false);
    api('GET', '/api/pages/products/' + encodeURIComponent(slug))
      .then(setData)
      .catch((err) => (err.status === 404 ? setMissing(true) : toast.error(err)));
  }, [slug]);

  useEffect(() => {
    if (askBasket) basketsRef.current?.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }, [askBasket]);

  useEffect(() => {
    if (!added) return;
    const timer = setTimeout(() => setAdded(false), 1800);
    return () => clearTimeout(timer);
  }, [added]);

  if (missing) return <NotFound />;
  if (!data)
    return (
      <div className="container">
        <div className="pdp">
          <Skeleton ratio="4 / 5" />
        </div>
      </div>
    );

  const p = data.product;

  // adds on top of what is already in the gift; with no basket yet, it asks for one right here first
  async function add(current = cart) {
    if (!current?.basket) {
      setAskBasket(true);
      return;
    }
    setBusy(true);
    try {
      const line = current.items.find((i) => i.id === p.id);
      await change('PUT', '/api/cart/items/' + p.id, { quantity: (line?.quantity ?? 0) + qty });
      toast(t('Added to your gift'));
      setAdded(true);
    } catch (err) {
      toast.error(err);
    }
    setBusy(false);
  }

  async function chooseBasket(id) {
    try {
      const next = await api('PUT', '/api/cart/basket', { basket_id: id });
      setCart(next);
      setAskBasket(false);
      add(next);
    } catch (err) {
      toast.error(err);
    }
  }

  function moveZoom(e) {
    const r = e.currentTarget.getBoundingClientRect();
    setZoom(((e.clientX - r.left) / r.width) * 100 + '% ' + ((e.clientY - r.top) / r.height) * 100 + '%');
  }

  return (
    <div className="container">
      <title>{p.name + ' · ' + t('Salla')}</title>

      <nav className="crumbs" aria-label={t('Breadcrumb')}>
        <Link to="/">{t('Home')}</Link>
        <span>/</span>
        <Link to="/products">{t('Products')}</Link>
        <span>/</span>
        <Link to={'/products?category=' + p.category_slug}>{p.category}</Link>
        <span>/</span>
        <b>{p.name}</b>
      </nav>

      <div className="pdp">
        <div className="pdp-media">
          <div className="pdp-thumbs" role="tablist">
            {p.thumbs.map((src, i) => (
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
            {p.photos.map((src, i) => (
              <img
                key={src}
                src={src}
                alt={p.name}
                className={i === photo ? 'on' : undefined}
                style={i === photo && zoom ? { transformOrigin: zoom } : undefined}
                loading={i ? 'lazy' : undefined}
                fetchPriority={i ? undefined : 'high'}
              />
            ))}
            <Heart type="product" id={p.id} name={p.name} />
          </div>
        </div>

        <div className="pdp-info">
          <span className="eyebrow">{p.category}</span>
          <h1 className="title">{p.name}</h1>
          <div className="pdp-price">
            {jod(p.price)} <small>{t('JOD')}</small>
          </div>

          <p className={'pdp-stock' + (p.stock <= 5 ? ' low' : '')}>
            <i></i>
            {p.stock <= 0
              ? t('Sold out')
              : p.stock <= 5
                ? t('Only :count left', { count: p.stock })
                : t('In stock — packed fresh on your delivery day')}
          </p>

          <p className="pdp-desc">{p.description}</p>

          <div className="pdp-buy">
            <div className="qty qty-lg">
              <button type="button" onClick={() => setQty(Math.max(1, qty - 1))} aria-label={t('Less')}>
                <i className="bi bi-dash"></i>
              </button>
              <output>{qty}</output>
              <button type="button" onClick={() => setQty(Math.min(p.stock || 1, qty + 1))} aria-label={t('More')}>
                <i className="bi bi-plus"></i>
              </button>
            </div>
            {/* the button answers: a ribbon sweeps across it and it says "Added" for a moment */}
            <button
              type="button"
              className={'btn btn-block' + (added ? ' added' : '')}
              onClick={() => add()}
              disabled={busy || p.stock <= 0}
            >
              {added ? (
                <>
                  <i className="bi bi-check2"></i> {t('Added to your gift')}
                </>
              ) : (
                t('Add to your gift')
              )}
            </button>
          </div>

          {askBasket && (
            <div className="pdp-baskets" ref={basketsRef}>
              <p>{t('First, pick the basket it goes in:')}</p>
              <div className="pdp-basket-list">
                {data.baskets.map((b) => (
                  <button key={b.id} type="button" onClick={() => chooseBasket(b.id)}>
                    <img src={b.image} alt="" />
                    <span>
                      <b>{b.name}</b>
                      <small>
                        {tc(':min–:max pieces', b.max_items, { min: b.min_items, max: b.max_items })} · {jod(b.price)}{' '}
                        {t('JOD')}
                      </small>
                    </span>
                  </button>
                ))}
              </div>
              <Link className="text-link" to="/baskets">
                {t('See all baskets')}
              </Link>
            </div>
          )}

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
              <i className="bi bi-arrow-repeat"></i>
              <span>
                <b>{t('Cancel free')}</b>
                {t('Until we start preparing your gift.')}
              </span>
            </li>
          </ul>
        </div>
      </div>

      {data.also_added.length > 0 && (
        <section className="pdp-more">
          <div className="section-head-sm">
            <h2 className="title">
              {t('Customers also')} <span className="it">{t('added')}</span>
            </h2>
            <p className="muted">{t('Based on real orders that included this product.')}</p>
          </div>
          <div className="cards cards-4">
            {data.also_added.map((x) => (
              <SmallCard key={x.id} product={x} />
            ))}
          </div>
        </section>
      )}

      {data.more.length > 0 && (
        <section className="pdp-more">
          <div className="section-head-sm">
            <h2 className="title">
              {t('More')} <span className="it">{p.category}</span>
            </h2>
            <Link className="text-link" to={'/products?category=' + p.category_slug}>
              {t('See all')}
            </Link>
          </div>
          <div className="cards cards-4">
            {data.more.map((x) => (
              <SmallCard key={x.id} product={x} />
            ))}
          </div>
        </section>
      )}
    </div>
  );
}
