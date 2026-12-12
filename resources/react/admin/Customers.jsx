import { useEffect, useState } from 'react';
import { AdminPage, EmptyRow, LoadingRow, useDebounced } from './parts.jsx';
import Pager, { usePaged } from '../components/Pager.jsx';
import Money from '../components/Money.jsx';
import { api, t, tc } from '../lib/api.js';
import { initials } from '../lib/format.js';
import { useToast } from '../context/ToastContext.jsx';

/** Everyone with an account: what they ordered and spent. A switch suspends an account (they are logged out everywhere). */
export default function Customers() {
  const toast = useToast();
  const [rows, setRows] = useState(null);
  const [search, setSearch] = useState('');
  const [role, setRole] = useState('');
  const query = useDebounced(search.trim());
  const paged = usePaged(rows, query + '|' + role);

  useEffect(() => {
    const q = new URLSearchParams();
    if (query) q.set('search', query);
    if (role) q.set('role', role);
    api('GET', '/api/admin/users?' + q)
      .then((res) => setRows(res.data))
      .catch((err) => toast.error(err));
  }, [query, role]);

  async function setActive(user, active) {
    // the switch moves at once; if the server refuses it goes back
    setRows((list) => list.map((u) => (u.id === user.id ? { ...u, status: active ? 'active' : 'suspended' } : u)));
    try {
      await api('PATCH', '/api/admin/users/' + user.id, { status: active ? 'active' : 'suspended' });
      toast(active ? t('Account activated') : t('Account suspended — they are logged out everywhere.'));
    } catch (err) {
      setRows((list) => list.map((u) => (u.id === user.id ? { ...u, status: user.status } : u)));
      toast.error(err);
    }
  }

  return (
    <AdminPage title={t('Customers')}>
      <div className="toolbar-a">
        <div className="search">
          <i className="bi bi-search"></i>
          <input
            className="input"
            type="search"
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            placeholder={t('Name, email or phone…')}
            aria-label={t('Name, email or phone…')}
          />
        </div>
        <select className="select" value={role} onChange={(e) => setRole(e.target.value)} aria-label={t('Everyone')}>
          <option value="">{t('Everyone')}</option>
          <option value="customer">{t('Customers')}</option>
          <option value="admin">{t('Admins')}</option>
        </select>
        <span className="spacer"></span>
        {rows && <span className="muted">{tc(':count person|:count people', rows.length)}</span>}
      </div>
      <div className="table-wrap">
        <table className="t">
          <thead>
            <tr>
              <th className="num">#</th>
              <th>{t('Customer')}</th>
              <th>{t('Phone')}</th>
              <th>{t('City')}</th>
              <th>{t('Orders')}</th>
              <th>{t('Spent')}</th>
              <th>{t('Last order')}</th>
              <th>{t('Joined')}</th>
              <th>{t('Account')}</th>
            </tr>
          </thead>
          <tbody>
            {!rows && <LoadingRow colSpan={9} />}
            {rows?.length === 0 && <EmptyRow colSpan={9} />}
            {paged.items?.map((u, i) => (
              <tr key={u.id}>
                <td className="num">{paged.from + i + 1}</td>
                <td>
                  <div className="cell-main">
                    <span className="avatar">{initials(u.name)}</span>
                    <div>
                      <b>
                        {u.name}
                        {u.role === 'admin' && (
                          <>
                            {' '}
                            <span className="badge">{t('Admin')}</span>
                          </>
                        )}
                        {u.google && (
                          <>
                            {' '}
                            <i className="bi bi-google muted" title="Google"></i>
                          </>
                        )}
                      </b>
                      <span>{u.email}</span>
                    </div>
                  </div>
                </td>
                <td dir="ltr" className="text-start">
                  {u.phone || '—'}
                </td>
                <td>{u.city ? t(u.city) : '—'}</td>
                <td>{u.orders}</td>
                <td className="price">
                  <Money value={u.spent} />
                </td>
                <td>{u.last_order || '—'}</td>
                <td className="muted">{u.joined}</td>
                <td>
                  {u.role !== 'admin' && (
                    <label className="toggle" title={t('Active account')}>
                      <input
                        type="checkbox"
                        aria-label={t('Active account') + ' — ' + u.name}
                        checked={u.status === 'active'}
                        onChange={(e) => setActive(u, e.target.checked)}
                      />
                    </label>
                  )}
                </td>
              </tr>
            ))}
          </tbody>
        </table>
        <Pager {...paged} summary />
      </div>
    </AdminPage>
  );
}
