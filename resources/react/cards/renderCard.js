/*
 * Salla greeting cards — drawn as animated SVG.
 * Used on the cards page (AI designer), the order page and the public QR page,
 * so the recipient sees exactly what the sender designed — including the motion.
 *
 * renderCard(design, message, sender) -> "<svg>…</svg>"  (drawn on the page by components/CardArt.jsx)
 *   design = { paper, ink, accent, motif, layout, pattern, border, font, headline }
 *   motif   : balloons | cake | hearts | flowers | lanterns | moon | stars | confetti | leaves | coffee | sun | gift | waves
 *             | plane | car | graduation | baby | rings | music | home | football
 *   layout  : classic | arch | corner | frame
 *   pattern : none | dots | grain | stripes
 */
import { esc } from '../lib/api.js';

const FONTS = {
  serif: "'Cormorant Garamond', 'Noto Naskh Arabic', Georgia, serif",
  script: "Caveat, 'Aref Ruqaa', cursive",
  sans: "Manrope, 'Tajawal', sans-serif",
};

// ---------- colour helpers ----------
function hex(c) {
  c = String(c || '#000').replace('#', '');
  return [0, 2, 4].map(function (i) {
    return parseInt(c.substr(i, 2), 16) || 0;
  });
}
function mix(a, b, t) {
  const x = hex(a),
    y = hex(b);
  return (
    '#' +
    x
      .map(function (v, i) {
        return Math.round(v + (y[i] - v) * t)
          .toString(16)
          .padStart(2, '0');
      })
      .join('')
  );
}
function dark(c) {
  const [r, g, b] = hex(c);
  return (r * 299 + g * 587 + b * 114) / 1000 < 110;
}

// ---------- animation styles (scoped to .sc) ----------
const STYLE =
  '<style>' +
  // only what moves turns around its own box: on every element, it also shifted the placed (rotated, scaled) groups
  '.sc [class^="sc-"]{transform-box:fill-box}' +
  '.sc-float{animation:scFloat 4.5s ease-in-out infinite}' +
  '.sc-sway{transform-origin:50% 100%;animation:scSway 5s ease-in-out infinite}' +
  '.sc-swing{transform-origin:50% 0%;animation:scSwing 3.6s ease-in-out infinite}' +
  '.sc-twinkle{transform-origin:center;animation:scTw 2.6s ease-in-out infinite}' +
  '.sc-flicker{transform-origin:50% 100%;animation:scFl .7s ease-in-out infinite alternate}' +
  '.sc-rise{animation:scRise 5.5s linear infinite;opacity:0}' +
  '.sc-fall{animation:scFall 7s linear infinite}' +
  '.sc-steam{animation:scSteam 3.2s ease-in-out infinite;opacity:0}' +
  '.sc-spin{transform-origin:center;animation:scSpin 36s linear infinite}' +
  '.sc-drift{animation:scDrift 9s ease-in-out infinite alternate}' +
  '.sc-bounce{transform-origin:50% 100%;animation:scBounce 2.4s ease-in-out infinite}' +
  '.sc-wave{animation:scWave 7s linear infinite}' +
  '.sc-beat{transform-origin:center;animation:scBeat 1.6s ease-in-out infinite}' +
  '.sc-in{animation:scIn 1.2s cubic-bezier(.2,.7,.2,1) both}' +
  '.sc-fly{animation:scFly 4s ease-in-out infinite}' +
  '.sc-dash{animation:scDash 1.4s linear infinite}' +
  '.sc-idle{animation:scIdle .5s ease-in-out infinite}' +
  '.sc-glowpulse{animation:scGlow 3.2s ease-in-out infinite}' +
  '@keyframes scFly{0%,100%{transform:translate(0,0) rotate(0)}50%{transform:translate(6px,-14px) rotate(-3deg)}}' +
  '@keyframes scDash{to{stroke-dashoffset:-28}}' +
  '@keyframes scIdle{50%{transform:translateY(-2.5px)}}' +
  '@keyframes scGlow{50%{opacity:.6}}' +
  '@keyframes scFloat{50%{transform:translateY(-12px)}}' +
  '@keyframes scSway{0%,100%{transform:rotate(-3deg)}50%{transform:rotate(3deg)}}' +
  '@keyframes scSwing{0%,100%{transform:rotate(-6deg)}50%{transform:rotate(6deg)}}' +
  '@keyframes scTw{0%,100%{opacity:.25;transform:scale(.7)}50%{opacity:1;transform:scale(1)}}' +
  '@keyframes scFl{from{transform:scaleY(.82) scaleX(1.05)}to{transform:scaleY(1.12) scaleX(.92)}}' +
  '@keyframes scRise{0%{opacity:0;transform:translateY(0) scale(.6)}15%{opacity:1}100%{opacity:0;transform:translateY(-170px) scale(1.1)}}' +
  '@keyframes scFall{0%{transform:translateY(-80px) rotate(0)}100%{transform:translateY(720px) rotate(540deg)}}' +
  '@keyframes scSteam{0%{opacity:0;transform:translateY(0)}35%{opacity:.85}100%{opacity:0;transform:translateY(-38px)}}' +
  '@keyframes scSpin{to{transform:rotate(360deg)}}' +
  '@keyframes scDrift{from{transform:translateX(-18px)}to{transform:translateX(18px)}}' +
  '@keyframes scBounce{0%,100%{transform:translateY(0)}45%{transform:translateY(-14px) rotate(-3deg)}60%{transform:translateY(0)}}' +
  '@keyframes scWave{from{transform:translateX(0)}to{transform:translateX(-200px)}}' +
  '@keyframes scBeat{0%,100%{transform:scale(1)}15%{transform:scale(1.08)}30%{transform:scale(1)}45%{transform:scale(1.06)}}' +
  '@keyframes scIn{from{opacity:0;transform:translateY(10px)}}' +
  '@media (prefers-reduced-motion:reduce){.sc *{animation:none!important;opacity:1!important}}' +
  '</style>';

function d(delay) {
  return ' style="animation-delay:' + delay + 's"';
}
const heartPath = 'M0 14 C-28 -6 -18 -34 0 -18 C18 -34 28 -6 0 14Z';
// The place is on the outer group: the animation sets its own transform and would drop one on the star itself.
function star4(x, y, r, color, delay) {
  return (
    '<g transform="translate(' +
    x +
    ' ' +
    y +
    ')"><path class="sc-twinkle"' +
    d(delay) +
    ' d="M0 ' +
    -r +
    ' Q' +
    r * 0.18 +
    ' ' +
    -r * 0.18 +
    ' ' +
    r +
    ' 0 Q' +
    r * 0.18 +
    ' ' +
    r * 0.18 +
    ' 0 ' +
    r +
    ' Q' +
    -r * 0.18 +
    ' ' +
    r * 0.18 +
    ' ' +
    -r +
    ' 0 Q' +
    -r * 0.18 +
    ' ' +
    -r * 0.18 +
    ' 0 ' +
    -r +
    'Z" fill="' +
    color +
    '"/></g>'
  );
}

function cloud(x, y, s, delay, col) {
  return (
    '<g class="sc-drift"' +
    d(delay) +
    '><g transform="translate(' +
    x +
    ' ' +
    y +
    ') scale(' +
    s +
    ')"><path d="M-50 20 C-70 20 -70 -6 -48 -6 C-46 -30 -10 -34 -2 -12 C6 -30 40 -26 40 -4 C62 -4 62 20 40 20Z" fill="' +
    (col || '#fff') +
    '" opacity=".95"/></g></g>'
  );
}

