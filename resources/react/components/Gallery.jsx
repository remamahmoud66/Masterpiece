import { useState } from 'react';
import { Link } from 'react-router';
import { t } from '../lib/api.js';

// A grid photo is ~156px wide on a phone, up to 352px on a tablet. Catalogue photos have a 360px "-xs" twin
// beside the 600px "-sm" one: a 1x-2x phone takes the light one, a 3x phone or a wide screen the sharp one.
// (spa.blade.php preloads the first photo with the same two sizes.)
export const GRID_SIZES = '(max-width: 760px) 45vw, 360px';
export function gridSrcSet(src) {
  if (!/-sm\.webp(\?|$)/.test(src)) return undefined; // an upload: one size only
  return src.replace('-sm.webp', '-xs.webp') + ' 360w, ' + src + ' 600w';
}

/**
 * Photos with previous / next arrows and dots. Only the first photo loads with the page;
 * the others load when the card is pointed at or focused (wake), so long lists stay light.
 * Pointing at the card with a mouse turns it to its second photo (a soft cross-fade) and back when the mouse leaves;
 * on touch screens the arrows do it.
 * to: the photos open a page when clicked · children: anything laid on the photo (a "Save 3 JOD" tag).
 * first: one of the first cards on the page, seen without scrolling: its photo loads at once and first, not lazily.
 */
export default function Gallery({ images, alt, awake = false, to, first = false, children }) {
  const list = images?.length ? images : ['/images/placeholder.svg'];
  const [index, setIndex] = useState(0);
  const [woken, setWoken] = useState(false);
  const [peek, setPeek] = useState(false); // the mouse is over the card: show the second photo
  const [second, setSecond] = useState(false); // the second photo has loaded (no blank flash while it comes)
  const loadAll = awake || woken;
  const Box = to ? Link : 'div'; // a link to its page, or just photos

  function step(e, by) {
    e.preventDefault();
    e.stopPropagation();
    setWoken(true);
    setPeek(false);
    setIndex((shown + by + list.length) % list.length);
  }

  const shown = peek && second && index === 0 && list.length > 1 ? 1 : index;

  return (
    <Box
      className="gallery"
      to={to}
      aria-label={to ? alt : undefined}
      onPointerEnter={(e) => {
        setWoken(true);
        if (e.pointerType === 'mouse') setPeek(true);
      }}
      onPointerLeave={() => setPeek(false)}
      onFocus={() => setWoken(true)}
    >
      {list.map((src, i) => (
        <img
          key={src + i}
          src={i === 0 || loadAll ? src : undefined}
          srcSet={i === 0 || loadAll ? gridSrcSet(src) : undefined}
          sizes={gridSrcSet(src) ? GRID_SIZES : undefined}
          alt={alt}
          loading={first && i === 0 ? 'eager' : 'lazy'}
          fetchPriority={first && i === 0 ? 'high' : undefined}
          className={i === shown ? 'on' : undefined}
          onLoad={i === 1 ? () => setSecond(true) : undefined}
        />
      ))}
      {list.length > 1 && (
        <>
          <button
            type="button"
            className="arrow prev"
            onClick={(e) => step(e, -1)}
            aria-label={t('Previous photo') + (alt ? ' — ' + alt : '')}
          >
            <i className="bi bi-chevron-left"></i>
          </button>
          <button
            type="button"
            className="arrow next"
            onClick={(e) => step(e, 1)}
            aria-label={t('Next photo') + (alt ? ' — ' + alt : '')}
          >
            <i className="bi bi-chevron-right"></i>
          </button>
          <div className="dots">
            {list.map((_, i) => (
              <span key={i} className={i === shown ? 'on' : undefined}></span>
            ))}
          </div>
        </>
      )}
      {children}
    </Box>
  );
}
