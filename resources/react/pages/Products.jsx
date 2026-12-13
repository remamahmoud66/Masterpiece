import { useEffect, useRef, useState } from 'react';
import { Link, useLocation, useNavigate, useSearchParams } from 'react-router';
import Steps from '../components/Steps.jsx';
import GiftSummary from '../components/GiftSummary.jsx';
import Heart from '../components/Heart.jsx';
import Gallery from '../components/Gallery.jsx';
import Money from '../components/Money.jsx';
import Pager, { usePaged } from '../components/Pager.jsx';
import { api, firstData, t } from '../lib/api.js';
import { useCart } from '../context/CartContext.jsx';
import { useToast } from '../context/ToastContext.jsx';

// Step 2: fill the basket. Data: GET /api/products (category, search), action: PUT /api/cart/items/{id}
export default function Products() {
  const { cart, change } = useCart();
  const toast = useToast();
  const navigate = useNavigate();
  const [params, setParams] = useSearchParams();
  const category = params.get('category') || ''; // kept in the address, so the link can be shared or bookmarked
  const [categories, setCategories] = useState(() => firstData('/api/pages/products')?.categories ?? []);
  const [products, setProducts] = useState(
    () => firstData('/api/products?' + new URLSearchParams(category ? { category } : {}))?.data ?? null,
  );
  const [typed, setTyped] = useState('');
  const [search, setSearch] = useState('');
  const focused = useRef(false);
  const searchBox = useRef(null);
  const { state } = useLocation();

  // the search icon in the phone bar lands here with the box ready to type in
  useEffect(() => {
    if (state?.search) searchBox.current?.focus();
  }, [state]);
  const paged = usePaged(products, category + '|' + search);

  useEffect(() => {
    api('GET', '/api/pages/products')
      .then((res) => setCategories(res.categories))
      .catch(() => {});
  }, []);

  // the search waits until typing pauses for a moment
  useEffect(() => {
    const timer = setTimeout(() => setSearch(typed.trim()), 300);
    return () => clearTimeout(timer);
  }, [typed]);

  useEffect(() => {
    const query = new URLSearchParams();
    if (category) query.set('category', category);
    if (search) query.set('search', search);
    api('GET', '/api/products?' + query)
      .then((res) => setProducts(res.data))
      .catch((err) => toast.error(err));
  }, [category, search]);

  useEffect(() => {
    const slug = params.get('focus');
    if (!slug || !products || focused.current) return;
    focused.current = true;
    paged.goTo(products.findIndex((p) => p.slug === slug)); // open the page it is on first
    setTimeout(() => {
      const el = document.querySelector('[data-slug="' + CSS.escape(slug) + '"]');
      if (el) {
        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
        el.classList.add('focus');
      }
    }, 80);
  }, [products]);

  function chooseCategory(slug) {
    setParams(slug ? { category: slug } : {}, { replace: true });
  }

  const quantityOf = (id) => cart?.items.find((i) => i.id === id)?.quantity ?? 0;

  async function setQuantity(id, quantity) {
    if (!cart?.basket) {
      toast(t('Choose a basket first, then fill it.'), 'error');
      setTimeout(() => navigate('/baskets'), 1100);
      return;
    }
    try {
      await change('PUT', '/api/cart/items/' + id, { quantity });
    } catch (err) {
      toast.error(err);
    }
  }

  return (
    <div className="container">
      <title>{t('Fill your basket') + ' · ' + t('Salla')}</title>
      <Steps current={2} />

      <div className="page-head">
        <div>
          <span className="eyebrow">{t('Step 2 of 4')}</span>
          <h1 className="title">
            {t('Fill it with')} <span className="it">{t('what they love')}</span>
          </h1>
          <p>
            {t(
              'Fresh bakery, specialty coffee, sweets, juices, flowers and little extras. Your summary updates with every piece.',
            )}
          </p>
        </div>
      </div>

      <div className="shop">
        <aside className="filters">
          <div>
            <h2>{t('Categories')}</h2>
            <div className="filter-list">
              <button
                type="button"
                className={category === '' ? 'active' : undefined}
                onClick={() => chooseCategory('')}
              >
                <i className="bi bi-grid"></i>
                {t('All')}
              </button>
              {categories.map((c) => (
                <button
                  key={c.slug}
                  type="button"
                  className={category === c.slug ? 'active' : undefined}
                  onClick={() => chooseCategory(c.slug)}
                >
                  <i className={'bi ' + c.icon}></i>
                  {c.name}
                </button>
              ))}
            </div>
          </div>
          <div className="filter-search">
            <i className="bi bi-search" aria-hidden="true"></i>
            <input
              ref={searchBox}
              type="search"
              className="input"
              value={typed}
              onChange={(e) => setTyped(e.target.value)}
              placeholder={t('Search products…')}
              aria-label={t('Search products…')}
            />
          </div>
          <div className="hint">
            <i className="bi bi-info-circle"></i>{' '}
            {t('Accessories like flowers and scarves are wrapped beside the basket.')}
          </div>
        </aside>

        <section ref={paged.anchorRef}>
          <div className="cards" id="products">
            {products === null && Array.from({ length: 6 }, (_, i) => <div key={i} className="skeleton"></div>)}
            {products?.length === 0 && (
              <div className="empty span-all">
                {/* a search or a category that matched nothing, or a shop with no products yet */}
                {search || category ? (
                  <>
                    <i className="bi bi-search"></i>
                    <h3>{t('Nothing found')}</h3>
                  </>
                ) : (
                  <>
                    <i className="bi bi-box-seam"></i>
                    <h3>{t('New products are on their way')}</h3>
                    <p>{t('We are preparing them now. Come back soon.')}</p>
                  </>
                )}
              </div>
            )}
            {paged.items?.map((p, i) => {
              const qty = quantityOf(p.id);
              return (
                <article key={p.id} className={'item' + (qty ? ' selected' : '')} data-slug={p.slug}>
                  <Heart type="product" id={p.id} name={p.name} />
                  <Link to={'/products/' + p.slug} className="pdp-link" aria-label={p.name}>
                    <Gallery images={p.images} alt={p.name} first={i < 4} />
                  </Link>
                  <div className="item-body">
                    <div className="item-meta">
                      <span>{p.category}</span>
                      {p.stock <= 5 && (
                        <span className="text-accent">· {t('Only :count left', { count: p.stock })}</span>
                      )}
                    </div>
                    <Link className="item-name" to={'/products/' + p.slug}>
                      {p.name}
                    </Link>
                    <p className="item-desc">{p.description}</p>
                    <div className="item-row">
                      <span className="price">
                        <Money value={p.price} />
                      </span>
                      {qty ? (
                        <div className="qty">
                          <button
                            type="button"
                            onClick={() => setQuantity(p.id, qty - 1)}
                            aria-label={t('Less') + ' — ' + p.name}
                          >
                            <i className="bi bi-dash"></i>
                          </button>
                          <output>{qty}</output>
                          <button
                            type="button"
                            onClick={() => setQuantity(p.id, qty + 1)}
                            aria-label={t('More') + ' — ' + p.name}
                          >
                            <i className="bi bi-plus"></i>
                          </button>
                        </div>
                      ) : (
                        <button
                          type="button"
                          className="btn btn-sm"
                          onClick={() => setQuantity(p.id, 1)}
                          aria-label={t('Add') + ' — ' + p.name}
                        >
                          <i className="bi bi-plus"></i> {t('Add')}
                        </button>
                      )}
                    </div>
                  </div>
                </article>
              );
            })}
          </div>
          <Pager {...paged} />
        </section>

        <aside className="summary-col">
          <GiftSummary next="/cards" nextLabel={t('Next: the card')} requireValid />
        </aside>
      </div>
    </div>
  );
}
