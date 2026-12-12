import { useRef } from 'react';
import { t } from '../lib/api.js';

// The basket fills in front of you: every piece in the gift is drawn inside the basket.
// Pieces added since the last drawing drop in with a little bounce ("fresh"); on the first drawing they all arrive ("intro").

const SLOTS = [
  // [x %, y %] centre of each piece in the drawn basket: back row first
  [50, 40],
  [35, 43],
  [65, 43],
  [22, 48],
  [78, 48],
  [43, 50],
  [57, 50],
  [30, 55],
  [70, 55],
  [50, 57],
  [38, 61],
  [62, 61],
  [25, 63],
  [75, 63],
];
const PILE = [
  // [x %, y %, width %, rotation°] inside the real basket photo: back of the pile first
  [32, 30, 26, -8],
  [52, 31, 22, 6],
  [72, 33, 24, 10],
  [24, 38, 24, -10],
  [42, 39, 25, -3],
  [62, 40, 24, 8],
  [80, 40, 20, 12],
  [33, 43, 22, -6],
  [52, 44, 22, 4],
  [70, 44, 21, -5],
  [18, 44, 19, -9],
  [43, 46, 19, 6],
  [61, 46, 19, -4],
  [84, 44, 17, 9],
];

export default function BasketStage({ summary }) {
  const seen = useRef(null); // how many of each product were drawn last time

  // one token per piece (3 × juice = 3 tokens)
  const first = seen.current === null;
  const tokens = [];
  summary.items.forEach((item) => {
    for (let n = 0; n < item.quantity; n++) {
      tokens.push({
        key: item.id + '-' + n,
        src: item.image,
        cutout: item.cutout_soft ? null : item.cutout, // a soft cut-out inside wicker reads as a blob: use the round photo
        name: item.name,
        fresh: !first && n >= (seen.current[item.id] || 0),
      });
    }
  });
  seen.current = Object.fromEntries(summary.items.map((item) => [item.id, item.quantity]));

  const over = summary.count > summary.basket.max_items;
  const hint = !tokens.length && <span className="s-hint">{t('Add products — watch them land here')}</span>;

  // the real basket (a cut-out photo), drawn twice: whole behind, front wall on top, so the pieces sink in behind the rim
  if (summary.basket.cutout) {
    return (
      <div className={'s-real' + (over ? ' over' : '')} aria-hidden="true">
        <div className="sr-shadow"></div>
        <img className="sr-back" src={summary.basket.cutout} alt="" />
        {tokens.slice(0, PILE.length).map((tok, i) => {
          const [x, y, w, r] = PILE[i];
          const cls = (tok.fresh ? ' fresh' : first ? ' intro' : '') + (tok.cutout ? ' cut' : ' round');
          return (
            <img
              key={tok.key}
              className={'sr-piece' + cls}
              src={tok.cutout || tok.src}
              alt=""
              title={tok.name}
              style={{
                '--x': x + '%',
                '--y': y + '%',
                '--w': (tok.cutout ? w * 1.22 : w * 0.78) + '%',
                '--r': r + 'deg',
                animationDelay: (first ? i * 0.07 : 0) + 's',
              }}
            />
          );
        })}
        <img className="sr-front" src={summary.basket.cutout} alt="" />
        {tokens.length > PILE.length && <span className="s-more">+{tokens.length - PILE.length}</span>}
        {hint}
      </div>
    );
  }

  // no photo: a drawn wicker basket
  return (
    <div className={'s-stage' + (over ? ' over' : '')} aria-hidden="true">
      <svg className="s-back" viewBox="0 0 320 200">
        <path d="M62 112 C58 18 262 18 258 112" fill="none" stroke="#a7733f" strokeWidth="9" strokeLinecap="round" />
        <path
          d="M62 112 C58 18 262 18 258 112"
          fill="none"
          stroke="#d3a46c"
          strokeWidth="9"
          strokeDasharray="5 4"
          opacity=".7"
        />
        <ellipse cx="160" cy="112" rx="122" ry="24" fill="#6a4426" />
      </svg>
      <div className="s-tokens">
        {tokens.slice(0, SLOTS.length).map((tok, i) => (
          <img
            key={tok.key}
            className={'s-tok' + (tok.fresh ? ' fresh' : first ? ' intro' : '')}
            src={tok.src}
            alt=""
            title={tok.name}
            style={{
              left: SLOTS[i][0] - 8 + '%',
              top: SLOTS[i][1] - 13 + '%',
              zIndex: i + 1,
              animationDelay: (first ? i * 0.06 : 0) + 's',
            }}
          />
        ))}
      </div>
      <svg className="s-front" viewBox="0 0 320 200">
        <path
          d="M44 112 L64 186 Q66 194 76 194 L244 194 Q254 194 256 186 L276 112 A116 22 0 0 1 44 112Z"
          fill="url(#s-weave)"
        />
        <defs>
          <pattern id="s-weave" width="16" height="12" patternUnits="userSpaceOnUse">
            <rect width="16" height="12" fill="#c99760" />
            <rect width="8" height="6" fill="#b5834c" />
            <rect x="8" y="6" width="8" height="6" fill="#b5834c" />
          </pattern>
        </defs>
        <path d="M44 112 A116 22 0 0 0 276 112" fill="none" stroke="#a06b38" strokeWidth="9" strokeLinecap="round" />
        <path
          d="M44 112 A116 22 0 0 0 276 112"
          fill="none"
          stroke="#d6a86f"
          strokeWidth="9"
          strokeDasharray="6 4"
          opacity=".8"
        />
        <path d="M52 148 Q160 164 268 148 L265 162 Q160 178 55 162Z" fill="#b8532f" />
      </svg>
      {tokens.length > SLOTS.length && <span className="s-more">+{tokens.length - SLOTS.length}</span>}
      {hint}
    </div>
  );
}
