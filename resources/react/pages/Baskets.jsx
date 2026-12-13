import { useEffect, useRef, useState } from 'react';
import { useSearchParams } from 'react-router';
import Steps from '../components/Steps.jsx';
import GiftSummary from '../components/GiftSummary.jsx';
import Heart from '../components/Heart.jsx';
import Gallery from '../components/Gallery.jsx';
import Money from '../components/Money.jsx';
import Pager, { usePaged } from '../components/Pager.jsx';
import { api, firstData, t, tc } from '../lib/api.js';
import { useCart } from '../context/CartContext.jsx';
import { useToast } from '../context/ToastContext.jsx';

// the size filter, by how many pieces a basket holds at most
const SIZES = [
  { value: 'small', label: () => t('Small · up to :n pieces', { n: 5 }), fits: (b) => b.max_items <= 5 },
  {
    value: 'medium',
    label: () => t('Medium · :a–:b pieces', { a: 6, b: 9 }),
    fits: (b) => b.max_items >= 6 && b.max_items <= 9,
  },
  { value: 'large', label: () => t('Large · :n pieces or more', { n: 10 }), fits: (b) => b.max_items >= 10 },
];

// Step 1: choose the basket. Data: GET /api/baskets (filtered), action: PUT /api/cart/basket
export default function Baskets() {
  const { cart, change } = useCart();
  const toast = useToast();
  const [params] = useSearchParams();
  const [types, setTypes] = useState(() => firstData('/api/pages/baskets')?.types ?? []);
  const [baskets, setBaskets] = useState(() => firstData('/api/baskets?sort=price')?.data ?? null); // null = still loading
  const [type, setType] = useState('');
  const [size, setSize] = useState('');
  const [sort, setSort] = useState('price');
  const focused = useRef(false);
  const fits = SIZES.find((s) => s.value === size)?.fits;
  const shown = baskets && fits ? baskets.filter(fits) : baskets;
  const paged = usePaged(shown, type + '|' + size + '|' + sort);

  useEffect(() => {
    api('GET', '/api/pages/baskets')
      .then((res) => setTypes(res.types))
      .catch(() => {});
  }, []);

  // the list loads again when the type or the order changes; the size is picked from what came
  useEffect(() => {
    const query = new URLSearchParams({ sort });
    if (type) query.set('type', type);
    api('GET', '/api/baskets?' + query)
      .then((res) => setBaskets(res.data))
      .catch((err) => toast.error(err));
  }, [type, sort]);

  // ?focus=slug (from a link elsewhere): scroll to that basket once
  useEffect(() => {
    const slug = params.get('focus');
    if (!slug || !baskets || focused.current) return;
    focused.current = true;
    paged.goTo(baskets.findIndex((b) => b.slug === slug)); // open the page it is on first
    setTimeout(() => {
      const el = document.querySelector('[data-slug="' + CSS.escape(slug) + '"]');
      if (el) {
        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
        el.classList.add('focus');
      }
    }, 80);
  }, [baskets]);

  async function select(id) {
    try {
      await change('PUT', '/api/cart/basket', { basket_id: id });
      toast(t("Basket selected — now let's fill it."));
    } catch (err) {
      toast.error(err);
    }
  }

  return (
    <div className="container">
      <title>{t('Choose a basket') + ' · ' + t('Salla')}</title>
      <Steps current={1} />

      <div className="page-head">
        <div>
          <span className="eyebrow">{t('Step 1 of 4')}</span>
          <h1 className="title">
            {t('Start with the')} <span className="it">{t('basket')}</span>
          </h1>
          <p>
            {t(
              'Every gift starts with something beautiful to hold it. Pick the type, then the size that fits what you want to put inside.',
            )}
          </p>
        </div>
      </div>

      <div className="shop">
        {/* types.length 0 = the types are still on their way: the bar keeps the room they will take (QA: layout shift) */}
        <aside className={'filters' + (types.length ? '' : ' filters-wait')}>
          <div>
            <h2>{t('Basket type')}</h2>
            <div className="filter-list">
              <button type="button" className={type === '' ? 'active' : undefined} onClick={() => setType('')}>
                <i className="bi bi-grid"></i>
                {t('All')}
              </button>
              {types.map((x) => (
                <button
                  key={x.slug}
                  type="button"
                  className={type === x.slug ? 'active' : undefined}
                  onClick={() => setType(x.slug)}
                >
                  <i className={'bi ' + x.icon}></i>
                  {x.name}
                </button>
              ))}
            </div>
          </div>

          <div className="filter-picks">
            <label className="filter-pick">
              <span>{t('Size')}</span>
              <select className="select" value={size} onChange={(e) => setSize(e.target.value)}>
                <option value="">{t('Any size')}</option>
                {SIZES.map((s) => (
                  <option key={s.value} value={s.value}>
                    {s.label()}
                  </option>
                ))}
              </select>
            </label>
            <label className="filter-pick">
              <span>{t('Sort by')}</span>
              <select className="select" value={sort} onChange={(e) => setSort(e.target.value)}>
                <option value="price">{t('Price: low to high')}</option>
                <option value="-price">{t('Price: high to low')}</option>
                <option value="capacity">{t('Capacity')}</option>
              </select>
            </label>
          </div>
        </aside>

        <section ref={paged.anchorRef}>
          <div className="cards" id="baskets">
            {baskets === null && Array.from({ length: 6 }, (_, i) => <div key={i} className="skeleton"></div>)}
            {shown?.length === 0 && (
              <div className="empty span-all">
                <i className="bi bi-basket"></i>
                {baskets.length || type ? (
                  <>
                    <h2>{t('No basket fits that')}</h2>
                    <p>{t('Try another size or type.')}</p>
                  </>
                ) : (
                  <>
                    <h2>{t('New baskets are on their way')}</h2>
                    <p>{t('We are preparing them now. Come back soon.')}</p>
                  </>
                )}
              </div>
            )}
            {paged.items?.map((b, i) => {
              const selected = cart?.basket?.id === b.id;
              return (
                <article key={b.id} className={'item' + (selected ? ' selected' : '')} data-slug={b.slug}>
                  <Heart type="basket" id={b.id} name={b.name} />
                  <Gallery images={b.images} alt={b.name} first={i < 4} />
                  <div className="item-body">
                    <div className="item-meta">
                      <span>{b.type}</span>
                      <span>·</span>
                      <span>{t(b.size)}</span>
                      <span>·</span>
                      <span>{t(b.color)}</span>
                    </div>
                    <h2 className="item-name">{b.name}</h2>
                    <span className="capacity">
                      <i className="bi bi-boxes"></i>
                      {tc(':min–:max pieces', b.max_items, { min: b.min_items, max: b.max_items })}
                    </span>
                    <div className="item-row">
                      <span className="price">
                        <Money value={b.price} />
                      </span>
                      <button
                        type="button"
                        className={'btn btn-sm ' + (selected ? 'btn-accent' : 'btn-ghost')}
                        onClick={() => select(b.id)}
                        aria-label={(selected ? t('Selected') : t('Select')) + ' — ' + b.name}
                      >
                        {selected ? (
                          <>
                            <i className="bi bi-check2"></i> {t('Selected')}
                          </>
                        ) : (
                          t('Select')
                        )}
                      </button>
                    </div>
                  </div>
                </article>
              );
            })}
          </div>
          <Pager {...paged} />
        </section>

        <aside className="summary-col">
          <GiftSummary next="/products" nextLabel={t('Next: fill it')} showErrors={false} />
        </aside>
      </div>
    </div>
  );
}
