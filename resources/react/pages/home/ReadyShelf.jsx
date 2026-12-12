import { useEffect, useRef, useState } from 'react';
import { Link } from 'react-router';
import FlipCard from './FlipCard.jsx';
import { t } from '../../lib/api.js';

const SPEED = 26; // pixels per second: calm
const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;
const touch = matchMedia('(hover: none)').matches;

/**
 * Ready-made gifts on a straight shelf that glides slowly and loops without a gap.
 * It stops under the mouse and while a card has the keyboard focus; on phones a swipe moves it.
 * The gliding is written straight to the track's style once per frame (no re-render 60 times a second).
 */
export default function ReadyShelf({ sets }) {
  const shelfRef = useRef(null);
  const trackRef = useRef(null);
  const [paused, setPaused] = useState(reduceMotion);
  const [flipped, setFlipped] = useState(null); // the key of the card turned over on a phone
  const pausedRef = useRef(paused); // the frame loop reads the latest value without restarting
  useEffect(() => {
    pausedRef.current = paused;
  }, [paused]);

  // enough cards to cover a wide screen, then one full copy of them for the seamless loop
  const repeat = sets.length ? Math.max(1, Math.ceil((window.innerWidth * 1.2) / (300 * sets.length))) : 0;
  const row = Array.from({ length: repeat }, () => sets).flat();

  useEffect(() => {
    const shelf = shelfRef.current;
    const track = trackRef.current;
    if (!row.length) return;
    const rtl = document.documentElement.dir === 'rtl';
    let x = 0,
      last = performance.now(),
      hovering = false,
      focused = false,
      drag = null,
      frame = 0;
    const half = () => track.scrollWidth / 2;
    const wrap = () => {
      if (x <= -half()) x += half();
      if (x > 0) x -= half();
    };
    const paint = () => {
      track.style.transform = 'translate3d(' + (rtl ? -x : x).toFixed(1) + 'px,0,0)';
    };

    function tick(now) {
      const dt = Math.min(0.05, (now - last) / 1000);
      last = now;
      if (!hovering && !focused && !pausedRef.current && !drag) {
        x -= SPEED * dt;
        wrap();
        paint();
      }
      frame = requestAnimationFrame(tick);
    }

    const ctrl = new AbortController();
    const on = (el, type, fn, opts) => el.addEventListener(type, fn, { signal: ctrl.signal, ...opts });
    on(shelf, 'mouseenter', () => {
      hovering = true;
    });
    on(shelf, 'mouseleave', () => {
      hovering = false;
    });
    on(shelf, 'focusin', () => {
      focused = true;
    });
    on(shelf, 'focusout', () => {
      focused = shelf.contains(document.activeElement);
    });

    // swipe / drag (phones and trackpads); a real drag is never also a tap
    let moved = false;
    on(track, 'pointerdown', (e) => {
      if (e.pointerType !== 'mouse') {
        drag = { start: e.clientX, from: x };
        moved = false;
      }
    });
    on(window, 'pointermove', (e) => {
      if (!drag) return;
      const dx = (e.clientX - drag.start) * (rtl ? -1 : 1);
      if (Math.abs(dx) > 6) moved = true;
      x = drag.from + dx;
      wrap();
      paint();
    });
    on(window, 'pointerup', () => {
      drag = null;
      last = performance.now();
    });
    on(
      track,
      'click',
      (e) => {
        if (moved) {
          e.preventDefault();
          e.stopPropagation();
          moved = false;
        }
      },
      { capture: true },
    );
    on(window, 'resize', () => {
      wrap();
      paint();
    });

    paint();
    frame = requestAnimationFrame(tick);
    return () => {
      cancelAnimationFrame(frame);
      ctrl.abort();
    };
  }, [row.length]);

  // a tap turns a card on a phone (a mouse turns it on hover, in the CSS)
  function tap(key, e) {
    if (!touch || e.target.closest('a, button')) return;
    setFlipped(flipped === key ? null : key);
  }

  // no ready-made gifts in the shop yet: no shelf (a title over an empty strip says nothing)
  if (!sets.length) return null;

  return (
    <section className="section" id="ready-made">
      <div className="container">
        <div className="section-head reveal">
          <div>
            <span className="eyebrow">{t('Ready-made')}</span>
            <h2 className="title">
              {t('Already')} <span className="it">{t('composed')}</span> {t('for you')}
            </h2>
          </div>
          <div className="section-side">
            <p>
              {t(
                'Our favorite combinations, priced lower than buying each piece on its own. Order one as is, in a single click.',
              )}
            </p>
            <Link className="text-link" to="/ready-made">
              {t('View all ready-made')} <i className="bi bi-arrow-right"></i>
            </Link>
          </div>
        </div>
      </div>

      <div className="shelf" ref={shelfRef} aria-roledescription="carousel" aria-label={t('Ready-made gifts')}>
        <div className="shelf-track" ref={trackRef}>
          {[false, true].map((copy) =>
            row.map((set, i) => {
              const key = (copy ? 'b' : 'a') + i;
              return (
                <FlipCard
                  key={key}
                  set={set}
                  copy={copy || i >= sets.length}
                  flipped={flipped === key}
                  onFlip={() => setFlipped(flipped === key ? null : key)}
                  onClick={(e) => tap(key, e)}
                />
              );
            }),
          )}
        </div>
        <button
          type="button"
          className="shelf-pause"
          onClick={() => setPaused(!paused)}
          aria-label={t(paused ? 'Play' : 'Pause')}
        >
          <i className={'bi ' + (paused ? 'bi-play-fill' : 'bi-pause-fill')} aria-hidden="true"></i>
        </button>
      </div>
    </section>
  );
}
