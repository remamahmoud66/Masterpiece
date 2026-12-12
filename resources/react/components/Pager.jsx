import { useEffect, useRef, useState } from 'react';
import { t } from '../lib/api.js';

export const PER_PAGE = 9;   // every list shows at most nine at a time (three rows of three)

/**
 * Splits a list into pages of nine (or `perPage`: eight on the four-column ready-made grid, two full rows). The page goes back to the first whenever `resetKey` changes (a new filter),
 * and `goTo(item)` opens the page an item is on (for ?focus= links). Turning a page brings the top of the list
 * (`anchorRef`) back into view.
 */
export function usePaged(list, resetKey, perPage = PER_PAGE) {
  const [page, setPage] = useState(1);
  const anchorRef = useRef(null);
  const pages = Math.max(1, Math.ceil((list?.length ?? 0) / perPage));

  useEffect(() => { setPage(1); }, [resetKey]);
  useEffect(() => { if (page > pages) setPage(pages); }, [pages, page]);

  function turn(to) {
    setPage(to);
    const el = anchorRef.current;
    if (el) {
      const top = el.getBoundingClientRect().top + window.scrollY - 140;
      if (window.scrollY > top) window.scrollTo({ top, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
    }
  }

  const goTo = (index) => { if (index >= 0) setPage(Math.floor(index / perPage) + 1); };
  const items = list ? list.slice((page - 1) * perPage, page * perPage) : list;
  return { items, page, pages, turn, goTo, anchorRef };
}

// The page numbers under a list: previous, 1 2 3, next. Nothing when everything fits on one page.
export default function Pager({ page, pages, turn }) {
  if (pages <= 1) return null;
  return (
    <nav className="pager" aria-label={t('Pages')}>
      <button type="button" className="pager-step" onClick={() => turn(page - 1)} disabled={page === 1} aria-label={t('Previous page')}>
        <i className="bi bi-arrow-left" aria-hidden="true"></i>
      </button>
      {Array.from({ length: pages }, (_, i) => i + 1).map((n) => (
        <button key={n} type="button" className={n === page ? 'on' : undefined} aria-current={n === page ? 'page' : undefined} onClick={() => turn(n)} aria-label={t('Page :n', { n })}>
          {n}
        </button>
      ))}
      <button type="button" className="pager-step" onClick={() => turn(page + 1)} disabled={page === pages} aria-label={t('Next page')}>
        <i className="bi bi-arrow-right" aria-hidden="true"></i>
      </button>
    </nav>
  );
}
