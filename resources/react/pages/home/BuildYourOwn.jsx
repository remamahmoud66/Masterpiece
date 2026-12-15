import { useEffect, useRef, useState } from 'react';
import { Link } from 'react-router';
import { isArabic, jod, t } from '../../lib/api.js';

/**
 * "Build your own": the categories stand around the owner's photo of a gingham-lined breakfast basket, each with an
 * arrow pointing at its own things in the basket. Hovering or opening a category lights those things (the croissants
 * for breakfast, the iced coffee, the juice, the cookie, the fruit box, the roses and the scarf) and softly dims the
 * rest. A click on a category opens its products (their photos load only then).
 */

// where each category's things sit in the photo (1448 × 1086 px): ellipses [cx, cy, rx, ry]
// (the line points at the first one: for breakfast that is the middle croissant)
const PHOTO = { w: 1448, h: 1086 };
const SPOTS = {
  breakfast: [
    [405, 205, 140, 105],
    [268, 345, 135, 95],
    [630, 140, 130, 110],
  ],
  coffee: [[757, 440, 138, 165]],
  drinks: [[550, 470, 95, 135]],
  sweets: [[515, 715, 150, 125]],
  fruits: [[825, 700, 160, 140]],
  accessories: [
    [985, 215, 235, 190],
    [1100, 590, 215, 215],
  ],
};
// a line that must land on one exact spot (the photo point it ends on) instead of the edge of the lit area
const AIM = { breakfast: [335, 185] };
const LEFT = ['breakfast', 'drinks', 'sweets']; // top to bottom, as their things sit in the photo
const RIGHT = ['accessories', 'coffee', 'fruits'];

