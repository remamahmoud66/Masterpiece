import { useEffect, useRef, useState } from 'react';
import { Link, useOutletContext } from 'react-router';
import { isArabic, t } from '../lib/api.js';
import Skeleton from '../components/Skeleton.jsx';

// The order's steps, in the words the team uses
export const STATUS_LABELS = {
  pending: 'Received',
  confirmed: 'Confirmed',
  preparing: 'Being prepared',
  out_for_delivery: 'Out for delivery',
  delivered: 'Delivered',
  cancelled: 'Cancelled',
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
    const close = (e) => {
      if (!box.current?.contains(e.target)) setOpen(false);
    };
    document.addEventListener('click', close);
    return () => document.removeEventListener('click', close);
  }, [open]);

  return (
    <div className={'dropdown bell' + (open ? ' open' : '')} ref={box}>
      <button
        type="button"
        className="icon-btn"
        aria-label={t('Notifications')}
        aria-expanded={open}
        onClick={() => setOpen(!open)}
      >
        <i className="bi bi-bell"></i>
        {notes.length > 0 && <span className="dot"></span>}
      </button>
      <div className="dropdown-menu notes">
        <div className="who">
          <strong>{t('Notifications')}</strong>
        </div>
        {notes.length ? (
          notes.map((n, i) => (
            <Link key={i} to={n.url.replace(window.location.origin, '')} onClick={() => setOpen(false)}>
              <i className={'bi ' + ICONS[n.type]}></i>
              {t(n.text)}
            </Link>
          ))
        ) : (
          <p className="muted bell-empty">{t('All caught up.')}</p>
        )}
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
          <a className="lang-switch" href={'/language/' + (isArabic ? 'en' : 'ar')}>
            {isArabic ? 'EN' : 'ع'}
          </a>
          <a href="/" className="btn btn-ghost btn-sm view-store" aria-label={t('View store')}>
            <i className="bi bi-shop"></i>
            <span>{t('View store')}</span>
          </a>
        </div>
      </header>
      <main className="content">{children}</main>
    </div>
  );
}

// A "nothing here" row across the whole table
export function EmptyRow({ colSpan, icon = 'bi-inbox', text = 'Nothing here yet' }) {
  return (
    <tr>
      <td colSpan={colSpan}>
        <div className="empty">
          <i className={'bi ' + icon}></i>
          <h3>{t(text)}</h3>
        </div>
      </td>
    </tr>
  );
}

// A grey block across the table while the rows load
export function LoadingRow({ colSpan }) {
  return (
    <tr>
      <td colSpan={colSpan}>
        <Skeleton minHeight={120} />
      </td>
    </tr>
  );
}

/** A row's name in the admin's language, and the other language's name to show under it. */
export function nameIn(row) {
  return (isArabic && row.name_ar) || row.name;
}

export function otherName(row) {
  return isArabic ? row.name : row.name_ar;
}

// The few codes whose English name is not the code itself
const CODE_NAMES = { idea: 'New idea', 'get-well': 'Get well soon', ramadan: 'Ramadan & Eid' };

/**
 * A stored code shown as a word: Arabic from lang/ar.json ("large" → "كبيرة"), English with a capital and spaces
 * ("large" → "Large", "out_for_delivery" → "Out for delivery", "get-well" → "Get well soon"), never the raw code.
 */
export function codeLabel(code) {
  if (!code) return '';
  if (isArabic) return t(code);
  const word = CODE_NAMES[code] ?? String(code).replace(/[-_]+/g, ' ');
  return word.charAt(0).toUpperCase() + word.slice(1);
}
