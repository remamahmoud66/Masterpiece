import { useEffect, useRef, useState } from 'react';
import { t } from '../lib/api.js';

export const PER_PAGE = 20; // every list, in the shop and in the admin, shows twenty at a time

/**
 * Splits a list into pages of `perPage`. The page goes back to the first whenever `resetKey` changes (a new search
 * or filter), and `goTo(index)` opens the page an item is on (for ?focus= links). Turning a page brings the top of
 * the list (`anchorRef`) back into view. `from` is the position of the page's first item (for numbered rows).
 */
export function usePaged(list, resetKey, perPage = PER_PAGE) {
  const [page, setPage] = useState(1);
  const anchorRef = useRef(null);
  const total = list?.length ?? 0;
  const pages = Math.max(1, Math.ceil(total / perPage));

  useEffect(() => {
    setPage(1);
  }, [resetKey]);
  useEffect(() => {
    if (page > pages) setPage(pages);
  }, [pages, page]);

  function turn(to) {
    setPage(to);
    const el = anchorRef.current;
    if (el) {
      const top = el.getBoundingClientRect().top + window.scrollY - 140;
      if (window.scrollY > top)
        window.scrollTo({
          top,
          behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
        });
    }
  }

  const goTo = (index) => {
    if (index >= 0) setPage(Math.floor(index / perPage) + 1);
  };
  const from = (page - 1) * perPage;
  const items = list ? list.slice(from, from + perPage) : list;
  return { items, from, page, pages, total, turn, goTo, anchorRef };
}

/** The page numbers to show: all of them up to seven, otherwise the first, the last and the ones around this page. */
export function pageNumbers(page, pages) {
  if (pages <= 7) return Array.from({ length: pages }, (_, i) => i + 1);
  const shown = [];
  for (let n = 1; n <= pages; n++) {
    if (n === 1 || n === pages || Math.abs(n - page) <= 1) shown.push(n);
    else if (shown[shown.length - 1] !== '…') shown.push('…');
  }
  return shown;
}

/**
 * The page numbers under a list: previous, 1 2 … 9, next. Nothing when everything fits on one page.
 * `summary` adds "Page 2 of 4 · 68" before them (the admin tables).
 */
export default function Pager({ page, pages, turn, total, summary = false }) {
  if (pages <= 1) return null;
  return (
    <nav className="pager" aria-label={t('Pages')}>
      {summary && (
        <span className="pager-summary">
          {t('Page :a of :b', { a: page, b: pages })}
          {total != null && <> · {total}</>}
        </span>
      )}
      <div className="pager-pages">
        <button
          type="button"
          className="pager-step"
          onClick={() => turn(page - 1)}
          disabled={page === 1}
          aria-label={t('Previous page')}
        >
          <i className="bi bi-arrow-left" aria-hidden="true"></i>
        </button>
        {pageNumbers(page, pages).map((n, i) =>
          n === '…' ? (
            <span key={'gap' + i} className="pager-gap" aria-hidden="true">
              …
            </span>
          ) : (
            <button
              key={n}
              type="button"
              className={'pager-num' + (n === page ? ' on' : '')}
              aria-current={n === page ? 'page' : undefined}
              onClick={() => turn(n)}
              aria-label={t('Page :n', { n })}
            >
              {n}
            </button>
          ),
        )}
        <button
          type="button"
          className="pager-step"
          onClick={() => turn(page + 1)}
          disabled={page === pages}
          aria-label={t('Next page')}
        >
          <i className="bi bi-arrow-right" aria-hidden="true"></i>
        </button>
      </div>
    </nav>
  );
}
