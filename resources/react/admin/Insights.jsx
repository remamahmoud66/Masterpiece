import { useEffect, useState } from 'react';
import { Link } from 'react-router';
import { AdminPage, nameIn, otherName } from './parts.jsx';
import Money from '../components/Money.jsx';
import { api, jod, t, tc } from '../lib/api.js';
import { useToast } from '../context/ToastContext.jsx';
import Skeleton from '../components/Skeleton.jsx';

/**
 * The operations assistant. The numbers are calculated by Laravel from the real orders and stock;
 * Gemini (when a key is set) only turns them into clear advice.
 *   GET /api/admin/insights/prep?days=   what to prepare and restock
 *   GET /api/admin/insights/ideas        new ready-made gifts from products bought together
 */
export default function Insights() {
  const toast = useToast();
  const [days, setDays] = useState(3);
  const [prep, setPrep] = useState(null);
  const [ideas, setIdeas] = useState(null);
  const [created, setCreated] = useState([]); // ideas already saved as drafts

  useEffect(() => {
    api('GET', '/api/admin/insights/prep?days=' + days)
      .then(setPrep)
      .catch((err) => toast.error(err));
  }, [days]);

  useEffect(() => {
    api('GET', '/api/admin/insights/ideas')
      .then(setIdeas)
      .catch((err) => {
        setIdeas({ ideas: [], orders_analysed: 0 });
        toast.error(err);
      });
  }, []);

  async function create(idea, i) {
    try {
      const res = await api('POST', '/api/admin/insights/ideas', {
        name: idea.name,
        name_ar: idea.name_ar,
        description: idea.description_en,
        description_ar: idea.description_ar,
        basket_id: idea.basket.id,
        price: idea.suggested_price,
        product_ids: idea.items.map((x) => x.id),
      });
      toast(res.message);
      setCreated([...created, i]);
    } catch (err) {
      toast.error(err);
    }
  }

  const mode = !prep
    ? ''
    : prep.ai
      ? t('Written by Gemini AI')
      : prep.ai_key
        ? t('AI is busy — calculated advice')
        : t('Smart rules (add a Gemini key for AI)');
  const max = prep ? Math.max(1, ...prep.prep.map((p) => p.quantity)) : 1;

  return (
    <AdminPage title={t('AI insights')}>
      <div className="ai-head">
        <i className="bi bi-stars"></i>
        <div>
          <strong>{t('Your operations assistant')}</strong>
          <p>{t('Numbers are calculated from your real orders and stock. AI only turns them into clear advice.')}</p>
        </div>
        {mode && <span className="badge">{mode}</span>}
      </div>

      <div className="grid-dash flush-top">
        <div className="a-card">
          <h3>
            {t('Prep & restock')}
            <span className="period">
              {[
                [1, t('Tomorrow')],
                [3, tc(':count day|:count days', 3)],
                [7, tc(':count day|:count days', 7)],
              ].map(([d, label]) => (
                <button
                  key={d}
                  type="button"
                  className={days === d ? 'active' : undefined}
                  aria-pressed={days === d}
                  onClick={() => {
                    if (d !== days) {
                      setPrep(null);
                      setDays(d);
                    }
                  }}
                >
                  {label}
                </button>
              ))}
            </span>
          </h3>
          {!prep ? (
            <Skeleton minHeight={160} />
          ) : (
            <>
              <ul className="bullets">
                {prep.advice.map((b, i) => (
                  <li key={i}>
                    <i className="bi bi-lightbulb"></i>
                    <span>{b}</span>
                  </li>
                ))}
              </ul>
              <div className="grid-2 prep-grid">
                <div>
                  <h3 className="prep-title">
                    {t('To prepare')} <small>{prep.period}</small>
                  </h3>
                  <ul className="rank">
                    {prep.prep.slice(0, 8).map((p, i) => (
                      <li key={p.product}>
                        <span className="n">{i + 1}</span>
                        <span>{p.product}</span>
                        <b>{p.quantity}</b>
                        <span className="bar">
                          <i style={{ width: (p.quantity / max) * 100 + '%' }}></i>
                        </span>
                      </li>
                    ))}
                    {!prep.prep.length && <li className="muted">{t('Nothing to prepare')}</li>}
                  </ul>
                </div>
                <div>
                  <h3 className="prep-title">{t('Baskets needed')}</h3>
                  <ul className="rank">
                    {prep.baskets_needed.map((b, i) => (
                      <li key={b.basket}>
                        <span className="n">{i + 1}</span>
                        <span>{b.basket}</span>
                        <b>{b.quantity}</b>
                      </li>
                    ))}
                    {!prep.baskets_needed.length && <li className="muted">—</li>}
                  </ul>
                </div>
              </div>
            </>
          )}
        </div>

        <div className="a-card">
          <h3>
            {t('Restock first')} <small>{t('14-day cover')}</small>
          </h3>
          <div className="table-wrap table-plain">
            <table className="t t-fit">
              <thead>
                <tr>
                  <th>{t('Product')}</th>
                  <th>{t('Stock')}</th>
                  <th>{t('Days left')}</th>
                  <th>{t('Order')}</th>
                </tr>
              </thead>
              <tbody>
                {prep?.restock.map((r) => (
                  <tr key={r.product}>
                    <td>{r.product}</td>
                    <td className={r.stock <= 5 ? 'stock-low' : undefined}>{r.stock}</td>
                    <td>{r.days_left === null ? '—' : r.days_left}</td>
                    <td>
                      <b>{r.suggested_order ? '+' + r.suggested_order : '—'}</b>
                    </td>
                  </tr>
                ))}
                {prep && !prep.restock.length && (
                  <tr>
                    <td colSpan={4} className="muted">
                      {t('Stock levels are healthy.')}
                    </td>
                  </tr>
                )}
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div className="a-card section-gap">
        <h3>
          {t('New basket ideas')}{' '}
          {ideas && <small>{tc('from :count order|from :count orders', ideas.orders_analysed)}</small>}
        </h3>
        <div className="grid-3">
          {!ideas && <Skeleton minHeight={180} />}
          {ideas?.ideas.map((idea, i) => (
            <div key={i} className="panel idea">
              <span className="eyebrow">
                {tc('Bought together :count time|Bought together :count times', idea.times_bought_together)}
              </span>
              <h3 className="serif idea-name">{nameIn(idea)}</h3>
              <div className="muted text-start" dir="rtl">
                {otherName(idea)}
              </div>
              <p className="muted idea-desc">{idea.description}</p>
              <div className="tags">
                {idea.items.map((x) => (
                  <span key={x.id}>{x.name}</span>
                ))}
              </div>
              <div className="idea-foot">
                <span className="price">
                  <Money value={idea.suggested_price} /> <s>{jod(idea.separate_price)}</s>
                </span>
                {created.includes(i) ? (
                  <Link className="btn btn-sm btn-ghost" to="/admin/ready-made">
                    {t('Open drafts')}
                  </Link>
                ) : (
                  <button type="button" className="btn btn-sm btn-accent" onClick={() => create(idea, i)}>
                    {t('Create as draft')}
                  </button>
                )}
              </div>
            </div>
          ))}
          {ideas && !ideas.ideas.length && <p className="muted">{t('Not enough orders yet to find patterns.')}</p>}
        </div>
      </div>
    </AdminPage>
  );
}
