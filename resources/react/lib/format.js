// Small helpers for showing dates, times and names, shared by several pages.
import { isArabic } from './api.js';

// Dates in the visitor's language. Arabic with Western digits (2026), as everywhere on the site.
export const dateLocale = isArabic ? 'ar-u-nu-latn' : 'en-GB';

// "2026-12-04" → "4 Dec 2026" / "4 ديسمبر 2026" (a delivery day from the server); '' when there is none
const shortDay = new Intl.DateTimeFormat(dateLocale, { day: 'numeric', month: 'short', year: 'numeric' });
export function dayText(iso) {
  const day = iso ? new Date(iso + 'T00:00:00') : null;
  return day && !isNaN(day) ? shortDay.format(day) : '';
}

// "2026-12-06" for a date, in the visitor's own time zone (what the server expects for a delivery day)
export function isoDay(date) {
  return (
    date.getFullYear() +
    '-' +
    String(date.getMonth() + 1).padStart(2, '0') +
    '-' +
    String(date.getDate()).padStart(2, '0')
  );
}

// The next `count` days starting from "2026-12-06", as Date objects (the quick day buttons)
export function nextDays(first, count) {
  const start = new Date(first + 'T00:00:00');
  return Array.from({ length: count }, (_, i) => {
    const day = new Date(start);
    day.setDate(start.getDate() + i);
    return day;
  });
}

// 67 seconds → "1:07" (voice messages)
export function clock(seconds) {
  const s = Math.max(0, Math.floor(seconds || 0));
  return Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0');
}

// "Sara Haddad" → "SH" (same rule as User::initials() in PHP)
export function initials(name) {
  const parts = String(name || '')
    .trim()
    .split(/\s+/);
  return ((parts[0]?.[0] || '') + (parts[1]?.[0] || '')).toUpperCase() || '?';
}
