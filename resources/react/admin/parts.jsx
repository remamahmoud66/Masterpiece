import { useEffect, useRef, useState } from 'react';
import { Link, useOutletContext } from 'react-router';
import { isArabic, t } from '../lib/api.js';

// The order's steps, in the words the team uses
export const STATUS_LABELS = {
  pending: 'Received', confirmed: 'Confirmed', preparing: 'Being prepared',
  out_for_delivery: 'Out for delivery', delivered: 'Delivered', cancelled: 'Cancelled',
};

// A coloured badge with the order's status (the colour comes from admin.css: .badge.pending …)
export function StatusBadge({ status }) {
  return <span className={'badge ' + status}>{t(STATUS_LABELS[status])}</span>;
}

// "Active" / "Hidden" pill in the tables
export function SwitchPill({ on, off = 'Hidden' }) {
  return <span className={'switch-pill' + (on ? '' : ' off')}>{on ? t('Active') : t(off)}</span>;
}

/**
 * Text typed in a search box, given to the page 300 ms after the last key
 * (so the server is asked once, not on every letter).
 */
export function useDebounced(value, delay = 300) {
  const [debounced, setDebounced] = useState(value);
  useEffect(() => {
    const timer = setTimeout(() => setDebounced(value), delay);
    return () => clearTimeout(timer);
  }, [value, delay]);
  return debounced;
}

const ICONS = { order: 'bi-receipt', delivery: 'bi-truck', stock: 'bi-exclamation-triangle' };

// The bell in the top bar: what the team should act on now (new orders, deliveries today, low stock)
function Bell() {
  const { notes } = useOutletContext();
  const [open, setOpen] = useState(false);
  const box = useRef(null);

  // a click anywhere else closes it
  useEffect(() => {
    if (!open) return;
    const close = (e) => { if (!box.current?.contains(e.target)) setOpen(false); };
    document.addEventListener('click', close);
    return () => document.removeEventListener('click', close);
  }, [open]);

  return (
    <div className={'dropdown bell' + (open ? ' open' : '')} ref={box}>
      <button type="button" className="icon-btn" aria-label={t('Notifications')} aria-expanded={open} onClick={() => setOpen(!open)}>
        <i className="bi bi-bell"></i>{notes.length > 0 && <span className="dot"></span>}
      </button>
      <div className="dropdown-menu notes">
        <div className="who"><strong>{t('Notifications')}</strong></div>
        {notes.length ? notes.map((n, i) => (
          <Link key={i} to={n.url.replace(window.location.origin, '')} onClick={() => setOpen(false)}>
            <i className={'bi ' + ICONS[n.type]}></i>{t(n.text)}
          </Link>
        )) : <p className="muted" style={{ padding: '10px 12px', margin: 0 }}>{t('All caught up.')}</p>}
      </div>
    </div>
  );
}

/**
 * The frame of one admin page: the top bar (title, the page's own buttons, the bell, language, "View store")
 * and the content under it.
 */
export function AdminPage({ title, actions, children }) {
  return (
    <div className="admin-main">
      <title>{title + ' · ' + t('Salla admin')}</title>
      <header className="topbar">
        <div>
          <div className="crumb">{t('Salla admin')}</div>
          <h1>{title}</h1>
        </div>
        <div className="actions">
          {actions}
          <Bell />
          <a className="lang-switch" href={'/language/' + (isArabic ? 'en' : 'ar')}>{isArabic ? 'EN' : 'ع'}</a>
          <a href="/" className="btn btn-ghost btn-sm view-store" aria-label={t('View store')}><i className="bi bi-shop"></i><span>{t('View store')}</span></a>
        </div>
      </header>
      <main className="content">{children}</main>
    </div>
  );
}

// A "nothing here" row across the whole table
export function EmptyRow({ colSpan, icon = 'bi-inbox', text = 'Nothing here yet' }) {
  return <tr><td colSpan={colSpan}><div className="empty"><i className={'bi ' + icon}></i><h3>{t(text)}</h3></div></td></tr>;
}

// A grey block while the rows load
export function LoadingRow({ colSpan }) {
  return <tr><td colSpan={colSpan}><div className="skeleton" style={{ minHeight: 120 }}></div></td></tr>;
}

// Admin tables show 20 rows a page (owner's rule for every list)
export const PER_PAGE = 20;

/**
 * Paging for a list that is already in the browser: the rows of this page, and the pager's props.
 * It goes back to page 1 when the list changes length (a search, a filter).
 */
export function usePaged(rows, perPage = PER_PAGE) {
  const [page, setPage] = useState(1);
  const total = rows?.length ?? 0;
  const last = Math.max(1, Math.ceil(total / perPage));
  useEffect(() => { setPage(1); }, [total]);
  const current = Math.min(page, last);
  const from = (current - 1) * perPage;
  return { pageRows: rows ? rows.slice(from, from + perPage) : null, from, pager: { page: current, last, total, onPage: setPage } };
}

/** 1 2 3 … 9 under a table, with previous / next. Hidden when everything fits on one page. */
export function Pager({ page, last, total, onPage }) {
  if (last <= 1) return null;
  const pages = [];
  for (let p = 1; p <= last; p++) {
    if (p === 1 || p === last || Math.abs(p - page) <= 1) pages.push(p);
    else if (pages[pages.length - 1] !== '…') pages.push('…');
  }
  return (
    <nav className="pager" aria-label={t('Pages')}>
      <span>{t('Page :a of :b', { a: page, b: last })}{total != null && <> · {total}</>}</span>
      <div className="pager-pages">
        <button type="button" className="icon-btn" aria-label={t('Previous')} disabled={page <= 1} onClick={() => onPage(page - 1)}><i className="bi bi-chevron-left"></i></button>
        {pages.map((p, i) => (p === '…'
          ? <span key={'gap' + i} className="pager-gap" aria-hidden="true">…</span>
          : <button key={p} type="button" className={'pager-num' + (p === page ? ' on' : '')} aria-current={p === page ? 'page' : undefined} onClick={() => onPage(p)}>{p}</button>))}
        <button type="button" className="icon-btn" aria-label={t('Next')} disabled={page >= last} onClick={() => onPage(page + 1)}><i className="bi bi-chevron-right"></i></button>
      </div>
    </nav>
  );
}