// ---------- illustrations (drawn around 0,0, roughly 320 x 220) ----------
const ART = {
  balloons: function (c) {
    const cols = [c.accent, mix(c.accent, '#ffffff', 0.45), mix(c.accent, c.ink, 0.35), mix(c.accent, '#f2c14e', 0.55)];
    const spots = [
      [-95, -40, 0],
      [-20, -70, 0.7],
      [60, -45, 1.4],
      [125, -15, 2.1],
    ];
    return (
      spots
        .map(function (p, i) {
          const col = cols[i];
          return (
            '<g class="sc-float"' +
            d(p[2]) +
            '><g transform="translate(' +
            p[0] +
            ' ' +
            p[1] +
            ')">' +
            '<path d="M2 52 C 14 80, -14 96, 6 126" stroke="' +
            c.ink +
            '" stroke-opacity=".45" stroke-width="1.4" fill="none"/>' +
            '<ellipse rx="32" ry="40" fill="' +
            col +
            '"/>' +
            '<ellipse cx="-11" cy="-14" rx="9" ry="14" fill="#fff" opacity=".35" transform="rotate(-20 -11 -14)"/>' +
            '<path d="M-5 39 L5 39 L0 46 Z" fill="' +
            col +
            '"/></g></g>'
          );
        })
        .join('') +
      star4(-150, -80, 9, c.accent, 0.3) +
      star4(170, -70, 7, c.accent, 1.1)
    );
  },
  cake: function (c) {
    const icing = mix(c.accent, '#ffffff', 0.55);
    let candles = '';
    [-38, 0, 38].forEach(function (x, i) {
      candles +=
        '<rect x="' +
        (x - 4) +
        '" y="-102" width="8" height="34" rx="2" fill="' +
        (i === 1 ? c.accent : mix(c.accent, '#fff', 0.3)) +
        '"/>' +
        '<path d="M' +
        (x - 4) +
        ' -96 l8 -5 M' +
        (x - 4) +
        ' -86 l8 -5 M' +
        (x - 4) +
        ' -76 l8 -5" stroke="#fff" stroke-opacity=".6" stroke-width="1.5"/>' +
        '<g class="sc-flicker"' +
        d(i * 0.23) +
        '><path d="M' +
        x +
        ' -128 C' +
        (x + 9) +
        ' -116 ' +
        (x + 7) +
        ' -104 ' +
        x +
        ' -102 C' +
        (x - 7) +
        ' -104 ' +
        (x - 9) +
        ' -116 ' +
        x +
        ' -128Z" fill="#f4b740"/>' +
        '<path d="M' +
        x +
        ' -118 C' +
        (x + 4) +
        ' -112 ' +
        (x + 3) +
        ' -106 ' +
        x +
        ' -105 C' +
        (x - 3) +
        ' -106 ' +
        (x - 4) +
        ' -112 ' +
        x +
        ' -118Z" fill="#fff4cc"/></g>';
    });
    let sprinkles = '';
    for (let i = 0; i < 14; i++) {
      sprinkles +=
        '<rect x="' +
        (-90 + i * 13) +
        '" y="' +
        (-8 + (i % 3) * 14) +
        '" width="7" height="2.5" rx="1.2" fill="' +
        [c.accent, '#f4b740', c.ink][i % 3] +
        '" transform="rotate(' +
        ((i * 37) % 180) +
        ' ' +
        (-87 + i * 13) +
        ' ' +
        (-7 + (i % 3) * 14) +
        ')" opacity=".8"/>';
    }
    return (
      '<ellipse cx="0" cy="86" rx="150" ry="16" fill="' +
      c.ink +
      '" opacity=".12"/>' +
      '<rect x="-115" y="-6" width="230" height="86" rx="10" fill="' +
      mix(c.accent, c.ink, 0.25) +
      '"/>' +
      '<path d="M-115 2 h230 v18 c-14 0-14 18-28 18 s-14-18-28-18 -14 22-29 22 -14-22-29-22 -14 16-28 16 -14-16-29-16 -14 20-29 20 -14-20-29-20Z" fill="' +
      icing +
      '"/>' +
      '<rect x="-80" y="-68" width="160" height="66" rx="9" fill="' +
      c.accent +
      '"/>' +
      '<path d="M-80 -62 h160 v14 c-12 0-12 14-24 14 s-12-14-24-14 -12 18-25 18 -12-18-25-18 -12 12-24 12 -12-12-24-12 -14 14-14 14Z" fill="' +
      icing +
      '"/>' +
      sprinkles +
      candles +
      star4(-160, -60, 10, c.accent, 0) +
      star4(160, -90, 8, c.accent, 0.9) +
      star4(150, 30, 6, c.accent, 1.6)
    );
  },
  hearts: function (c) {
    let small = '';
    [
      [-120, 40, 0.6, 0],
      [-60, 60, 0.45, 1.2],
      [80, 50, 0.55, 2.1],
      [130, 20, 0.4, 3],
      [10, 70, 0.5, 3.8],
    ].forEach(function (h) {
      small +=
        '<g transform="translate(' +
        h[0] +
        ' ' +
        h[1] +
        ')"><g class="sc-rise"' +
        d(h[3]) +
        '><path d="' +
        heartPath +
        '" fill="' +
        mix(c.accent, '#fff', 0.3) +
        '" transform="scale(' +
        h[2] +
        ')"/></g></g>';
    });
    return (
      small +
      '<g class="sc-beat"><path d="' +
      heartPath +
      '" transform="scale(3.6)" fill="' +
      c.accent +
      '"/>' +
      '<path d="M-38 -48 C-56 -40 -60 -16 -44 2" stroke="#fff" stroke-opacity=".45" stroke-width="7" fill="none" stroke-linecap="round"/></g>'
    );
  },
  flowers: function (c) {
    function flower(x, y, r, col, delay) {
      let petals = '';
      for (let i = 0; i < 8; i++)
        petals +=
          '<ellipse cx="0" cy="' +
          -r * 0.62 +
          '" rx="' +
          r * 0.32 +
          '" ry="' +
          r * 0.62 +
          '" fill="' +
          col +
          '" transform="rotate(' +
          i * 45 +
          ')"/>';
      return (
        '<g transform="translate(' +
        x +
        ' ' +
        y +
        ')"><g class="sc-twinkle" style="animation-duration:6s;animation-delay:' +
        delay +
        's">' +
        petals +
        '<circle r="' +
        r * 0.3 +
        '" fill="#f4c25b"/><circle r="' +
        r * 0.14 +
        '" fill="' +
        c.ink +
        '" opacity=".35"/></g></g>'
      );
    }
    const cols = [c.accent, mix(c.accent, '#fff', 0.45), mix(c.accent, '#f2c14e', 0.4)];
    return (
      '<g class="sc-sway">' +
      '<path d="M0 110 C -6 40 -40 -10 -70 -40 M0 110 C 4 30 10 -20 0 -70 M0 110 C 10 40 50 -10 78 -38 M0 110 C -4 50 -90 10 -110 -5 M0 110 C 6 50 90 20 115 0" stroke="#5f7a4f" stroke-width="3" fill="none"/>' +
      '<path d="M-36 40 C-70 20 -80 0 -76 -6 C-56 -2 -40 16 -36 40Z M40 36 C72 18 84 0 80 -6 C58 -2 44 14 40 36Z M-14 70 C-44 60 -54 44 -52 38 C-34 42 -18 54 -14 70Z" fill="#7d9a6c"/>' +
      flower(-70, -44, 30, cols[0], 0) +
      flower(0, -76, 34, cols[1], 0.8) +
      flower(78, -42, 30, cols[2], 1.6) +
      flower(-112, -6, 22, cols[1], 2.4) +
      flower(116, 0, 22, cols[0], 3.2) +
      '<path d="M-58 100 L58 100 L32 150 L-32 150Z" fill="' +
      mix(c.accent, '#e8d7c1', 0.75) +
      '"/>' +
      '<path d="M-58 100 L58 100" stroke="' +
      c.accent +
      '" stroke-width="3"/>' +
      '<path d="M0 112 c-18 -14 -32 -2 -16 6 c8 4 16 0 16 -6 c0 6 8 10 16 6 c16 -8 2 -20 -16 -6" fill="' +
      c.accent +
      '"/></g>'
    );
  },
  lanterns: function (c) {
    const gold = mix(c.accent, '#f2c14e', 0.5);
    function lantern(x, len, s, delay) {
      return (
        '<g transform="translate(' +
        x +
        ' -150)"><g class="sc-swing"' +
        d(delay) +
        '>' +
        '<line x1="0" y1="0" x2="0" y2="' +
        len +
        '" stroke="' +
        gold +
        '" stroke-width="1.5"/>' +
        '<g transform="translate(0 ' +
        len +
        ') scale(' +
        s +
        ')">' +
        '<circle cx="0" cy="-4" r="6" fill="none" stroke="' +
        gold +
        '" stroke-width="2"/>' +
        '<path d="M-18 2 L18 2 L12 14 L-12 14Z" fill="' +
        gold +
        '"/>' +
        '<path d="M-22 14 L22 14 L26 70 L-26 70Z" fill="' +
        c.accent +
        '"/>' +
        '<path d="M-14 22 L14 22 L16 62 L-16 62Z" fill="#ffe7a3" opacity=".85" class="sc-twinkle" style="animation-duration:3s"/>' +
        '<path d="M0 22 V62 M-15 42 H15" stroke="' +
        gold +
        '" stroke-width="2"/>' +
        '<path d="M-26 70 L26 70 L16 82 L-16 82Z" fill="' +
        gold +
        '"/>' +
        '<path d="M0 82 L0 96" stroke="' +
        gold +
        '" stroke-width="2"/><circle cx="0" cy="98" r="3" fill="' +
        gold +
        '"/></g></g></g>'
      );
    }
    return (
      lantern(-120, 60, 0.95, 0) +
      lantern(-40, 110, 1.15, 0.7) +
      lantern(130, 80, 1, 1.3) +
      '<g transform="translate(60 -70)"><path d="M28 -34 A40 40 0 1 0 28 34 A31 31 0 1 1 28 -34Z" fill="' +
      gold +
      '"/></g>' +
      star4(-170, -40, 8, gold, 0) +
      star4(20, -110, 6, gold, 0.8) +
      star4(170, -20, 9, gold, 1.5) +
      star4(100, 40, 5, gold, 2.1)
    );
  },
  stars: function (c) {
    const gold = mix(c.accent, '#f2c14e', 0.4);
    return (
      '<g class="sc-spin" style="animation-duration:60s">' +
      star4(0, -10, 70, gold, 0) +
      '</g>' +
      star4(-120, -50, 22, c.accent, 0.4) +
      star4(130, -60, 26, gold, 1) +
      star4(-90, 50, 14, gold, 1.6) +
      star4(110, 50, 16, c.accent, 2.2) +
      star4(-170, 0, 8, gold, 0.8) +
      star4(175, 5, 9, gold, 1.9) +
      star4(0, 80, 9, c.accent, 2.6)
    );
  },
  confetti: function (c) {
    const cols = [c.accent, mix(c.accent, '#fff', 0.45), '#f4b740', mix(c.accent, c.ink, 0.4)];
    let out = '<g class="sc-confetti">';
    for (let i = 0; i < 46; i++) {
      const x = -380 + ((i * 173) % 760),
        delay = (i * 0.37) % 7,
        w = 6 + (i % 3) * 3;
      out +=
        '<g transform="translate(' +
        x +
        ' -330)"><rect class="sc-fall"' +
        d(-delay) +
        ' width="' +
        w +
        '" height="' +
        w * 1.8 +
        '" rx="1.5" fill="' +
        cols[i % 4] +
        '" opacity=".75"/></g>';
    }
    out += '</g>';
    return (
      out +
      '<path d="M-150 -60 c40 30 80 -30 120 0 s80 -30 120 0 s80 -30 110 0" stroke="' +
      c.accent +
      '" stroke-width="3" fill="none" stroke-linecap="round" class="sc-float"/>' +
      star4(0, -100, 26, mix(c.accent, '#f2c14e', 0.5), 0)
    );
  },
  leaves: function (c) {
    function branch(flip, delay) {
      let leaves = '';
      for (let i = 0; i < 7; i++) {
        const t = i / 6,
          x = 10 + t * 150,
          y = -t * 120 + Math.sin(t * 3) * 10,
          side = i % 2 ? 1 : -1;
        leaves +=
          '<ellipse cx="' +
          (x + side * 14) +
          '" cy="' +
          (y + side * 6) +
          '" rx="15" ry="11" fill="' +
          (i % 2 ? '#8aa88a' : '#6f8f72') +
          '" transform="rotate(' +
          side * 30 +
          ' ' +
          (x + side * 14) +
          ' ' +
          (y + side * 6) +
          ')"/>';
      }
      return (
        '<g transform="scale(' +
        flip +
        ' 1)"><g class="sc-sway"' +
        d(delay) +
        '><path d="M0 0 C 50 -10 100 -60 160 -120" stroke="#5f7a4f" stroke-width="3" fill="none"/>' +
        leaves +
        '</g></g>'
      );
    }
    return (
      '<g transform="translate(0 70)">' +
      branch(1, 0) +
      branch(-1, 1.2) +
      '</g>' +
      '<circle cx="0" cy="40" r="10" fill="' +
      c.accent +
      '" class="sc-twinkle"/>' +
      star4(0, -60, 10, c.accent, 0.6)
    );
  },
  coffee: function (c) {
    let steam = '';
    [-22, 0, 22].forEach(function (x, i) {
      steam +=
        '<path class="sc-steam"' +
        d(i * 0.9) +
        ' d="M' +
        x +
        ' -40 c-12 -14 12 -22 0 -36 c-12 -14 12 -22 0 -36" stroke="' +
        c.ink +
        '" stroke-opacity=".45" stroke-width="3" fill="none" stroke-linecap="round"/>';
    });
    let beans = '';
    [
      [-130, 60, 20],
      [-104, 78, -30],
      [120, 66, 40],
      [146, 52, -10],
    ].forEach(function (b) {
      beans +=
        '<g transform="translate(' +
        b[0] +
        ' ' +
        b[1] +
        ') rotate(' +
        b[2] +
        ')"><ellipse rx="13" ry="9" fill="#6b4630"/><path d="M-10 0 C-3 -4 3 4 10 0" stroke="#3b2418" stroke-width="2" fill="none"/></g>';
    });
    return (
      steam +
      '<ellipse cx="0" cy="78" rx="130" ry="18" fill="' +
      mix(c.accent, '#fff', 0.55) +
      '"/>' +
      '<path d="M-80 -30 H80 L66 60 Q62 78 44 78 H-44 Q-62 78 -66 60Z" fill="' +
      c.accent +
      '"/>' +
      '<path d="M80 -6 C122 -6 122 46 72 46" stroke="' +
      c.accent +
      '" stroke-width="12" fill="none"/>' +
      '<ellipse cx="0" cy="-30" rx="80" ry="15" fill="' +
      mix(c.accent, c.ink, 0.45) +
      '"/>' +
      '<ellipse cx="0" cy="-30" rx="68" ry="10" fill="#c9905f"/>' +
      '<path d="M0 -24 C-14 -34 -22 -26 -12 -22 C-6 -20 0 -24 0 -24 C0 -24 6 -20 12 -22 C22 -26 14 -34 0 -24Z" fill="#f6e3cc"/>' +
      beans
    );
  },
  sun: function (c) {
    const gold = mix(c.accent, '#f2c14e', 0.55);
    let rays = '';
    for (let i = 0; i < 16; i++)
      rays +=
        '<rect x="-3" y="-118" width="6" height="' +
        (i % 2 ? 22 : 34) +
        '" rx="3" fill="' +
        gold +
        '" transform="rotate(' +
        i * 22.5 +
        ')"/>';
    function cloud(x, y, s, delay) {
      return (
        '<g class="sc-drift"' +
        d(delay) +
        '><g transform="translate(' +
        x +
        ' ' +
        y +
        ') scale(' +
        s +
        ')"><path d="M-50 20 C-70 20 -70 -6 -48 -6 C-46 -30 -10 -34 -2 -12 C6 -30 40 -26 40 -4 C62 -4 62 20 40 20Z" fill="#fff" opacity=".95"/></g></g>'
      );
    }
    return (
      '<g class="sc-spin">' +
      rays +
      '</g><circle r="64" fill="' +
      gold +
      '"/><circle r="64" fill="url(#sc-glow)" opacity=".6"/>' +
      cloud(-110, 50, 1, 0) +
      cloud(120, -30, 0.8, 2)
    );
  },
  gift: function (c) {
    const light = mix(c.accent, '#fff', 0.35);
    return (
      '<ellipse cx="0" cy="98" rx="120" ry="14" fill="' +
      c.ink +
      '" opacity=".1"/>' +
      '<rect x="-90" y="-10" width="180" height="108" fill="' +
      c.accent +
      '"/><rect x="-14" y="-10" width="28" height="108" fill="' +
      light +
      '"/>' +
      '<g class="sc-bounce"><rect x="-102" y="-44" width="204" height="38" fill="' +
      mix(c.accent, c.ink, 0.15) +
      '"/><rect x="-14" y="-44" width="28" height="38" fill="' +
      light +
      '"/>' +
      '<path d="M0 -44 C-40 -96 -86 -66 -52 -48 C-36 -40 -14 -44 0 -44Z M0 -44 C40 -96 86 -66 52 -48 C36 -40 14 -44 0 -44Z" fill="' +
      light +
      '"/><circle cy="-44" r="10" fill="' +
      mix(c.accent, c.ink, 0.3) +
      '"/></g>' +
      star4(-140, -70, 12, c.accent, 0) +
      star4(140, -50, 10, c.accent, 0.8) +
      star4(130, 40, 7, c.accent, 1.6) +
      star4(-130, 30, 8, c.accent, 2.4)
    );
  },
  waves: function (c) {
    let w = '';
    [
      [c.accent, 0.9, 40, 0],
      [mix(c.accent, '#fff', 0.35), 0.8, 62, -2],
      [mix(c.accent, '#fff', 0.6), 0.7, 84, -4],
    ].forEach(function (l) {
      let path = 'M-400 ' + l[2];
      for (let x = -400; x < 600; x += 100) path += ' q25 -18 50 0 t50 0';
      path += ' V200 H-400Z';
      w += '<path class="sc-wave"' + d(l[3]) + ' d="' + path + '" fill="' + l[0] + '" opacity="' + l[1] + '"/>';
    });
    return '<circle cx="0" cy="-30" r="52" fill="' + mix(c.accent, '#f2c14e', 0.5) + '" class="sc-float"/>' + w;
  },
  plane: function (c) {
    const body = dark(c.paper) ? mix(c.paper, '#ffffff', 0.88) : '#ffffff';
    const edge = mix(c.ink, c.paper, 0.55);
    const sky = dark(c.paper) ? mix(c.paper, '#ffffff', 0.22) : mix(c.paper, c.accent, 0.16);
    let windows = '';
    for (let i = 0; i < 6; i++)
      windows +=
        '<circle cx="' + (-34 + i * 15) + '" cy="-6" r="3.8" fill="' + mix(c.accent, c.ink, 0.35) + '" opacity=".85"/>';
    return (
      cloud(-130, 70, 0.95, 0, sky) +
      cloud(150, -86, 0.7, 2.5, sky) +
      cloud(160, 62, 0.55, 1.2, sky) +
      '<path class="sc-dash" d="M-200 100 C-150 84 -112 44 -64 30" stroke="' +
      c.accent +
      '" stroke-width="3" stroke-dasharray="2 12" stroke-linecap="round" fill="none"/>' +
      '<g class="sc-fly"><g transform="rotate(-12) scale(1.3)">' +
      '<path d="M4 -12 L-20 -48 L-6 -48 L30 -12Z" fill="' +
      mix(c.accent, '#ffffff', 0.4) +
      '"/>' +
      '<path d="M-72 -8 L-92 -50 L-74 -50 L-46 -12Z" fill="' +
      c.accent +
      '"/>' +
      '<path d="M-80 0 C-80 -14 -62 -18 -30 -18 L56 -18 C84 -18 100 -8 106 0 C100 8 84 12 56 12 L-56 12 C-72 12 -80 8 -80 0Z" fill="' +
      body +
      '" stroke="' +
      edge +
      '" stroke-width="1.5"/>' +
      '<path d="M-70 5 H92" stroke="' +
      c.accent +
      '" stroke-width="3.5" stroke-linecap="round"/>' +
      windows +
      '<path d="M80 -15 C90 -13 98 -8 102 -3 L84 -3 C80 -7 79 -11 80 -15Z" fill="' +
      mix(c.accent, c.ink, 0.45) +
      '"/>' +
      '<path d="M-4 4 L-44 52 L-25 52 L32 6Z" fill="' +
      mix(c.accent, c.ink, 0.15) +
      '"/>' +
      '<path d="M-64 2 L-88 18 L-73 18 L-48 4Z" fill="' +
      mix(c.accent, c.ink, 0.15) +
      '"/>' +
      '</g></g>' +
      star4(-160, -72, 9, c.accent, 0.3) +
      star4(56, -118, 7, c.accent, 1.2) +
      star4(186, 4, 6, c.accent, 2)
    );
  },
  car: function (c, u) {
    const glass = dark(c.paper) ? mix(c.paper, '#ffffff', 0.4) : mix(c.paper, '#9fb7c9', 0.6);
    function wheel(x) {
      let spokes = '';
      [0, 60, 120].forEach(function (a) {
        spokes +=
          '<rect x="-1.6" y="-10" width="3.2" height="20" rx="1.5" fill="' +
          c.ink +
          '" opacity=".55" transform="rotate(' +
          a +
          ')"/>';
      });
      return (
        '<g transform="translate(' +
        x +
        ' 24)"><circle r="24" fill="' +
        mix(c.ink, '#000000', 0.25) +
        '"/><circle r="12" fill="' +
        mix(c.paper, '#ffffff', 0.5) +
        '"/>' +
        '<g class="sc-spin" style="animation-duration:1s">' +
        spokes +
        '</g></g>'
      );
    }
    // the road fades out at both ends and stays inside the card
    let road =
      '<defs><linearGradient id="' +
      u +
      'rf"><stop offset="0" stop-color="#fff" stop-opacity="0"/><stop offset=".2" stop-color="#fff"/><stop offset=".8" stop-color="#fff"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></linearGradient>' +
      '<mask id="' +
      u +
      'rm"><rect x="-230" y="30" width="460" height="50" fill="url(#' +
      u +
      'rf)"/></mask></defs>' +
      '<g mask="url(#' +
      u +
      'rm)"><line x1="-230" y1="48" x2="230" y2="48" stroke="' +
      c.ink +
      '" stroke-opacity=".16" stroke-width="2"/><g class="sc-wave" style="animation-duration:2.4s">';
    for (let x = -400; x < 600; x += 50)
      road += '<rect x="' + x + '" y="60" width="26" height="4" rx="2" fill="' + c.ink + '" opacity=".22"/>';
    road += '</g></g>';
    return (
      road +
      '<path d="M-150 -34 h-44 M-140 -10 h-60 M-150 14 h-40" stroke="' +
      c.accent +
      '" stroke-opacity=".45" stroke-width="3" stroke-linecap="round"/>' +
      '<g class="sc-idle">' +
      '<path d="M-112 20 L-112 -6 C-112 -16 -102 -20 -92 -22 L-62 -26 L-30 -56 C-24 -62 -16 -64 -6 -64 L50 -64 C60 -64 68 -60 74 -52 L96 -24 L112 -20 C120 -18 124 -12 124 -4 L124 20Z" fill="' +
      c.accent +
      '"/>' +
      '<path d="M-22 -28 L-2 -54 L28 -54 L28 -28Z M36 -28 L36 -54 L52 -54 C58 -54 62 -51 66 -46 L82 -28Z" fill="' +
      glass +
      '"/>' +
      '<path d="M32 -28 V16 M-112 2 H124" stroke="' +
      mix(c.accent, c.ink, 0.35) +
      '" stroke-width="2"/>' +
      '<circle cx="117" cy="-8" r="6" fill="#f6d36b"/><rect x="-114" y="-6" width="6" height="11" rx="2" fill="#d9534f"/>' +
      '<path d="M12 -64 C-2 -88 -24 -80 -12 -68 C-6 -63 6 -64 12 -64Z M12 -64 C26 -88 48 -80 36 -68 C30 -63 18 -64 12 -64Z" fill="' +
      mix(c.accent, '#ffffff', 0.55) +
      '"/><circle cx="12" cy="-64" r="5" fill="' +
      mix(c.accent, '#ffffff', 0.3) +
      '"/>' +
      '</g>' +
      wheel(-62) +
      wheel(84) +
      star4(-150, -90, 9, c.accent, 0.2) +
      star4(170, -70, 8, c.accent, 1.1)
    );
  },
  graduation: function (c) {
    const cap = dark(c.paper) ? mix(c.accent, '#000000', 0.5) : mix(c.ink, c.accent, 0.12);
    const gold = mix(c.accent, '#f2c14e', 0.6);
    return (
      '<ellipse cx="0" cy="98" rx="130" ry="12" fill="' +
      c.ink +
      '" opacity=".1"/>' +
      '<g transform="translate(-120 66) rotate(-12)"><rect x="-58" y="-14" width="116" height="28" rx="14" fill="' +
      mix(c.paper, '#ffffff', 0.65) +
      '" stroke="' +
      mix(c.ink, c.paper, 0.6) +
      '" stroke-width="1.5"/>' +
      '<ellipse cx="58" cy="0" rx="7" ry="14" fill="' +
      mix(c.paper, '#e8dcc8', 0.7) +
      '" stroke="' +
      mix(c.ink, c.paper, 0.6) +
      '" stroke-width="1.5"/>' +
      '<rect x="-8" y="-15" width="16" height="30" fill="' +
      c.accent +
      '"/><path d="M-6 15 L-12 36 L0 29 L12 36 L6 15Z" fill="' +
      c.accent +
      '"/></g>' +
      '<g class="sc-float" style="animation-duration:6s">' +
      '<path d="M-74 -46 L-74 0 C-74 22 74 22 74 0 L74 -46 L0 -20Z" fill="' +
      mix(cap, '#000000', 0.2) +
      '"/>' +
      '<path d="M0 -112 L132 -68 L0 -24 L-132 -68Z" fill="' +
      cap +
      '"/>' +
      '<path d="M-132 -68 L0 -112 L132 -68" fill="none" stroke="' +
      mix(cap, '#ffffff', 0.25) +
      '" stroke-width="2"/>' +
      '<path d="M0 -68 L96 -60" stroke="' +
      gold +
      '" stroke-width="3"/><circle cx="0" cy="-68" r="7" fill="' +
      gold +
      '"/>' +
      '<g transform="translate(96 -60)"><g class="sc-swing" style="animation-duration:3s"><path d="M0 0 V52" stroke="' +
      gold +
      '" stroke-width="3"/>' +
      '<rect x="-9" y="46" width="18" height="7" rx="2" fill="' +
      mix(gold, '#000000', 0.2) +
      '"/><path d="M-8 52 L8 52 L13 88 L-13 88Z" fill="' +
      gold +
      '"/></g></g>' +
      '</g>' +
      star4(-150, -96, 10, gold, 0) +
      star4(160, -110, 8, gold, 0.8) +
      star4(170, 30, 7, gold, 1.6) +
      star4(40, 70, 6, gold, 2.3)
    );
  },
  baby: function (c) {
    const soft = mix(c.accent, '#ffffff', 0.6);
    const gold = mix(c.accent, '#f2c14e', 0.5);
    function hang(x, len, inner, delay) {
      return (
        '<g transform="translate(' +
        x +
        ' -150)"><g class="sc-swing"' +
        d(delay) +
        '><line x1="0" y1="0" x2="0" y2="' +
        len +
        '" stroke="' +
        c.ink +
        '" stroke-opacity=".35" stroke-width="1.2"/><g transform="translate(0 ' +
        len +
        ')">' +
        inner +
        '</g></g></g>'
      );
    }
    const star = '<path d="M0 -14 L4 -4 L14 -4 L6 3 L9 13 L0 7 L-9 13 L-6 3 L-14 -4 L-4 -4Z" fill="' + gold + '"/>';
    const moon = '<path d="M8 -14 A14 14 0 1 0 8 14 A11 11 0 1 1 8 -14Z" fill="' + gold + '"/>';
    const heart = '<path d="' + heartPath + '" transform="scale(.55)" fill="' + c.accent + '"/>';
    return (
      hang(-160, 70, star, 0) +
      hang(-118, 38, moon, 0.6) +
      hang(124, 48, heart, 1.1) +
      hang(166, 82, star, 1.7) +
      '<g class="sc-sway" style="animation-duration:6s">' +
      '<path d="M-50 -82 L-20 -92 C-14 -78 14 -78 20 -92 L50 -82 L82 -52 L62 -30 L46 -44 L46 40 C46 60 26 72 14 72 L14 58 C14 52 -14 52 -14 58 L-14 72 C-26 72 -46 60 -46 40 L-46 -44 L-62 -30 L-82 -52Z" fill="' +
      soft +
      '" stroke="' +
      mix(soft, c.ink, 0.25) +
      '" stroke-width="2"/>' +
      '<path d="M-20 -92 C-14 -78 14 -78 20 -92" fill="none" stroke="' +
      c.accent +
      '" stroke-width="4" stroke-linecap="round"/>' +
      '<circle cx="-7" cy="62" r="2.6" fill="' +
      c.accent +
      '"/><circle cx="7" cy="62" r="2.6" fill="' +
      c.accent +
      '"/>' +
      '<g transform="translate(0 -6)"><g class="sc-beat"><path d="' +
      heartPath +
      '" transform="scale(1.15)" fill="' +
      c.accent +
      '"/></g></g>' +
      '</g>'
    );
  },
  rings: function (c) {
    const gold = mix(c.accent, '#f2c14e', 0.6);
    const silver = dark(c.paper) ? '#e9e4dc' : mix('#d4cec4', c.ink, 0.12);
    let hearts = '';
    [
      [-130, 60, 0.4, 0],
      [120, 50, 0.45, 1.4],
      [150, 0, 0.35, 2.6],
    ].forEach(function (h) {
      hearts +=
        '<g transform="translate(' +
        h[0] +
        ' ' +
        h[1] +
        ')"><g class="sc-rise"' +
        d(h[3]) +
        '><path d="' +
        heartPath +
        '" fill="' +
        mix(c.accent, '#ffffff', 0.3) +
        '" transform="scale(' +
        h[2] +
        ')"/></g></g>';
    });
    return (
      hearts +
      '<g class="sc-float" style="animation-duration:5s">' +
      '<circle cx="34" cy="22" r="58" fill="none" stroke="' +
      silver +
      '" stroke-width="13"/>' +
      '<circle cx="-34" cy="10" r="58" fill="none" stroke="' +
      gold +
      '" stroke-width="13"/>' +
      '<path d="M44 -36 A58 58 0 0 1 90 6" stroke="' +
      silver +
      '" stroke-width="13" fill="none"/>' +
      '<path d="M-80 -22 A58 58 0 0 1 -52 -45" stroke="#ffffff" stroke-opacity=".55" stroke-width="4" fill="none" stroke-linecap="round"/>' +
      '<g transform="translate(-34 -66)"><path d="M-20 -6 L-10 -20 L10 -20 L20 -6 L0 18Z" fill="#eef6fb" stroke="' +
      mix('#9fb7c9', c.ink, 0.25) +
      '" stroke-width="1.5"/>' +
      '<path d="M-20 -6 H20 M-10 -20 L-4 -6 L0 18 M10 -20 L4 -6 L0 18" stroke="#9fb7c9" stroke-width="1" fill="none"/></g>' +
      '</g>' +
      star4(-66, -104, 12, gold, 0) +
      star4(110, -70, 9, gold, 0.9) +
      star4(-160, 20, 7, gold, 1.7)
    );
  },
  music: function (c) {
    const tone = mix(c.accent, c.ink, 0.25);
    function note(x, y, s, col, delay) {
      return (
        '<g transform="translate(' +
        x +
        ' ' +
        y +
        ')"><g class="sc-rise"' +
        d(delay) +
        '><g transform="scale(' +
        s +
        ')">' +
        '<ellipse rx="13" ry="9.5" transform="rotate(-22)" fill="' +
        col +
        '"/><rect x="9" y="-62" width="4" height="62" fill="' +
        col +
        '"/>' +
        '<path d="M13 -62 C30 -52 34 -40 26 -26 C30 -38 24 -46 13 -48Z" fill="' +
        col +
        '"/></g></g></g>'
      );
    }
    let staff = '';
    for (let i = 0; i < 5; i++) {
      const y = 18 + i * 12;
      staff +=
        '<path d="M-210 ' +
        y +
        ' C-110 ' +
        (y - 34) +
        ' 10 ' +
        (y + 34) +
        ' 210 ' +
        y +
        '" stroke="' +
        c.ink +
        '" stroke-opacity=".2" stroke-width="1.5" fill="none"/>';
    }
    return (
      staff +
      note(-150, 40, 0.75, c.accent, 0) +
      note(140, 30, 0.65, tone, 1.5) +
      note(-96, 70, 0.5, tone, 3) +
      note(170, 76, 0.5, c.accent, 2.2) +
      '<g class="sc-bounce" style="animation-duration:2s"><g transform="translate(0 -30) scale(1.7)">' +
      '<ellipse cx="-24" cy="22" rx="13" ry="9.5" transform="rotate(-22 -24 22)" fill="' +
      c.accent +
      '"/>' +
      '<ellipse cx="24" cy="12" rx="13" ry="9.5" transform="rotate(-22 24 12)" fill="' +
      c.accent +
      '"/>' +
      '<rect x="-15" y="-40" width="4" height="62" fill="' +
      c.accent +
      '"/><rect x="33" y="-50" width="4" height="62" fill="' +
      c.accent +
      '"/>' +
      '<path d="M-15 -40 L37 -50 L37 -38 L-15 -28Z" fill="' +
      c.accent +
      '"/></g></g>' +
      star4(-60, -110, 8, c.accent, 0.5) +
      star4(80, -120, 6, c.accent, 1.4)
    );
  },
  home: function (c) {
    const wall = mix(c.accent, '#ffffff', 0.78);
    const warm = '#ffe39a';
    let smoke = '';
    [0, 1].forEach(function (i) {
      smoke +=
        '<path class="sc-steam"' +
        d(i * 1.4) +
        ' d="M61 -114 c-10 -12 10 -20 0 -32 c-10 -12 10 -20 0 -32" stroke="' +
        c.ink +
        '" stroke-opacity=".35" stroke-width="3" fill="none" stroke-linecap="round"/>';
    });
    function win(x) {
      return (
        '<g class="sc-glowpulse"><rect x="' +
        x +
        '" y="-14" width="36" height="34" rx="2" fill="' +
        warm +
        '"/></g>' +
        '<path d="M' +
        (x + 18) +
        ' -14 V20 M' +
        x +
        ' 3 H' +
        (x + 36) +
        '" stroke="' +
        mix(c.accent, c.ink, 0.3) +
        '" stroke-width="2"/>'
      );
    }
    return (
      '<ellipse cx="0" cy="94" rx="160" ry="14" fill="' +
      c.ink +
      '" opacity=".1"/>' +
      smoke +
      '<rect x="50" y="-112" width="22" height="50" fill="' +
      mix(c.accent, c.ink, 0.3) +
      '"/>' +
      '<rect x="-90" y="-40" width="180" height="130" fill="' +
      wall +
      '"/>' +
      '<path d="M-114 -34 L0 -124 L114 -34Z" fill="' +
      c.accent +
      '"/>' +
      '<path d="M-114 -34 L0 -124 L114 -34" stroke="' +
      mix(c.accent, c.ink, 0.35) +
      '" stroke-width="4" fill="none" stroke-linejoin="round"/>' +
      '<g transform="translate(0 -68)"><g class="sc-beat"><path d="' +
      heartPath +
      '" transform="scale(.62)" fill="#ffffff"/></g></g>' +
      win(-72) +
      win(36) +
      '<path d="M-20 90 V32 A20 20 0 0 1 20 32 V90Z" fill="' +
      mix(c.accent, c.ink, 0.4) +
      '"/><circle cx="12" cy="62" r="3" fill="' +
      warm +
      '"/>' +
      '<circle cx="-104" cy="80" r="18" fill="#7d9a6c"/><circle cx="-84" cy="86" r="13" fill="#6f8f72"/><circle cx="104" cy="80" r="18" fill="#7d9a6c"/><circle cx="86" cy="86" r="13" fill="#6f8f72"/>' +
      star4(-150, -90, 9, c.accent, 0.2) +
      star4(160, -100, 7, c.accent, 1.3)
    );
  },
  football: function (c, u) {
    function pent(cx, cy, r) {
      let p = '';
      for (let k = 0; k < 5; k++) {
        const a = ((-90 + 72 * k) * Math.PI) / 180;
        p += (k ? 'L' : 'M') + (cx + r * Math.cos(a)).toFixed(1) + ' ' + (cy + r * Math.sin(a)).toFixed(1);
      }
      return '<path d="' + p + 'Z" fill="' + c.ink + '"/>';
    }
    let seams = '',
      patches = '';
    for (let k = 0; k < 5; k++) {
      const a = ((-90 + 72 * k) * Math.PI) / 180,
        b = ((-54 + 72 * k) * Math.PI) / 180;
      seams +=
        '<line x1="' +
        (18 * Math.cos(a)).toFixed(1) +
        '" y1="' +
        (18 * Math.sin(a)).toFixed(1) +
        '" x2="' +
        (36 * Math.cos(a)).toFixed(1) +
        '" y2="' +
        (36 * Math.sin(a)).toFixed(1) +
        '" stroke="' +
        c.ink +
        '" stroke-width="2"/>';
      patches += pent(54 * Math.cos(b), 54 * Math.sin(b), 17);
    }
    let grass = '';
    for (let x = -190; x <= 190; x += 14) grass += '<path d="M' + x + ' 78 l4 -12 l4 12" fill="#6f8f72"/>';
    return (
      '<ellipse cx="0" cy="74" rx="56" ry="9" fill="' +
      c.ink +
      '" opacity=".14"/>' +
      grass +
      '<defs><clipPath id="' +
      u +
      'ball"><circle r="56"/></clipPath></defs>' +
      '<g class="sc-bounce" style="animation-duration:1.6s"><g class="sc-spin" style="animation-duration:5s">' +
      '<circle r="56" fill="#ffffff"/><g clip-path="url(#' +
      u +
      'ball)">' +
      pent(0, 0, 18) +
      seams +
      patches +
      '</g>' +
      '<circle r="56" fill="none" stroke="' +
      c.ink +
      '" stroke-width="3"/></g></g>' +
      star4(-120, -70, 12, c.accent, 0) +
      star4(130, -80, 10, c.accent, 0.8) +
      star4(150, 20, 7, c.accent, 1.6) +
      star4(-150, 10, 8, c.accent, 2.4)
    );
  },
};
ART.moon = ART.lanterns;

