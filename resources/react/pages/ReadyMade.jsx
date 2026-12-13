import { useEffect, useState } from 'react';
import { Link, useSearchParams } from 'react-router';
import ReadyMadeCard from '../components/ReadyMadeCard.jsx';
import Pager, { usePaged } from '../components/Pager.jsx';
import { api, firstData, t, tc } from '../lib/api.js';
import usePageStyle from '../lib/usePageStyle.js';
import { useToast } from '../context/ToastContext.jsx';
import Skeleton from '../components/Skeleton.jsx';

const BUDGETS = [
  { value: '0-20', label: () => t('Under :x JOD', { x: 20 }) },
  { value: '20-30', label: () => t(':a – :b JOD', { a: 20, b: 30 }) },
  { value: '30-999', label: () => t('Over :x JOD', { x: 30 }) },
];
const MIN = 4; // never show fewer than four gifts: top up with the closest ones

/**
 * Ready-made gifts with two filters, the occasion and the budget, which combine; eight to a page (two rows of four).
 * The choices live in the address (?occasion=love&budget=20-30), so a filtered page can be shared.
 */
export default function ReadyMade() {
  usePageStyle('ready-made');
  const toast = useToast();
  const [data, setData] = useState(() => firstData('/api/pages/ready-made') ?? null);
  const [params, setParams] = useSearchParams();
  const choice = { occasion: params.get('occasion') || '', budget: params.get('budget') || '' };

  useEffect(() => {
    api('GET', '/api/pages/ready-made')
      .then(setData)
      .catch((err) => toast.error(err));
  }, []);

  function choose(key, value) {
    const next = new URLSearchParams(params);
    if (value) next.set(key, value);
    else next.delete(key);
    setParams(next, { replace: true });
  }

  // how many of the chosen things a gift matches (all of them = it is shown)
  const range = choice.budget ? choice.budget.split('-').map(Number) : null;
  const wanted = (choice.occasion ? 1 : 0) + (range ? 1 : 0);
  const scored = (data?.sets || []).map((set) => ({
    set,
    score:
      (choice.occasion && set.occasion === choice.occasion ? 1 : 0) +
      (range && set.price >= range[0] && set.price < range[1] ? 1 : 0),
  }));
  const matches = scored.filter((s) => s.score === wanted).map((s) => s.set);
  const paged = usePaged(data ? matches : null, choice.occasion + '|' + choice.budget);
  const near =
    matches.length < MIN && wanted
      ? scored
          .filter((s) => s.score < wanted)
          .sort((a, b) => b.score - a.score)
          .slice(0, MIN - matches.length)
          .map((s) => s.set)
      : [];

  return (
    <div className="container">
      <title>{t('Ready-made gifts') + ' · ' + t('Salla')}</title>

      <div className="page-head rm-head">
        <div>
          <span className="eyebrow">{t('Ready-made')}</span>
          <h1 className="title">
            {t('Already')} <span className="it">{t('composed')}</span> {t('for you')}
          </h1>
          <p>
            {t(
              'Our favorite combinations, priced lower than buying each piece on its own. Order one as is, in a single click.',
            )}
          </p>
        </div>
        <Link className="text-link" to="/baskets">
          {t('Or build your own')}
        </Link>
      </div>

      {/* the same filter bar as the baskets and products pages: the occasions as words, the budget as a dropdown */}
      <div className="shop no-summary rm-shop">
        <aside className={'filters' + (data ? '' : ' filters-wait')} aria-label={t('Filter')}>
          <div>
            <h2>{t('Occasion')}</h2>
            <div className="filter-list">
              <button
                type="button"
                className={choice.occasion === '' ? 'active' : undefined}
                onClick={() => choose('occasion', '')}
              >
                <i className="bi bi-grid"></i>
                {t('All')}
              </button>
              {(data?.occasions || []).map((o) => (
                <button
                  key={o.value}
                  type="button"
                  className={choice.occasion === o.value ? 'active' : undefined}
                  onClick={() => choose('occasion', o.value)}
                >
                  {o.name}
                </button>
              ))}
            </div>
          </div>
          <div className="filter-picks">
            <label className="filter-pick">
              <span>{t('Budget')}</span>
              <select className="select" value={choice.budget} onChange={(e) => choose('budget', e.target.value)}>
                <option value="">{t('Any budget')}</option>
                {BUDGETS.map((b) => (
                  <option key={b.value} value={b.value}>
                    {b.label()}
                  </option>
                ))}
              </select>
            </label>
          </div>
        </aside>
      </div>
      {data && data.sets.length > 0 && (
        <p className="guide-count" aria-live="polite">
          <span>
            {matches.length
              ? tc(':count gift|:count gifts', matches.length)
              : t('Nothing matches all of these — here are the closest.')}
          </span>
          {wanted > 0 && (
            <button type="button" className="guide-clear" onClick={() => setParams({}, { replace: true })}>
              {t('Clear')}
            </button>
          )}
        </p>
      )}

      <div className="rm-grid" ref={paged.anchorRef}>
        {!data && [1, 2, 3, 4].map((i) => <Skeleton key={i} ratio="4 / 6" />)}
        {paged.items?.map((set, i) => (
          <ReadyMadeCard key={set.id} set={set} first={i < 4} />
        ))}
        {near.length > 0 && <p className="rm-near-line">{t('Close to your choice')}</p>}
        {near.map((set) => (
          <ReadyMadeCard key={set.id} set={set} near />
        ))}
      </div>
      <Pager {...paged} />

      {data && !data.sets.length && (
        <div className="empty">
          <i className="bi bi-gift"></i>
          <h3>{t('New ready-made baskets are on their way')}</h3>
          <p>{t('No ready-made baskets right now. Build your own instead.')}</p>
        </div>
      )}
    </div>
  );
}
