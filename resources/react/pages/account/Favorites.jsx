import { useEffect, useState } from 'react';
import { Link } from 'react-router';
import Gallery from '../../components/Gallery.jsx';
import Money from '../../components/Money.jsx';
import { api, t } from '../../lib/api.js';
import usePageStyle from '../../lib/usePageStyle.js';
import { useToast } from '../../context/ToastContext.jsx';
import { useFavorites } from '../../context/FavoritesContext.jsx';

const TABS = [
  ['', 'All'],
  ['product', 'Products'],
  ['basket', 'Baskets'],
  ['ready_made', 'Ready-made'],
];
const TYPES = { product: 'Product', basket: 'Basket', ready_made: 'Ready-made' };

/** Favorites: everything the customer tapped the heart on, with a filter by kind. GET /api/favorites */
export default function Favorites() {
  usePageStyle('account');
  const toast = useToast();
  const hearts = useFavorites(); // the same list the hearts on every page use, so they all stay in step
  const [favorites, setFavorites] = useState(null);
  const [tab, setTab] = useState('');
  const [leaving, setLeaving] = useState(null); // the card fading out after its heart was tapped

  useEffect(() => {
    api('GET', '/api/favorites')
      .then((res) => setFavorites(res.data))
      .catch((err) => toast.error(err));
  }, []);

  async function remove(favorite) {
    const id = favorite.id;
    try {
      await hearts.toggle(favorite.type, favorite.item_id); // it is on, so this switches it off
      setLeaving(id);
      toast(t('Removed from favorites'));
      // let it fade (0.3s), then take it out of the list
      setTimeout(() => {
        setFavorites((list) => list.filter((f) => f.id !== id));
        setLeaving(null);
      }, 300);
    } catch (err) {
      toast.error(err);
    }
  }

  const list = (favorites || []).filter((f) => !tab || f.type === tab);

  return (
    <div className="container">
      <title>{t('Favorites') + ' · ' + t('Salla')}</title>
      <div className="account-head">
        <div>
          <span className="eyebrow">{t('Favorites')}</span>
          <h1 className="title">
            {t('Things you')} <span className="it">{t('loved')}</span>
          </h1>
        </div>
        <div className="tabs" role="tablist">
          {TABS.map(([value, label]) => (
            <button
              key={value}
              type="button"
              role="tab"
              aria-selected={tab === value}
              className={tab === value ? 'active' : undefined}
              onClick={() => setTab(value)}
            >
              {t(label)}
            </button>
          ))}
        </div>
      </div>

      <div className="fav-grid">
        {!favorites && (
          <>
            <div className="skeleton"></div>
            <div className="skeleton"></div>
            <div className="skeleton"></div>
          </>
        )}

        {favorites && !list.length && (
          <div className="empty span-all">
            <i className="bi bi-heart"></i>
            <h2>{t('Nothing saved yet')}</h2>
            <p>{t('Tap the heart on any product or basket to keep it here.')}</p>
            <Link className="btn btn-accent" to="/products">
              {t('Browse products')}
            </Link>
          </div>
        )}

        {list.map((f) => (
          <article
            className="item"
            key={f.id}
            style={
              leaving === f.id
                ? { transition: 'opacity .3s, transform .3s', opacity: 0, transform: 'scale(.96)' }
                : undefined
            }
          >
            <button type="button" className="heart on" onClick={() => remove(f)} aria-label={t('Remove')}>
              <i className="bi bi-heart-fill"></i>
            </button>
            <Link to={f.url}>
              <Gallery images={[f.image]} alt={f.name} />
            </Link>
            <div className="item-body">
              <span className="fav-type">{t(TYPES[f.type])}</span>
              <h2 className="item-name">{f.name}</h2>
              <div className="item-row">
                <span className="price">
                  <Money value={f.price} />
                </span>
                <Link className="btn btn-sm btn-ghost" to={f.url}>
                  {t('View')}
                </Link>
              </div>
            </div>
          </article>
        ))}
      </div>
    </div>
  );
}
