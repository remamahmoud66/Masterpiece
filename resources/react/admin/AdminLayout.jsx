import { Fragment, Suspense, useEffect, useState } from 'react';
import { NavLink, Outlet, useLocation } from 'react-router';
import Logo from '../components/Logo.jsx';
import { api, csrf, isArabic, t } from '../lib/api.js';
import { initials } from '../lib/format.js';
import { wrongShell } from '../lib/shell.js';
import { useToast } from '../context/ToastContext.jsx';
import Skeleton from '../components/Skeleton.jsx';

// The side menu: a title (a small grey label) or a link [label, address, icon, extra class]
const LINKS = [
  ['Overview'],
  ['Dashboard', '/admin', 'bi-grid-1x2'],
  ['Orders', '/admin/orders', 'bi-receipt'],
  ['AI insights', '/admin/insights', 'bi-stars', 'ai-link'],
  ['Catalogue'],
  ['Products', '/admin/products', 'bi-box-seam'],
  ['Baskets', '/admin/baskets', 'bi-basket'],
  ['Ready-made', '/admin/ready-made', 'bi-gift'],
  ['Greeting cards', '/admin/cards', 'bi-envelope-heart'],
  ['Categories', '/admin/categories', 'bi-tags'],
  ['People'],
  ['Customers', '/admin/customers', 'bi-people'],
  ['Subscribers', '/admin/subscribers', 'bi-envelope-paper'],
  ['Account'],
  ['Two-step sign-in', '/admin/security', 'bi-shield-lock'],
];

/**
 * The admin dashboard around every admin page: the side menu (with the number of new orders),
 * the signed-in admin and the log-out button. Laravel lets only admins reach /admin (middleware "admin").
 *
 * The pages get from useOutletContext():
 *   options        the lists the forms choose from (GET /api/admin/options)
 *   notes          the bell's notifications
 *   refreshPending call it after an order changes status, the menu's number follows
 */
export default function AdminLayout() {
  const location = useLocation();
  const toast = useToast();
  const [options, setOptions] = useState(null);
  const [notes, setNotes] = useState([]);
  const [pending, setPending] = useState(0);
  const [menuOpen, setMenuOpen] = useState(false); // phones: the menu folds into a bar at the top
  const user = window.SALLA.user;

  function refreshPending() {
    api('GET', '/api/admin/orders?status=pending')
      .then((res) => setPending(res.meta.total))
      .catch(() => {});
  }

  useEffect(() => {
    if (window.SALLA.flash) toast(window.SALLA.flash.message, window.SALLA.flash.type);
    api('GET', '/api/admin/options')
      .then(setOptions)
      .catch(() => {});
    api('GET', '/api/admin/notifications')
      .then((res) => setNotes(res.data))
      .catch(() => {});
    refreshPending();
  }, []);

  useEffect(() => {
    window.scrollTo(0, 0);
  }, [location.pathname]);

  // came from the shop inside the app: load the admin's own page (its styles)
  const reload = wrongShell('admin');
  useEffect(() => {
    if (reload) window.location.reload();
  }, [reload]);
  useEffect(() => {
    setMenuOpen(false);
  }, [location.pathname]);
  if (reload || !user) return null;

  const waiting = (
    <div className="admin-main">
      <main className="content">
        <Skeleton minHeight={320} />
      </main>
    </div>
  );

  return (
    <div className="admin-shell">
      <aside className={'side' + (menuOpen ? ' open' : '')}>
        <NavLink to="/admin" className="brand">
          <Logo />
          <span className="brand-text">
            <span className="wordmark">{isArabic ? 'سلة' : 'Salla'}</span>
            <em>{t('Admin')}</em>
          </span>
        </NavLink>
        <button
          type="button"
          className="icon-btn side-toggle"
          aria-expanded={menuOpen}
          aria-label={t('Menu')}
          onClick={() => setMenuOpen(!menuOpen)}
        >
          <i className={'bi ' + (menuOpen ? 'bi-x-lg' : 'bi-list')}></i>
        </button>

        {LINKS.map(([label, to, icon, extra]) =>
          to ? (
            <NavLink
              key={to}
              to={to}
              end
              className={({ isActive }) => ['nav-item', extra, isActive && 'active'].filter(Boolean).join(' ')}
            >
              <i className={'bi ' + icon}></i>
              {t(label)}
              {to === '/admin/orders' && pending > 0 && <span className="count">{pending}</span>}
            </NavLink>
          ) : (
            <div key={label} className="side-label">
              {t(label)}
            </div>
          ),
        )}

        <div className="side-foot">
          <span className="avatar">{initials(user.name)}</span>
          <div>
            <b>{user.name}</b>
            <span>{t('Administrator')}</span>
          </div>
          {/* a real form: Laravel ends the session and sends them to the shop */}
          <form method="POST" action="/logout">
            <input type="hidden" name="_token" value={csrf} />
            <button className="icon-btn" title={t('Log out')} aria-label={t('Log out')}>
              <i className="bi bi-box-arrow-right"></i>
            </button>
          </form>
        </div>
      </aside>

      {/* a new page (or the same page with other ?filters from a notification) starts fresh */}
      {/* while the page's code or the lists arrive, a grey block keeps its place (the menu stays) */}
      <Fragment key={location.pathname + location.search}>
        <Suspense fallback={waiting}>
          {options ? <Outlet context={{ options, notes, refreshPending }} /> : waiting}
        </Suspense>
      </Fragment>
    </div>
  );
}