// Layout = where the illustration sits and where the text starts.
const LAYOUT = {
  classic: { art: [400, 190, 0.95], text: 352 },
  frame: { art: [400, 185, 0.9], text: 352 },
  arch: { art: [400, 200, 0.85], text: 360 },
  corner: { art: null, text: 270 },
};

// Tall drawings, placed so they end above the title when they stand alone (the corner layout does not need it).
const LIFT = {
  flowers: 'translate(0 -18) scale(.84)',
  sun: 'translate(0 -8)',
};

function lines(text, max) {
  const words = String(text || '')
    .split(/\s+/)
    .filter(Boolean);
  const out = [];
  let line = '';
  words.forEach(function (w) {
    if ((line + ' ' + w).trim().length > max) {
      if (line) out.push(line);
      line = w;
    } else {
      line = (line + ' ' + w).trim();
    }
  });
  if (line) out.push(line);
  return out.slice(0, 5);
}

function wavy(x, y, w, h, amp) {
  const step = 40;
  let p = 'M' + x + ' ' + y;
  for (let i = 0; i < w; i += step) p += ' q' + step / 2 + ' ' + -amp / 2 + ' ' + step + ' 0';
  for (let i = 0; i < h; i += step) p += ' q' + amp / 2 + ' ' + step / 2 + ' 0 ' + step;
  for (let i = 0; i < w; i += step) p += ' q' + -step / 2 + ' ' + amp / 2 + ' ' + -step + ' 0';
  for (let i = 0; i < h; i += step) p += ' q' + -amp / 2 + ' ' + -step / 2 + ' 0 ' + -step;
  return p + 'Z';
}

