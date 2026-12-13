// One small helper for every call to the Laravel JSON API.
// The browser sends the session cookie and the CSRF token, and Sanctum checks them.

export const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? ''; // also for the log-out forms

// Translate a sentence: Arabic comes from lang/ar.json (sent by Laravel in window.SALLA.i18n), English = the key itself.
export function t(text, replace) {
  let out = window.SALLA.i18n?.[text] || text;
  if (replace) {
    Object.keys(replace).forEach((key) => {
      out = out.replace(':' + key, replace[key]);
    });
  }
  return out;
}

/**
 * A sentence that changes with a number, the same rules as Laravel's trans_choice():
 * tc(':count piece|:count pieces', 3) → "3 pieces" · in Arabic "{1} قطعة واحدة|[2,10] :count قطع|[11,*] :count قطعة" → "3 قطع"
 */
export function tc(text, count, replace = {}) {
  const parts = (window.SALLA.i18n?.[text] || text).split('|');
  let chosen = null;
  for (const part of parts) {
    const exact = part.match(/^\s*\{(\d+)\}\s*([\s\S]*)$/); // {1} one exact number
    const range = part.match(/^\s*\[(\d+|\*),\s*(\d+|\*)\]\s*([\s\S]*)$/); // [2,10] or [11,*] a range
    if (exact && Number(exact[1]) === count) {
      chosen = exact[2];
      break;
    }
    if (range) {
      const low = range[1] === '*' ? -Infinity : Number(range[1]);
      const high = range[2] === '*' ? Infinity : Number(range[2]);
      if (count >= low && count <= high) {
        chosen = range[3];
        break;
      }
    }
  }
  // no numbers written in it: the first form is for one, the second for more
  if (chosen === null)
    chosen = parts[count === 1 || parts.length === 1 ? 0 : 1].replace(/^\s*(\{\d+\}|\[[^\]]*\])\s*/, '');
  let out = chosen.replace(':count', count);
  Object.keys(replace).forEach((key) => {
    out = out.replace(':' + key, replace[key]);
  });
  return out;
}
// Same format as PHP jod(): 21 · 2.50 · 2.25 · 1.125
export function jod(value) {
  let text = String(Number(Number(value || 0).toFixed(3)));
  if (text.includes('.') && text.split('.')[1].length < 2) text += '0';
  return text;
}

export const isArabic = window.SALLA.locale === 'ar';

// A list page's first data comes inside the page (App\Support\FirstData): read it to draw the page complete at once.
export function firstData(url) {
  return window.SALLA.preload?.[url];
}

/**
 * api('PUT', '/api/cart/basket', { basket_id: 3 })
 * body: a plain object (sent as JSON) or a FormData (for files).
 * On an error it throws an Error with .status and .errors (Laravel validation messages).
 */
export async function api(method, url, body) {
  // the first ask for that data is answered from the page; later ones (the list changed) go to the server
  if (method === 'GET' && window.SALLA.preload && url in window.SALLA.preload) {
    const data = window.SALLA.preload[url];
    delete window.SALLA.preload[url];
    return data;
  }

  const options = {
    method,
    credentials: 'same-origin',
    headers: {
      Accept: 'application/json',
      'X-CSRF-TOKEN': csrf,
      'X-Requested-With': 'XMLHttpRequest',
      'X-Locale': window.SALLA.locale, // the API answers in the language of the page
    },
  };

  if (body instanceof FormData) {
    options.body = body;
  } else if (body !== undefined) {
    options.headers['Content-Type'] = 'application/json';
    options.body = JSON.stringify(body);
  }

  const response = await fetch(url, options);
  let data = {};
  try {
    data = await response.json();
  } catch {
    // an empty body is fine
  }

  if (response.status === 401) {
    // a guest needs to log in; a page that already shows a signed-in user explains instead (no loop)
    if (!window.SALLA.user)
      window.location.href =
        window.SALLA.loginUrl + '?back=' + encodeURIComponent(window.location.pathname + window.location.search);
    const error = new Error(t('Your session ended. Please refresh the page or log in again.'));
    error.status = 401;
    throw error;
  }

  // the server's speed limit (too many logins, codes …): a calm sentence instead of "Too Many Attempts."
  if (response.status === 429) {
    const error = new Error(t('Too many tries in a short time. Wait a minute, then try again.'));
    error.status = 429;
    throw error;
  }

  if (!response.ok) {
    const error = new Error(data.message || t('Something went wrong. Please try again.'));
    error.status = response.status;
    error.errors = data.errors || {};
    throw error;
  }

  return data;
}

// The first message of an API error, for a toast.
export function errorMessage(error) {
  const first = error?.errors && Object.values(error.errors)[0];
  return first ? first[0] : error?.message || t('Something went wrong. Please try again.');
}

// Text made safe to put inside HTML or SVG built as a string (the card renderer does this).
export function esc(text) {
  return String(text ?? '')
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#39;');
}
