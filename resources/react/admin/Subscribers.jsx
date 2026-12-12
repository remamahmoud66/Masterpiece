import { useEffect, useState } from 'react';
import { AdminPage, EmptyRow, LoadingRow, useDebounced } from './parts.jsx';
import Pager, { usePaged } from '../components/Pager.jsx';
import { api, t, tc } from '../lib/api.js';
import { useToast } from '../context/ToastContext.jsx';

/** People who subscribed from the footer. "Export CSV" is a real file download from Laravel (not React). */
export default function Subscribers() {
  const toast = useToast();
  const [result, setResult] = useState(null);
  const [search, setSearch] = useState('');
  const query = useDebounced(search.trim());
  const paged = usePaged(result?.data, query);

  function load() {
    api('GET', '/api/admin/subscribers?' + new URLSearchParams(query ? { search: query } : {}))
      .then(setResult)
      .catch((err) => toast.error(err));
  }
  useEffect(load, [query]);

  async function remove(id) {
    if (!confirm(t('Delete this?'))) return;
    try {
      toast((await api('DELETE', '/api/admin/subscribers/' + id)).message);
      load();
    } catch (err) {
      toast.error(err);
    }
  }

  const stats = result?.stats;
  const exportButton = (
    <a href="/admin/subscribers/export" className="btn btn-ghost btn-sm">
      <i className="bi bi-download"></i>
      {t('Export CSV')}
    </a>
  );

  return (
    <AdminPage title={t('Subscribers')} actions={exportButton}>
      <div className="kpis kpis-3">
        {[
          ['bi-envelope-paper', 'All subscribers', stats?.total],
          ['bi-calendar3', 'This month', stats?.this_month],
          ['bi-translate', 'Prefer Arabic', stats?.arabic],
        ].map(([icon, label, value]) => (
          <div key={label} className="a-card kpi kpi-tall">
            <div className="label">
              <i className={'bi ' + icon}></i>
              {t(label)}
            </div>
            <div className="value">{value ?? '—'}</div>
          </div>
        ))}
      </div>

      <div className="toolbar-a">
        <div className="search">
          <i className="bi bi-search"></i>
          <input
            className="input"
            type="search"
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            placeholder={t('Search…')}
            aria-label={t('Search…')}
          />
        </div>
        <span className="spacer"></span>
        {result && <span className="muted">{tc(':count person|:count people', result.data.length)}</span>}
      </div>
      <div className="table-wrap">
        <table className="t">
          <thead>
            <tr>
              <th className="num">#</th>
              <th>{t('Email')}</th>
              <th>{t('Language')}</th>
              <th>{t('Customer')}</th>
              <th>{t('Subscribed')}</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            {!result && <LoadingRow colSpan={6} />}
            {result?.data.length === 0 && <EmptyRow colSpan={6} icon="bi-envelope" />}
            {paged.items?.map((s, i) => (
              <tr key={s.id}>
                <td className="num">{paged.from + i + 1}</td>
                <td>
                  <b>{s.email}</b>
                </td>
                <td>{s.locale === 'ar' ? 'العربية' : t('English')}</td>
                <td>{s.customer || <span className="muted">{t('Guest')}</span>}</td>
                <td className="muted">{s.date}</td>
                <td>
                  <div className="row-actions">
                    <button
                      type="button"
                      className="icon-btn"
                      title={t('Delete')}
                      aria-label={t('Delete') + ' — ' + s.email}
                      onClick={() => remove(s.id)}
                    >
                      <i className="bi bi-trash3"></i>
                    </button>
                  </div>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
        <Pager {...paged} summary />
      </div>
      <p className="hint">
        {t(
          'People who subscribed from the website footer. Export the list to send offers with any email tool (Mailchimp, Brevo…).',
        )}
      </p>
    </AdminPage>
  );
}