export default function BuildYourOwn({ categories }) {
  const buildRef = useRef(null);
  const photoRef = useRef(null);
  const anchors = useRef([]); // the "+" of each category, where its arrow starts
  const [arrows, setArrows] = useState(null); // { width, height, paths: [{ d, end }] }
  const [open, setOpen] = useState(null); // the category whose products are showing
  const [opened, setOpened] = useState(new Set()); // categories opened once: their photos stay loaded
  const [hover, setHover] = useState(null);

  // the arrows are measured from the real positions on screen, again on every resize (none on narrow screens)
  useEffect(() => {
    function draw() {
      const build = buildRef.current;
      if (!build || window.innerWidth < 1000 || !categories.length) {
        setArrows(null);
        return;
      }
      const box = build.getBoundingClientRect();
      const pic = photoRef.current.getBoundingClientRect();
      const kx = pic.width / PHOTO.w,
        ky = pic.height / PHOTO.h;
      const paths = anchors.current.slice(0, categories.length).map((anchor, i) => {
        if (!anchor) return null;
        const a = anchor.getBoundingClientRect();
        const leftColumn = a.left + a.width / 2 < pic.left;
        const sx = (leftColumn ? a.right + 6 : a.left - 6) - box.left; // the edge of the "+" facing the basket
        const sy = a.top + a.height / 2 - box.top;
        // a soft curve to its own things: it leaves the "+" level, then bends gently down (or up) into them,
        // stopping on the edge of their lit area
        const [cx0, cy0, rx0, ry0] = SPOTS[categories[i]?.slug]?.[0] ?? [PHOTO.w / 2, PHOTO.h / 2, 120, 120];
        const cx = pic.left + cx0 * kx - box.left,
          cy = pic.top + cy0 * ky - box.top;
        const dx = sx - cx,
          dy = sy - cy;
        const k = 0.8 / Math.hypot(dx / (rx0 * kx), dy / (ry0 * ky));
        const aim = AIM[categories[i]?.slug];
        const ex = aim ? pic.left + aim[0] * kx - box.left : cx + dx * k;
        const ey = aim ? pic.top + aim[1] * ky - box.top : cy + dy * k;
        const run = ex - sx;
        const c1 = [sx + run * 0.55, sy]; // flat out of the "+"
        const c2 = [ex - run * 0.35, ey]; // and flat into the basket
        return { d: `M${sx} ${sy} C ${c1[0]} ${c1[1]}, ${c2[0]} ${c2[1]}, ${ex} ${ey}`, end: [ex, ey] };
      });
      setArrows({ width: box.width, height: box.height, paths });
    }
    // The lines follow whatever moves the "+" signs or the photo after the first drawing: the category font arriving
    // late, the photo loading, the columns reflowing. Measuring only once left them pointing at empty space on
    // some refreshes. One redraw per frame at most.
    let frame = 0;
    const redraw = () => {
      cancelAnimationFrame(frame);
      frame = requestAnimationFrame(draw);
    };
    draw();
    const watch = new ResizeObserver(redraw);
    [buildRef.current, photoRef.current, ...anchors.current].forEach((el) => el && watch.observe(el));
    buildRef.current?.querySelectorAll('.hotspot, .hotspot-btn, .hotspot-btn .name').forEach((el) => watch.observe(el));
    window.addEventListener('resize', redraw);
    window.addEventListener('load', redraw);
    document.fonts?.ready.then(redraw);
    document.fonts?.addEventListener('loadingdone', redraw);
    return () => {
      cancelAnimationFrame(frame);
      watch.disconnect();
      window.removeEventListener('resize', redraw);
      window.removeEventListener('load', redraw);
      document.fonts?.removeEventListener('loadingdone', redraw);
    };
  }, [categories]);

  // a click anywhere else closes the open category
  useEffect(() => {
    if (open === null) return;
    const close = (e) => {
      if (!e.target.closest('[data-hotspot]')) setOpen(null);
    };
    document.addEventListener('click', close);
    return () => document.removeEventListener('click', close);
  }, [open]);

  function toggle(i) {
    setOpened((set) => new Set(set).add(i));
    setOpen(open === i ? null : i);
  }

  // each category stands opposite its own things, so no two lines cross: breakfast, drinks and sweets on the left
  // (croissants, juice, cookie), accessories, coffee and fruits on the right (roses, iced coffee, fruit box). The
  // photo is not mirrored in Arabic, so the groups keep their physical sides there too.
  const pick = (slugs) => slugs.map((slug) => categories.find((c) => c.slug === slug)).filter(Boolean);
  const left = pick(LEFT),
    right = pick(RIGHT);
  categories.forEach((c) => {
    if (!LEFT.includes(c.slug) && !RIGHT.includes(c.slug)) (left.length <= right.length ? left : right).push(c);
  });
  const sides = isArabic ? [right, left] : [left, right];
  const lit = hover ?? open; // the category whose things are lit in the photo
  const litSpots = lit === null ? [] : (SPOTS[categories[lit]?.slug] ?? []);

  return (
    <section className="section">
      <div className="container">
        <div className="section-head reveal">
          <div>
            <span className="eyebrow">{t('Build your own')}</span>
            <h2 className="title">
              {t('Every layer,')} <span className="it">{t('your choice')}</span>
            </h2>
          </div>
          <p>{t('Open a category to see what goes inside. Click any product to jump straight to it.')}</p>
        </div>

        <div className="build" ref={buildRef}>
          <svg
            className="build-arrows"
            aria-hidden="true"
            viewBox={arrows ? `0 0 ${arrows.width} ${arrows.height}` : undefined}
          >
            {arrows && (
              <>
                <defs>
                  <marker
                    id="arrow-head"
                    viewBox="0 0 10 10"
                    refX="8"
                    refY="5"
                    markerWidth="7"
                    markerHeight="7"
                    orient="auto-start-reverse"
                  >
                    <path d="M0 0 L10 5 L0 10 z" fill="currentColor" />
                  </marker>
                </defs>
                {arrows.paths.map(
                  (p, i) =>
                    p && (
                      <g key={i}>
                        <path
                          d={p.d}
                          markerEnd="url(#arrow-head)"
                          className={hover === i ? 'on' : undefined}
                          style={{ color: hover === i ? '#b8532f' : '#111' }}
                        />
                        <circle cx={p.end[0]} cy={p.end[1]} r="4" className={hover === i ? 'on' : undefined} />
                      </g>
                    ),
                )}
              </>
            )}
          </svg>

          {sides.map((group, side) => (
            <div key={side} className={'build-col' + (side ? ' right' : '')} style={{ order: side ? 3 : 1 }}>
              {group.map((category) => {
                const i = categories.indexOf(category);
                return (
                  <div
                    key={category.slug}
                    className={'hotspot' + (open === i ? ' open' : '')}
                    data-hotspot
                    data-side={side ? 'right' : 'left'}
                    onMouseEnter={() => setHover(i)}
                    onMouseLeave={() => setHover(null)}
                  >
                    <button type="button" className="hotspot-btn" onClick={() => toggle(i)} aria-expanded={open === i}>
                      <span className="n">{String(i + 1).padStart(2, '0')}</span>
                      <span className="name">{category.name}</span>
                      <span
                        className="plus"
                        ref={(el) => {
                          anchors.current[i] = el;
                        }}
                      >
                        <i className="bi bi-plus"></i>
                      </span>
                    </button>
                    <p className="hotspot-meta">
                      {category.products
                        .slice(0, 3)
                        .map((p) => p.name)
                        .join(' · ')}
                    </p>
                    <div className="hotspot-pop">
                      {category.products.map((product) => (
                        <Link key={product.slug} to={'/products/' + product.slug}>
                          <img src={opened.has(i) ? product.image : undefined} alt="" width="36" height="45" />
                          {product.name}
                          <span>
                            {jod(product.price)} {t('JOD')}
                          </span>
                        </Link>
                      ))}
                      <Link className="all" to={'/products?category=' + category.slug}>
                        {t('See all :count', { count: category.count })}
                      </Link>
                    </div>
                  </div>
                );
              })}
            </div>
          ))}

          <figure
            className={'build-photo gingham' + (litSpots.length ? ' lit' : '')}
            ref={photoRef}
            style={{ order: 2 }}
          >
            <img
              src="/images/photos/hero/build-gingham-sm.jpg"
              srcSet="/images/photos/hero/build-gingham-sm.jpg 869w, /images/photos/hero/build-gingham.jpg 1448w"
              sizes="(max-width: 900px) 100vw, 560px"
              alt={t(
                'A wicker basket lined with red gingham: croissants, orange juice, an iced coffee, a cookie, a box of fruit, red roses and a scarf',
              )}
              width={PHOTO.w}
              height={PHOTO.h}
              loading="lazy"
              decoding="async"
            />
            {/* the light: the rest of the basket dims softly, the category's own things stay bright with a warm glow */}
            <svg className="build-light" viewBox={`0 0 ${PHOTO.w} ${PHOTO.h}`} aria-hidden="true">
              <defs>
                <filter id="build-soft" x="-30%" y="-30%" width="160%" height="160%">
                  <feGaussianBlur stdDeviation="22" />
                </filter>
                <radialGradient id="build-glow">
                  <stop offset="0" stopColor="#fff3dc" stopOpacity=".55" />
                  <stop offset=".7" stopColor="#ffe7bf" stopOpacity=".18" />
                  <stop offset="1" stopColor="#ffe7bf" stopOpacity="0" />
                </radialGradient>
                <mask id="build-mask" maskUnits="userSpaceOnUse" x="0" y="0" width={PHOTO.w} height={PHOTO.h}>
                  <ellipse cx="724" cy="560" rx="640" ry="540" fill="#fff" filter="url(#build-soft)" />
                  {litSpots.map(([cx, cy, rx, ry], k) => (
                    <ellipse key={k} cx={cx} cy={cy} rx={rx} ry={ry} fill="#000" filter="url(#build-soft)" />
                  ))}
                </mask>
              </defs>
              <rect className="build-dim" width={PHOTO.w} height={PHOTO.h} mask="url(#build-mask)" />
              {litSpots.map(([cx, cy, rx, ry], k) => (
                <ellipse
                  key={k}
                  className="build-glow"
                  cx={cx}
                  cy={cy}
                  rx={rx * 1.15}
                  ry={ry * 1.15}
                  fill="url(#build-glow)"
                />
              ))}
            </svg>
          </figure>
        </div>
        <div className="build-cta">
          <Link to="/baskets" className="btn">
            {t('Start building')} <i className="bi bi-arrow-right"></i>
          </Link>
        </div>
      </div>
    </section>
  );
}