export function renderCard(design, message, sender) {
  // colours are written into the SVG as they are: only a real #hex colour is ever used (anything else falls back)
  const hex = function (v) {
    return typeof v === 'string' && /^#([0-9a-f]{3}|[0-9a-f]{6})$/i.test(v) ? v : null;
  };
  const paper = hex(design.paper);
  const c = {
    paper: paper || '#FFFDF8',
    ink: hex(design.ink) || (dark(paper || '#fff') ? '#F6EFE4' : '#2B1D16'),
    accent: hex(design.accent) || '#B8532F',
  };
  // "custom": the AI drew the subject itself (rebuilt shape by shape on the server, App\Support\SvgDrawing)
  const custom =
    design.motif === 'custom' && typeof design.drawing === 'string' && design.drawing.indexOf('<') === 0
      ? design.drawing
      : null;
  const motif = custom ? 'custom' : ART[design.motif] ? design.motif : 'confetti';
  let layoutName = LAYOUT[design.layout]
    ? design.layout
    : motif === 'flowers' || motif === 'leaves'
      ? 'corner'
      : 'classic';
  if (custom && !LAYOUT[layoutName].art) layoutName = 'classic'; // one drawing, never split into two corners
  const layout = LAYOUT[layoutName];
  const font = FONTS[design.font] || FONTS.serif;
  const uid = 'c' + Math.random().toString(36).slice(2, 8);
  const msg = lines(message || design.message, design.font === 'script' ? 34 : 40);
  const headline = (window.SALLA && window.SALLA.locale === 'ar' && design.headline_ar) || design.headline || '';
  const arabic = /[؀-ۿ]/;
  const rtl = arabic.test((message || '') + headline);
  // each line follows its own language, not the page's: an English message on the Arabic site keeps its full stop at the end
  const direction = (text) => ' direction="' + (arabic.test(text) ? 'rtl' : 'ltr') + '"';

  let svg =
    '<svg class="sc" viewBox="0 0 800 600" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="' +
    esc(design.headline_ar || design.headline || '') +
    '">' +
    STYLE +
    '<defs>' +
    '<radialGradient id="sc-glow" cx="35%" cy="30%" r="70%"><stop offset="0" stop-color="#fff" stop-opacity=".9"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></radialGradient>' +
    '<radialGradient id="' +
    uid +
    'p" cx="50%" cy="35%" r="75%"><stop offset="0" stop-color="' +
    mix(c.paper, '#ffffff', 0.35) +
    '"/><stop offset="1" stop-color="' +
    c.paper +
    '"/></radialGradient>' +
    '<pattern id="' +
    uid +
    'd" width="22" height="22" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1.4" fill="' +
    c.accent +
    '" opacity=".16"/></pattern>' +
    '<pattern id="' +
    uid +
    's" width="18" height="18" patternUnits="userSpaceOnUse" patternTransform="rotate(35)"><rect width="8" height="18" fill="' +
    c.accent +
    '" opacity=".05"/></pattern>' +
    '<filter id="' +
    uid +
    'g"><feTurbulence type="fractalNoise" baseFrequency=".9" numOctaves="2" stitchTiles="stitch"/><feColorMatrix values="0 0 0 0 0  0 0 0 0 0  0 0 0 0 0  0 0 0 .07 0"/></filter>' +
    '<clipPath id="' +
    uid +
    'clip"><rect width="800" height="600" rx="6"/></clipPath>' +
    '</defs><g clip-path="url(#' +
    uid +
    'clip)">' +
    '<rect width="800" height="600" fill="url(#' +
    uid +
    'p)"/>';

  if (design.pattern === 'dots') svg += '<rect width="800" height="600" fill="url(#' + uid + 'd)"/>';
  if (design.pattern === 'stripes') svg += '<rect width="800" height="600" fill="url(#' + uid + 's)"/>';
  if (design.pattern !== 'none') svg += '<rect width="800" height="600" filter="url(#' + uid + 'g)"/>';

  // border
  if (design.border === 'double' || layoutName === 'frame') {
    svg +=
      '<rect x="34" y="34" width="732" height="532" fill="none" stroke="' +
      c.accent +
      '" stroke-width="2.5"/><rect x="46" y="46" width="708" height="508" fill="none" stroke="' +
      c.accent +
      '" stroke-width="1"/>';
  } else if (design.border === 'dots') {
    svg +=
      '<rect x="40" y="40" width="720" height="520" fill="none" stroke="' +
      c.accent +
      '" stroke-width="5" stroke-dasharray="1 14" stroke-linecap="round"/>';
  } else if (design.border !== 'none') {
    svg += '<path d="' + wavy(48, 48, 704, 504, 16) + '" fill="none" stroke="' + c.accent + '" stroke-width="9"/>';
  }

  // arch panel behind the illustration
  if (layoutName === 'arch') {
    svg += '<path d="M230 330 V170 A170 150 0 0 1 570 170 V330Z" fill="' + mix(c.paper, c.accent, 0.12) + '"/>';
  }

  // illustration
  if (custom) {
    const a = LAYOUT[layoutName].art;
    svg +=
      '<g transform="translate(' +
      a[0] +
      ' ' +
      a[1] +
      ') scale(' +
      a[2] +
      ')"><g class="sc-float"><g data-fit>' +
      custom +
      '</g></g></g>';
  } else if (motif === 'confetti') {
    svg += '<g transform="translate(400 300)">' + ART.confetti(c, uid) + '</g>';
  } else if (motif === 'waves') {
    svg += '<g transform="translate(400 460)">' + ART.waves(c, uid) + '</g>';
  } else if (layout.art) {
    svg +=
      '<g transform="translate(' +
      layout.art[0] +
      ' ' +
      layout.art[1] +
      ') scale(' +
      layout.art[2] +
      ')">' +
      (LIFT[motif] ? '<g transform="' + LIFT[motif] + '">' + ART[motif](c, uid) + '</g>' : ART[motif](c, uid)) +
      '</g>';
  } else {
    // corner layout: the illustration in two opposite corners
    svg +=
      '<g transform="translate(150 150) scale(.62) rotate(-18)">' +
      ART[motif](c, uid) +
      '</g>' +
      '<g transform="translate(650 470) scale(.62) rotate(162)">' +
      ART[motif](c, uid) +
      '</g>';
  }

  // text
  const top = motif === 'waves' ? 200 : layout.text;
  const headSize = design.font === 'script' ? 64 : 54;
  svg +=
    '<g class="sc-in" style="animation-delay:.2s"><text x="400" y="' +
    top +
    '" text-anchor="middle"' +
    direction(headline) +
    ' font-family="' +
    font +
    '" font-size="' +
    headSize +
    '" font-weight="500" font-style="' +
    (design.font === 'serif' && !rtl ? 'italic' : 'normal') +
    '" fill="' +
    c.ink +
    '">' +
    esc(headline) +
    '</text>' +
    '<path d="M340 ' +
    (top + 22) +
    ' H385 M415 ' +
    (top + 22) +
    ' H460" stroke="' +
    c.accent +
    '" stroke-width="1.5"/><circle cx="400" cy="' +
    (top + 22) +
    '" r="3.5" fill="' +
    c.accent +
    '"/></g>';

  const lineHeight = design.font === 'script' ? 36 : 32;
  svg +=
    '<g class="sc-in" style="animation-delay:.6s">' +
    msg
      .map(function (l, i) {
        return (
          '<text x="400" y="' +
          (top + 66 + i * lineHeight) +
          '" text-anchor="middle"' +
          direction(message || design.message || '') +
          ' font-family="' +
          font +
          '" font-size="' +
          (design.font === 'script' ? 30 : 23) +
          '" fill="' +
          c.ink +
          '" opacity=".9">' +
          esc(l) +
          '</text>'
        );
      })
      .join('') +
    '</g>';

  if (sender) {
    svg +=
      '<text class="sc-in" style="animation-delay:1s" x="400" y="' +
      Math.min(552, top + 80 + msg.length * lineHeight) +
      '" text-anchor="middle" font-family="' +
      FONTS.script +
      '" font-size="30" fill="' +
      c.accent +
      '">— ' +
      esc(sender) +
      '</text>';
  }

  // the sun's soft glow is shared by every motif: give it this card's own id, so several cards on one page never clash
  return (
    svg.replace('id="sc-glow"', 'id="' + uid + 'glow"').replace(/url\(#sc-glow\)/g, 'url(#' + uid + 'glow)') +
    '</g></svg>'
  );
}

// An AI drawing can come back small or off-centre: once the card is on the page, measure it and scale it
// so it always fills the same place on the card (about 230 × 165 units, centred where the art goes).
export function fitDrawings(root) {
  (root || document).querySelectorAll('g[data-fit]:not([data-fitted])').forEach(function (g) {
    let box;
    try {
      box = g.getBBox();
    } catch {
      return;
    }
    if (!box || !box.width || !box.height) return; // not visible yet: the next mutation or resize tries again
    const s = Math.min(230 / box.width, 165 / box.height, 4);
    g.setAttribute(
      'transform',
      'translate(0 -10) scale(' +
        s.toFixed(3) +
        ') translate(' +
        (-(box.x + box.width / 2)).toFixed(1) +
        ' ' +
        (-(box.y + box.height / 2)).toFixed(1) +
        ')',
    );
    g.setAttribute('data-fitted', '1');
  });
}

// QR code as SVG (library: qrcode-generator, public/vendor/qrcode; load it first with loadQr()).
export function qrSvg(text) {
  if (!window.qrcode) return '';
  const q = window.qrcode(0, 'M');
  q.addData(text);
  q.make();
  return q.createSvgTag({ cellSize: 4, margin: 0, scalable: true });
}
