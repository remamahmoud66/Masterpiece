/* The woven basket on the home page — "the art of making a gift".
 *
 * A short film in real-time 3D (Three.js), directed in six shots. Each shot is a slow camera move from a different
 * side, and between two shots the camera comes back to the wide frame:
 *   I    from above: one strand coils into the base, from the centre outwards
 *   II   low, from the right: the stakes rise and the flat strips are woven in, row after row
 *   III  low, from the left: the rim is braided and the handle arches up
 *   IV   a high angle: the bouquet and the pieces are lowered in one by one and settle
 *   V    close on the front: a burgundy satin ribbon runs round from the back, the ends cross, the bow is tied
 *   VI   pull back: one warm pass of light, then the basket turns slowly (drag to turn it)
 *
 * What it is made of:
 *   - the basket: built here (coil, stakes, flat woven strips with a fibre texture, braided rim and handle)
 *   - the fruit and the croissants: photo-scanned models (Poly Haven, CC0) in public/models/hero
 *   - the jars, the bottles and the cake: the shop's own product cut-outs
 *   - the roses: a photograph of red roses, cut out (public/models/hero/roses.webp), facing the camera like the shop's cut-outs
 *
 * It only plays when it can play well: WebGL, motion allowed, not a low-memory phone. Otherwise the still lifes in
 * Cover.jsx stay (they are the fallback). Three.js is loaded only when the hero is on screen.
 *
 * React: mountWeave(stage, hooks) starts it and returns stop() for the page to call when it closes.
 *   stop.skip()      jump to the finished basket
 *   stop.replay()    play the film again
 *   stop.pause(on)   hold / release the film
 *   hooks.onShot(i)  the caption to show (0–4, or -1 for none) — called only when it changes
 *   hooks.onDone()   the film has ended
 *   hooks.bar        an element whose width follows the film (set directly, no React render per frame)
 *   hooks.quick      the short version (the basket section under the cover): one fixed camera, no shots and no zoom,
 *                    the whole making in QUICK seconds, starting as soon as the section is on screen (no wait for the
 *                    veil); onShot then tells the step: 0 weaving, 1 filling, 2 the ribbon
 *   hooks.progress   (with quick) a function giving the scroll position 0 → 1: the making then follows the scroll,
 *                    like the card of the atelier (down: it is woven and filled; up: it comes undone), eased a little
 */
import loadScript from '../lib/loadScript.js';

const THREE_SRC = '/vendor/three/three.min.js';
const GLTF_SRC = '/vendor/three/GLTFLoader.js';
const MODELS = '/models/hero/';
const CUTOUTS = '/images/cutouts/products/';
const DURATION = 17.5;
const QUICK = 5.5; // seconds for the whole making in the quick version

// the home page fetches Three.js at once, while the app is still starting, instead of waiting for the hero to mount
if (
  typeof location !== 'undefined' &&
  location.pathname === '/' &&
  !matchMedia('(prefers-reduced-motion: reduce)').matches
) {
  loadScript(THREE_SRC)
    .then(() => loadScript(GLTF_SRC))
    .catch(() => {}); // the same promises mountWeave waits for: never fetched twice
}

export default function mountWeave(heroStage, hooks = {}) {
  const ctrl = new AbortController(); // React stops the scene when the page closes: every listener, observer and frame ends
  const signal = ctrl.signal;
  const cleanups = [];
  let stopped = false;
  const quick = !!hooks.quick;
  const LENGTH = quick ? QUICK : DURATION; // real seconds; the film's own time always runs 0 → DURATION
  const film = { clock: 0, paused: false, done: false };
  const stop = () => {
    stopped = true;
    ctrl.abort();
    cleanups.forEach((f) => f());
  };
  stop.skip = () => {
    film.clock = LENGTH;
  };
  stop.replay = () => {
    film.clock = 0;
    film.done = false;
    film.orbit = 0;
    film.userRot = 0;
  };
  stop.pause = (on) => {
    film.paused = !!on;
  };

  const section = heroStage && heroStage.closest('section');
  if (!section) return stop;

  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const weak =
    (navigator.deviceMemory && navigator.deviceMemory < 3) ||
    (navigator.hardwareConcurrency && navigator.hardwareConcurrency < 4);
  const gl = (function () {
    try {
      const c = document.createElement('canvas');
      return !!(c.getContext('webgl2') || c.getContext('webgl'));
    } catch {
      return false;
    }
  })();
  // cannot run the 3D basket: show the still lifes instead (they are hidden while waiting for it)
  const fallback = () => section.classList.add('no-3d');
  if (reduce || weak || !gl) {
    fallback();
    return stop;
  }

  // the hero is the top of the page: start at once (the files are usually already on their way, see above);
  // the loader for the scanned models comes after Three.js
  loadScript(THREE_SRC)
    .then(() => loadScript(GLTF_SRC).catch(() => null)) // without it the basket still plays, with the cut-outs only
    .then(() => (stopped ? null : start()))
    .catch(fallback);

  // the build is cut into pieces with a breath between them, so the page never freezes for long (each piece ≈ 0.1 s)
  const breath = () => new Promise((ok) => setTimeout(ok, 0));

  async function start() {
    if (!window.THREE) return;
    const T = window.THREE;
    const small = innerWidth < 760;
    const canvas = document.createElement('canvas');
    canvas.className = 'spin-3d';
    canvas.setAttribute('aria-hidden', 'true');
    heroStage.appendChild(canvas);

    let renderer;
    try {
      renderer = new T.WebGLRenderer({ canvas, antialias: true, alpha: true, powerPreference: 'high-performance' });
    } catch {
      canvas.remove();
      fallback();
      return;
    }
    renderer.setPixelRatio(Math.min(devicePixelRatio, small ? 1.5 : 2)); // a phone does not need more pixels than it can show
    renderer.outputEncoding = T.sRGBEncoding;
    renderer.toneMapping = T.ACESFilmicToneMapping;
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = T.PCFSoftShadowMap;
    renderer.setClearColor(0x000000, 0); // the page colour shows through

    const halted = () => {
      if (stopped) {
        renderer.dispose();
        canvas.remove();
      }
      return stopped;
    };
    const scene = new T.Scene();
    const camera = new T.PerspectiveCamera(26, 1, 0.05, 100);
    const color = (hex) => new T.Color(hex).convertSRGBToLinear();

    // ---------- light: a soft studio for reflections, a warm key with a soft shadow, a rim that draws the strands ----------
    (function studio() {
      const env = new T.Scene();
      env.add(
        new T.Mesh(new T.BoxGeometry(20, 20, 20), new T.MeshBasicMaterial({ color: 0x8c8378, side: T.BackSide })),
      );
      const box = (w, h, x, y, z, c) => {
        const m = new T.Mesh(new T.PlaneGeometry(w, h), new T.MeshBasicMaterial({ color: c, side: T.DoubleSide }));
        m.position.set(x, y, z);
        m.lookAt(0, 0, 0);
        env.add(m);
      };
      box(8, 6, -7, 6, 6, 0xfff3e2);
      box(5, 8, 8, 3, -2, 0xffe6d2);
      box(14, 14, 0, 9.9, 0, 0xd8d2ca);
      const pm = new T.PMREMGenerator(renderer);
      scene.environment = pm.fromScene(env, 0.04).texture;
      pm.dispose();
    })();
    scene.add(new T.HemisphereLight(0xfff4e6, 0x9c8f80, 0.55));
    const key = new T.DirectionalLight(0xffeedb, 1.55);
    key.position.set(-3.2, 5.5, 3.6);
    key.castShadow = true;
    key.shadow.mapSize.set(small ? 1024 : 2048, small ? 1024 : 2048);
    key.shadow.bias = -0.0008;
    key.shadow.normalBias = 0.02;
    Object.assign(key.shadow.camera, { left: -2.6, right: 2.6, top: 2.6, bottom: -2.6, near: 0.5, far: 16 });
    scene.add(key);
    const rim = new T.DirectionalLight(0xffe2cc, 0.9);
    rim.position.set(3.5, 2.2, -3.5);
    scene.add(rim);
    const sweep = new T.SpotLight(0xfff1df, 0, 12, 0.35, 0.9, 1.2);
    sweep.position.set(-4, 3, 3);
    scene.add(sweep);
    scene.add(sweep.target);
    const ground = new T.Mesh(new T.PlaneGeometry(40, 40), new T.ShadowMaterial({ opacity: 0.16 }));
    ground.rotation.x = -Math.PI / 2;
    ground.receiveShadow = true;
    scene.add(ground);

    await breath();
    if (halted()) return;
    // ---------- straw: long fibres along each strip (also its bump map), a few warm tones ----------
    const fibre = (function () {
      const c = document.createElement('canvas');
      c.width = 1024;
      c.height = 64;
      const g = c.getContext('2d');
      g.fillStyle = '#fff';
      g.fillRect(0, 0, 1024, 64);
      for (let i = 0; i < 900; i++) {
        const y = Math.random() * 64,
          l = 60 + Math.random() * 380,
          x = Math.random() * 1024;
        g.strokeStyle =
          Math.random() < 0.62
            ? 'rgba(80,52,24,' + (0.05 + Math.random() * 0.16) + ')'
            : 'rgba(255,244,220,' + (0.08 + Math.random() * 0.16) + ')';
        g.lineWidth = 0.5 + Math.random() * 1.6;
        g.beginPath();
        g.moveTo(x, y);
        g.lineTo(x + l, y + (Math.random() - 0.5) * 3);
        g.stroke();
      }
      const edge = g.createLinearGradient(0, 0, 0, 64); // the edges of a strip are a touch darker
      edge.addColorStop(0, 'rgba(60,38,16,.32)');
      edge.addColorStop(0.16, 'rgba(0,0,0,0)');
      edge.addColorStop(0.84, 'rgba(0,0,0,0)');
      edge.addColorStop(1, 'rgba(60,38,16,.32)');
      g.fillStyle = edge;
      g.fillRect(0, 0, 1024, 64);
      const tex = new T.CanvasTexture(c);
      tex.wrapS = T.RepeatWrapping;
      tex.repeat.set(7, 1);
      tex.anisotropy = renderer.capabilities.getMaxAnisotropy();
      tex.encoding = T.sRGBEncoding;
      return tex;
    })();
    const fibreBump = fibre.clone();
    fibreBump.encoding = T.LinearEncoding;
    fibreBump.needsUpdate = true;
    const TONES = [0xc99b5f, 0xbb8a4f, 0xd3a86c, 0xb08046, 0xc4955a];
    const strawMat = (hex, repeat) => {
      const m = new T.MeshStandardMaterial({
        color: color(hex),
        map: fibre,
        bumpMap: fibreBump,
        bumpScale: 0.012,
        roughness: 0.72,
        metalness: 0,
        envMapIntensity: 0.35,
      });
      if (repeat) {
        m.map = fibre.clone();
        m.map.repeat.set(repeat, 1);
        m.map.needsUpdate = true;
      }
      return m;
    };

    await breath();
    if (halted()) return;
    // ---------- the basket ----------
    const basket = new T.Group();
    scene.add(basket);
    const OVAL = new T.Vector3(1.22, 1, 0.92);
    basket.scale.copy(OVAL);
    const N = 30,
      ROWS = 20,
      HB = 1.0,
      RB = 0.92,
      RT = 1.16;
    const radiusAt = (y) => RB + (RT - RB) * (y / HB);

    // a tube that is drawn little by little (setDrawRange), so a strand seems to grow
    function tube(curve, segs, r, mat, closed, radial) {
      const m = new T.Mesh(new T.TubeGeometry(curve, segs, r, radial || 8, !!closed), mat);
      m.castShadow = m.receiveShadow = true;
      m.userData.total = m.geometry.index.count;
      m.geometry.setDrawRange(0, 0);
      return m;
    }
    const reveal = (m, k) =>
      m.geometry.setDrawRange(0, Math.floor((m.userData.total * Math.max(0, Math.min(1, k))) / 3) * 3);

    // I) the base: one strand coiled from the centre outwards, over a disc that grows with it
    const coilPts = [];
    for (let i = 0; i <= 2400; i++) {
      const u = i / 2400,
        a = u * Math.PI * 2 * 14,
        r = 0.015 + u * (RB - 0.015);
      coilPts.push(new T.Vector3(Math.cos(a) * r, 0.03, Math.sin(a) * r));
    }
    const coil = tube(new T.CatmullRomCurve3(coilPts), 2400, 0.03, strawMat(0xa98049, 140), false, 6);
    coil.scale.y = 0.55;
    basket.add(coil);
    const disc = new T.Mesh(
      new T.CylinderGeometry(RB, RB, 0.02, 72),
      new T.MeshStandardMaterial({ color: color(0x7a5630), roughness: 0.9 }),
    );
    disc.position.y = 0.012;
    disc.receiveShadow = true;
    basket.add(disc);

    await breath();
    if (halted()) return;
    // II) the stakes, then flat strips woven in front of one stake and behind the next
    const stakes = [];
    for (let i = 0; i < N; i++) {
      const a = (i / N) * Math.PI * 2;
      const s = tube(
        new T.LineCurve3(
          new T.Vector3(Math.cos(a) * RB, 0.04, Math.sin(a) * RB),
          new T.Vector3(Math.cos(a) * RT, HB + 0.04, Math.sin(a) * RT),
        ),
        10,
        0.017,
        strawMat(0xa77b46),
        false,
        6,
      );
      basket.add(s);
      stakes.push(s);
    }
    // a flat band with a little thickness along a curve (closed for the rows, open for the ribbon halves)
    function strip(points, width, thick, mat, closed) {
      const n = points.length,
        last = closed ? n : n - 1,
        pos = [],
        uv = [],
        idx = [];
      for (let i = 0; i <= last; i++) {
        const p = points[i % n],
          out = new T.Vector3(p.x, 0, p.z).normalize(),
          u = i / last;
        [
          [1, 1],
          [1, -1],
          [-1, 1],
          [-1, -1],
        ].forEach((s) => {
          pos.push(p.x + out.x * thick * 0.5 * s[0], p.y + width * 0.5 * s[1], p.z + out.z * thick * 0.5 * s[0]);
          uv.push(u * (closed ? 1 : 0.5), s[1] > 0 ? 1 : 0);
        });
        if (i < last) {
          const a = i * 4,
            b = (i + 1) * 4;
          idx.push(
            a,
            a + 1,
            b,
            b,
            a + 1,
            b + 1,
            a + 2,
            b + 2,
            a + 3,
            a + 3,
            b + 2,
            b + 3,
            a,
            b,
            a + 2,
            a + 2,
            b,
            b + 2,
            a + 1,
            a + 3,
            b + 1,
            b + 1,
            a + 3,
            b + 3,
          );
        }
      }
      const geo = new T.BufferGeometry();
      geo.setAttribute('position', new T.Float32BufferAttribute(pos, 3));
      geo.setAttribute('uv', new T.Float32BufferAttribute(uv, 2));
      geo.setIndex(idx);
      geo.computeVertexNormals();
      const m = new T.Mesh(geo, mat);
      m.castShadow = m.receiveShadow = true;
      m.userData.total = idx.length;
      geo.setDrawRange(0, 0);
      return m;
    }
    const rows = [];
    for (let k = 0; k < ROWS; k++) {
      const y = 0.1 + (k * (HB - 0.16)) / (ROWS - 1),
        pts = [],
        from = Math.random() * Math.PI * 2; // each row starts somewhere else
      for (let j = 0; j < N * 12; j++) {
        const t = from + (j / (N * 12)) * Math.PI * 2,
          r = radiusAt(y) + 0.028 * Math.cos((N / 2) * (t - from) + k * Math.PI);
        pts.push(new T.Vector3(Math.cos(t) * r, y + Math.sin(t * 3 + k) * 0.003, Math.sin(t) * r));
      }
      const tone = new T.Color(TONES[k % TONES.length]).offsetHSL(
        (Math.random() - 0.5) * 0.012,
        (Math.random() - 0.5) * 0.06,
        (Math.random() - 0.5) * 0.04,
      );
      const row = strip(pts, ((HB - 0.16) / (ROWS - 1)) * 0.9, 0.016, strawMat(tone.getHex(), 8), true);
      basket.add(row);
      rows.push(row);
    }
    await breath();
    if (halted()) return;
    // III) the braided rim and the wrapped handle: two strands twisted round a path
    function rope(pathFn, turns, r, mat, closed) {
      return [0, Math.PI].map((phase) => {
        const pts = [];
        for (let j = 0; j <= 500; j++) {
          const u = j / 500,
            p = pathFn(u),
            q = pathFn(Math.min(1, u + 0.001)),
            tan = q.clone().sub(p).normalize();
          const side = new T.Vector3(0, 1, 0).cross(tan).normalize();
          if (side.lengthSq() < 0.1) side.set(1, 0, 0);
          const up = tan.clone().cross(side).normalize(),
            w = u * turns * Math.PI * 2 + phase;
          pts.push(
            p
              .clone()
              .add(side.multiplyScalar(Math.cos(w) * r))
              .add(up.multiplyScalar(Math.sin(w) * r)),
          );
        }
        const m = tube(new T.CatmullRomCurve3(pts, !!closed), 1100, r * 0.95, mat, closed);
        basket.add(m);
        return m;
      });
    }
    const braid = rope(
      (u) =>
        new T.Vector3(Math.cos(u * Math.PI * 2) * (RT + 0.012), HB + 0.05, Math.sin(u * Math.PI * 2) * (RT + 0.012)),
      78,
      0.036,
      strawMat(0xb98a50, 3),
      true,
    );
    await breath();
    if (halted()) return;
    const handle = rope(
      (u) => {
        const f = Math.PI * u;
        return new T.Vector3(Math.cos(f) * RT * 0.96, HB + 0.05 + Math.sin(f) * 1.05, 0);
      },
      34,
      0.042,
      strawMat(0xb48651, 3),
    );
    await breath();
    if (halted()) return;
    // the floor the pieces rest on: woven from the same straw as the basket, a coil wound from the centre and
    // stitched across with wraps (the way a coiled basket base is made), drawn once on a canvas: its colour and its bump
    const BED_Y = 0.8,
      BED_R = radiusAt(0.8) - 0.03;
    const dome = (x, z) => {
      const r = Math.min(1, Math.hypot(x, z));
      return 0.025 * (1 - r * r);
    }; // a woven floor sits almost flat
    // where a piece rests (world x, z): on the woven floor
    const restY = (x, z) => BED_Y + dome(x / (BED_R * OVAL.x), z / (BED_R * OVAL.z));
    const bed = (function () {
      const S = 1024,
        c = document.createElement('canvas');
      c.width = c.height = S;
      const g = c.getContext('2d'),
        TURNS = 22,
        PITCH = (S / 2 - 10) / TURNS,
        END = TURNS * Math.PI * 2;
      const at = (a) => {
        const r = 6 + (a / (Math.PI * 2)) * PITCH;
        return [S / 2 + Math.cos(a) * r, S / 2 + Math.sin(a) * r, r];
      };
      const coil = (width, style) => {
        g.beginPath();
        g.moveTo(...at(0).slice(0, 2));
        for (let a = 0.02; a <= END; a += 0.02) g.lineTo(...at(a).slice(0, 2));
        g.lineWidth = width;
        g.strokeStyle = style;
        g.lineCap = 'round';
        g.stroke();
      };
      g.fillStyle = '#5e4022';
      g.fillRect(0, 0, S, S); // the shadow between two turns of the coil
      coil(PITCH * 0.94, '#a3773f');
      coil(PITCH * 0.6, '#bf8f55');
      coil(PITCH * 0.2, 'rgba(255,238,205,.32)'); // a round strand: dark sides, lit crown
      // fine fibres along the strand
      for (let i = 0; i < 2600; i++) {
        const a = Math.random() * END,
          [x, y, r] = at(a),
          off = (Math.random() - 0.5) * PITCH * 0.8,
          d = 4 + Math.random() * 14;
        const nx = Math.cos(a),
          ny = Math.sin(a),
          tx = -ny,
          ty = nx;
        g.strokeStyle =
          Math.random() < 0.6
            ? 'rgba(80,52,24,' + (0.08 + Math.random() * 0.14) + ')'
            : 'rgba(255,240,215,' + (0.08 + Math.random() * 0.14) + ')';
        g.lineWidth = 0.6 + Math.random() * 0.9;
        g.beginPath();
        g.moveTo(x + nx * off, y + ny * off);
        g.lineTo(x + nx * off + tx * d * (r > 30 ? 1 : 0.3), y + ny * off + ty * d * (r > 30 ? 1 : 0.3));
        g.stroke();
      }
      // the wraps that stitch each turn to the one inside it, every few centimetres, staggered from turn to turn
      for (let a = Math.PI * 2; a <= END;) {
        const [x, y, r] = at(a),
          nx = Math.cos(a),
          ny = Math.sin(a),
          tx = -ny * 2.4,
          ty = nx * 2.4;
        g.lineCap = 'butt';
        g.strokeStyle = 'rgba(70,45,20,.55)';
        g.lineWidth = 5;
        g.beginPath();
        g.moveTo(x - nx * PITCH * 0.95, y - ny * PITCH * 0.95);
        g.lineTo(x + nx * PITCH * 0.45, y + ny * PITCH * 0.45);
        g.stroke();
        g.strokeStyle = 'rgba(214,172,112,.9)';
        g.lineWidth = 3;
        g.beginPath();
        g.moveTo(x - nx * PITCH * 0.9 + tx, y - ny * PITCH * 0.9 + ty);
        g.lineTo(x + nx * PITCH * 0.4 + tx, y + ny * PITCH * 0.4 + ty);
        g.stroke();
        a += 52 / r;
      }
      const map = new T.CanvasTexture(c);
      map.encoding = T.sRGBEncoding;
      map.anisotropy = renderer.capabilities.getMaxAnisotropy();
      const bump = map.clone();
      bump.encoding = T.LinearEncoding;
      bump.needsUpdate = true;
      const geo = new T.CircleGeometry(1, 96);
      geo.rotateX(-Math.PI / 2);
      const p = geo.attributes.position;
      for (let i = 0; i < p.count; i++) p.setY(i, dome(p.getX(i), p.getZ(i)));
      geo.computeVertexNormals();
      // the same kind of material as the straw of the walls (and so the same shader program)
      const m = new T.Mesh(
        geo,
        new T.MeshStandardMaterial({
          map,
          bumpMap: bump,
          bumpScale: 0.02,
          roughness: 0.74,
          metalness: 0,
          envMapIntensity: 0.35,
        }),
      );
      m.receiveShadow = true;
      m.scale.set(BED_R, 1, BED_R);
      m.position.y = BED_Y;
      m.visible = false;
      basket.add(m);
      return m;
    })();

    await breath();
    if (halted()) return;
    // ---------- IV) what goes in ----------
    // a soft contact shadow under each cut-out, so nothing floats
    const blob = (function () {
      const c = document.createElement('canvas');
      c.width = c.height = 64;
      const g = c.getContext('2d');
      const r = g.createRadialGradient(32, 32, 2, 32, 32, 32);
      r.addColorStop(0, 'rgba(40,25,10,.55)');
      r.addColorStop(1, 'rgba(40,25,10,0)');
      g.fillStyle = r;
      g.fillRect(0, 0, 64, 64);
      return new T.CanvasTexture(c);
    })();
    // the shop's cut-outs: [file, x (× rim radius), (unused: they rest on the woven floor), z, height] — bottles at the back, the cake in front
    const PIECES = [
      ['pomegranate-juice-500ml', 0.06, 0.76, -0.5, 0.68],
      ['fresh-orange-juice-500ml', 0.5, 0.72, -0.4, 0.56],
      ['wild-thyme-honey-250g', -0.2, 0.66, -0.14, 0.46],
      ['homemade-strawberry-jam-300g', 0.24, 0.66, -0.16, 0.46],
      ['mini-chocolate-fudge-cake', -0.02, 0.6, 0.34, 0.46],
      ['chocolate-chip-cookies-6', 0.26, 0.6, 0.2, 0.34],
      ['medjool-dates-500g', -0.4, 0.6, -0.04, 0.4],
      ['pistachio-maamoul-8', 0.74, 0.6, -0.12, 0.34],
    ];
    const loader = new T.TextureLoader();
    const pieces = PIECES.map((p, i) => {
      const mat = new T.MeshBasicMaterial({ transparent: true, alphaTest: 0.35, toneMapped: false });
      const mesh = new T.Mesh(new T.PlaneGeometry(1, 1), mat);
      const px = p[1] * RT * OVAL.x,
        pz = p[3] * OVAL.z; // each one rests on the woven floor where it stands
      mesh.userData = {
        x: px,
        y: restY(px, pz) - 0.03,
        z: pz,
        h: p[4] * 1.3,
        i,
        spin: (i % 2 ? 1 : -1) * (0.18 + (i % 3) * 0.06),
      };
      mesh.visible = false;
      scene.add(mesh);
      const shade = new T.Mesh(
        new T.PlaneGeometry(1, 1),
        new T.MeshBasicMaterial({ map: blob, transparent: true, depthWrite: false, opacity: 0 }),
      );
      shade.rotation.x = -Math.PI / 2;
      shade.position.set(mesh.userData.x, mesh.userData.y + 0.03, mesh.userData.z);
      scene.add(shade);
      mesh.userData.shade = shade;
      loader.load(CUTOUTS + p[0] + '.webp', (tex) => {
        tex.encoding = T.sRGBEncoding;
        tex.anisotropy = 8;
        mat.map = tex;
        mat.needsUpdate = true;
        mesh.userData.aspect = tex.image.width / tex.image.height;
      });
      return mesh;
    });

    // photo-scanned food: [model, x, (unused: they rest on the woven floor), z, longest side, turn] — 1 unit ≈ 16 cm (the basket is about 45 cm wide)
    const SOLIDS = [
      ['croissant', -0.62, 0.86, 0.34, 0.6, 0.7],
      ['croissant', -0.34, 0.9, 0.5, 0.56, -0.5],
      ['food_apple_01', -0.98, 0.82, 0, 0.36, 0],
      ['food_apple_01', -0.84, 0.84, -0.24, 0.35, 1.4],
      ['food_pomegranate_01', 0.5, 0.84, 0.46, 0.42, 0.3],
      ['food_pomegranate_01', 0.78, 0.82, 0.26, 0.4, 2],
      ['food_lime_01', 0.94, 0.84, -0.06, 0.26, 0],
      ['food_lime_01', 0.76, 0.86, -0.18, 0.25, 1],
      ['food_lime_01', 1.02, 0.82, 0.14, 0.25, 2.2],
      ['food_apple_01', 0.2, 0, 0.72, 0.36, 0.8],
      ['food_apple_01', -1.04, 0, 0.4, 0.35, 2.4],
      ['croissant', 0.5, 0, 0.02, 0.54, 1.3],
      ['food_pomegranate_01', 1.06, 0, -0.42, 0.4, 1.1],
      ['food_lime_01', 0.1, 0, 0.9, 0.25, 0.4],
      ['food_lime_01', 1.12, 0, 0.5, 0.25, 1.7],
    ];
    const gltf = T.GLTFLoader ? new T.GLTFLoader() : null,
      cache = {};
    // a loaded model, scaled to its real size, standing on its base, centred
    const fit = (m, size) => {
      m.traverse((o) => {
        if (o.isMesh) o.castShadow = o.receiveShadow = true;
      });
      const box = new T.Box3().setFromObject(m),
        dim = box.getSize(new T.Vector3()),
        mid = box.getCenter(new T.Vector3());
      const k = size / Math.max(dim.x, dim.y, dim.z);
      m.scale.setScalar(k);
      m.position.set(-mid.x * k, -box.min.y * k, -mid.z * k);
      return m;
    };
    const solids = SOLIDS.map((s, i) => {
      const g = new T.Group();
      g.visible = false;
      scene.add(g);
      g.userData = { x: s[1], y: restY(s[1], s[3]) - 0.02, z: s[3], turn: s[5], i, ready: false }; // resting on the woven floor
      if (gltf) {
        const url = MODELS + s[0] + '/' + s[0] + '.gltf';
        (cache[url] =
          cache[url] ||
          new Promise((ok) =>
            gltf.load(
              url,
              (r) => ok(r.scene),
              undefined,
              () => ok(null),
            ),
          )).then((src) => {
          if (!src || stopped) return;
          g.add(fit(src.clone(true), s[4]));
          g.userData.ready = true;
        });
      }
      return g;
    });

    // the roses: a photograph of seven red roses, cut out of its wall (public/models/hero/roses.webp, Unsplash licence)
    // it stands at the back left, its stems hidden in the basket, and always faces the camera like the other cut-outs
    const bouquet = new T.Group();
    scene.add(bouquet);
    bouquet.userData = { x: -0.56 * RT * OVAL.x, y: 0.72, z: -0.36 * OVAL.z };
    bouquet.visible = false;
    const roseMat = new T.MeshBasicMaterial({ transparent: true, alphaTest: 0.4, toneMapped: false });
    const rosePhoto = new T.Mesh(new T.PlaneGeometry(1, 1), roseMat);
    bouquet.add(rosePhoto);
    loader.load(MODELS + 'roses.webp', (tex) => {
      tex.encoding = T.sRGBEncoding;
      tex.anisotropy = 8;
      roseMat.map = tex;
      roseMat.needsUpdate = true;
      const h = 1.28,
        w = (h * tex.image.width) / tex.image.height;
      rosePhoto.scale.set(w, h, 1);
      rosePhoto.position.y = h / 2; // its foot on the bed of the basket
      bouquet.userData.ready = true;
    });

    await breath();
    if (halted()) return;
    // ---------- V) the ribbon: burgundy satin, both halves run round from the back and meet at the front ----------
    const satin = new T.MeshStandardMaterial({
      color: color('#5a1420'),
      roughness: 0.38,
      metalness: 0,
      envMapIntensity: 0.6,
      side: T.DoubleSide,
    });
    if (satin.sheen !== undefined) satin.sheen = new T.Color(0x8a3a44);
    const BY = HB * 0.52,
      BR = radiusAt(BY) + 0.05;
    const half = (from, to) => {
      const pts = [];
      for (let j = 0; j <= 160; j++) {
        const a = from + ((to - from) * j) / 160;
        pts.push(new T.Vector3(Math.cos(a) * BR, BY, Math.sin(a) * BR));
      }
      return strip(pts, 0.085, 0.008, satin, false);
    };
    const bandL = half(-Math.PI / 2, Math.PI / 2 - 0.02),
      bandR = half(-Math.PI / 2, -Math.PI * 1.5 + 0.02);
    basket.add(bandL, bandR);
    const bow = new T.Group();
    bow.position.set(0, BY, BR + 0.02);
    bow.scale.set(1 / OVAL.x, 1, 1 / OVAL.z);
    basket.add(bow);
    // a real ribbon is a flat band: its width runs across the curve, so the light rolls over the satin
    function flatRibbon(pts, segs, width, twist, dir) {
      const curve = new T.CatmullRomCurve3(pts),
        pos = [],
        uv = [],
        idx = [];
      for (let i = 0; i <= segs; i++) {
        const u = i / segs,
          p = curve.getPointAt(u),
          tan = curve.getTangentAt(u);
        const w = dir.clone().applyAxisAngle(tan, twist * Math.sin(u * Math.PI));
        w.sub(tan.clone().multiplyScalar(w.dot(tan))).normalize();
        const h = width * 0.5 * (1 - 0.12 * Math.sin(u * Math.PI)); // a little pinched where it is folded
        pos.push(p.x + w.x * h, p.y + w.y * h, p.z + w.z * h, p.x - w.x * h, p.y - w.y * h, p.z - w.z * h);
        uv.push(u, 1, u, 0);
        if (i < segs) {
          const a = i * 2;
          idx.push(a, a + 1, a + 2, a + 2, a + 1, a + 3);
        }
      }
      const geo = new T.BufferGeometry();
      geo.setAttribute('position', new T.Float32BufferAttribute(pos, 3));
      geo.setAttribute('uv', new T.Float32BufferAttribute(uv, 2));
      geo.setIndex(idx);
      geo.computeVertexNormals();
      const m = new T.Mesh(geo, satin);
      m.castShadow = true;
      return m;
    }
    const UP = new T.Vector3(0, 1, 0),
      loops = [],
      tails = [];
    [1, -1].forEach((s) => {
      // out along the front, round the far end, back along the behind: the loop opens to the side, the satin faces you
      const loop = new T.Group();
      loop.add(
        flatRibbon(
          [
            new T.Vector3(0, 0, 0.02),
            new T.Vector3(s * 0.14, 0.03, 0.07),
            new T.Vector3(s * 0.29, 0.07, 0.055),
            new T.Vector3(s * 0.36, 0.07, -0.01),
            new T.Vector3(s * 0.3, 0.05, -0.07),
            new T.Vector3(s * 0.14, 0.02, -0.06),
            new T.Vector3(0, 0, -0.01),
          ],
          120,
          0.1,
          0.25 * s,
          UP,
        ),
      );
      loop.rotation.z = s * 0.32; // the loops lift, as a tied bow does
      bow.add(loop);
      loops.push(loop);
      const tail = new T.Group();
      tail.add(
        flatRibbon(
          [
            new T.Vector3(0, -0.02, 0.02),
            new T.Vector3(s * 0.05, -0.15, 0.04),
            new T.Vector3(s * 0.11, -0.3, 0.03),
            new T.Vector3(s * 0.16, -0.46, 0.015),
          ],
          60,
          0.085,
          0.7 * s,
          new T.Vector3(1, 0, 0.25),
        ),
      );
      bow.add(tail);
      tails.push(tail);
    });
    const cross = [1, -1].map((s) => {
      const m = flatRibbon(
        [
          new T.Vector3(-0.09 * s, 0.08, 0.015 + (s > 0 ? 0 : 0.01)),
          new T.Vector3(0, 0, 0.035),
          new T.Vector3(0.09 * s, -0.08, 0.015),
        ],
        20,
        0.085,
        0,
        new T.Vector3(s, 1, 0).normalize(),
      );
      bow.add(m);
      return m;
    });
    const knot = new T.Mesh(new T.CylinderGeometry(0.048, 0.048, 0.085, 32, 1, true), satin);
    knot.rotation.z = Math.PI / 2;
    knot.position.z = 0.025;
    bow.add(knot);

    // ---------- the film: [time, camera, look-at, lens]. Between two shots the camera comes back to the wide frame ----------
    const WIDE = [[0, 1.5, 7.0], [0, 0.9, 0], 26];
    const SHOTS = [
      [0.0, [0.3, 6.4, 1.9], [0, 0, 0], 20], // I   from above: the coil winds from the centre
      [2.4, [0.5, 5.2, 2.2], [0, 0.05, 0], 21],
      [3.3, ...WIDE],
      [3.9, [3.7, 0.72, 1.95], [0.75, 0.45, 0.3], 21], // II  low from the right, along the weave
      [6.6, [2.9, 0.98, 2.95], [0.5, 0.58, 0.2], 22],
      [7.5, ...WIDE],
      [8.1, [-3.2, 0.55, 2.4], [-0.4, 1.15, 0], 21], // III low from the left, looking up the handle
      [9.4, [-2.4, 0.92, 3.4], [-0.2, 1.3, 0], 23],
      [10.1, ...WIDE],
      [10.6, [0, 4.3, 4.6], [0, 0.7, 0], 22], // IV  a high angle: everything is lowered in
      [12.9, [0, 3.9, 5.1], [0, 0.75, 0], 23],
      [13.5, ...WIDE],
      [14.0, [0.45, 0.75, 3.05], [0, 0.55, 1.0], 17], // V   close on the front: the ribbon meets, the bow is tied
      [15.9, [0.2, 0.7, 3.35], [0, 0.55, 1.0], 18],
      [17.5, [0, 1.4, 6.6], [0, 0.92, 0], 25], // VI  pull back: the presentation
    ];
    const CAPTION_AT = quick
      ? [
          [0, 0],
          [9.7, 1],
          [13.8, 2],
        ]
      : [
          [0, 0],
          [3.6, 1],
          [7.8, 2],
          [10.3, 3],
          [13.8, 4],
          [16.6, -1],
        ];
    // the quick version: one still camera, a little above and to the side, the whole basket in frame
    const STILL = [0, [1.9, 2.6, 6.7], [0, 0.92, 0], 26]; // [time, camera, look-at, lens], like a shot

    const clamp01 = (v) => Math.max(0, Math.min(1, v));
    const io3 = (t) => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);
    const eo = (t) => 1 - Math.pow(1 - t, 3);
    const soft = (k) => 0.35 * k + 0.65 * io3(k); // never a dead stop between shots
    const v3 = (a) => new T.Vector3(a[0], a[1], a[2]);
    const W = (t, a, b) => clamp01((t - a) / (b - a));
    film.orbit = 0;
    film.userRot = 0;
    let dragX = null,
      vel = 0;

    function cameraAt(t) {
      let i = 0;
      while (i < SHOTS.length - 2 && t > SHOTS[i + 1][0]) i++;
      const a = quick ? STILL : SHOTS[i],
        b = quick ? STILL : SHOTS[i + 1],
        k = quick ? 0 : soft(clamp01((t - a[0]) / (b[0] - a[0])));
      const pos = v3(a[1]).lerp(v3(b[1]), k),
        look = v3(a[2]).lerp(v3(b[2]), k);
      // the close shots get a little more room where the stage is not the film's shape:
      // the wide, short hero of a desktop (up to a quarter) and the narrow one of a phone (up to a third)
      const near = pos.distanceTo(look);
      const room = camera.aspect > 1.9 ? 0.25 : camera.aspect < 1.2 ? 0.33 : 0;
      if (room && near < 6.5)
        pos
          .sub(look)
          .multiplyScalar(1 + Math.min(room, (6.5 - near) * 0.12))
          .add(look);
      // a tall, narrow frame (phones) steps back so the basket always fits
      const back = Math.max(1, 1.1 / Math.max(0.3, camera.aspect));
      if (back > 1) pos.sub(look).multiplyScalar(back).add(look);
      // the finished basket turns very slowly, and follows a drag
      const ang = film.orbit + film.userRot;
      if (ang) {
        const c = Math.cos(ang),
          s = Math.sin(ang),
          x = pos.x,
          z = pos.z;
        pos.x = x * c + z * s;
        pos.z = -x * s + z * c;
      }
      if (!quick) {
        pos.x += Math.sin(t * 0.7) * 0.012;
        pos.y += Math.sin(t * 0.53 + 1) * 0.008;
      } // a breath of hand-held drift, never a shake
      camera.position.copy(pos);
      camera.fov = a[3] + (b[3] - a[3]) * k;
      camera.updateProjectionMatrix();
      camera.lookAt(look);
    }

    function update(t) {
      // I
      const ck = eo(W(t, 0.25, 2.6));
      reveal(coil, ck);
      disc.scale.set(Math.max(0.001, ck), 1, Math.max(0.001, ck));
      // II
      stakes.forEach((s, i) => reveal(s, eo(W(t, 2.5 + (i % 15) * 0.03, 3.3 + (i % 15) * 0.03))));
      rows.forEach((row, k) => reveal(row, io3(W(t, 3.4 + k * 0.16, 4.1 + k * 0.16))));
      // III
      braid.forEach((m) => reveal(m, io3(W(t, 7.3, 8.3))));
      handle.forEach((m) => reveal(m, io3(W(t, 8.2, 9.6))));
      const fk = eo(W(t, 9.7, 10.5));
      bed.visible = fk > 0;
      bed.scale.set(BED_R * Math.max(0.001, fk), 1, BED_R * Math.max(0.001, fk));
      bed.rotation.y = (1 - fk) * 1.4; // it winds out from the centre
      // IV: the bouquet first, lowered in upright, then each piece in its turn, settling with a little weight
      const bk = W(t, 10.5, 11.5),
        be = eo(bk);
      bouquet.visible = bk > 0 && !!bouquet.userData.ready;
      bouquet.position.set(bouquet.userData.x, bouquet.userData.y + Math.pow(1 - be, 2.2) * 2.4, bouquet.userData.z);
      bouquet.rotation.set(
        0,
        0,
        (1 - be) * 0.12 + (bk > 0.7 ? (Math.sin(((bk - 0.7) / 0.3) * Math.PI * 2) * 0.03 * (1 - bk)) / 0.3 : 0),
      ); // a little sway as it settles
      rosePhoto.quaternion.copy(bouquet.quaternion).invert().multiply(camera.quaternion); // the photo faces the camera
      rosePhoto.rotateZ(bouquet.rotation.z);
      solids.forEach((g) => {
        const d = g.userData,
          k = W(t, 11.0 + d.i * 0.08, 11.6 + d.i * 0.08),
          e = eo(k);
        g.visible = k > 0 && d.ready;
        if (!g.visible) return;
        g.position.set(d.x, d.y + Math.pow(1 - e, 2.2) * 2.0, d.z);
        g.rotation.set(
          k > 0.75 ? (Math.sin(((k - 0.75) / 0.25) * Math.PI * 2) * 0.06 * (1 - k)) / 0.25 : (1 - e) * 0.3,
          d.turn + (1 - e) * 1.2,
          0,
        );
      });
      pieces.forEach((m) => {
        const d = m.userData,
          k = W(t, 10.9 + d.i * 0.16, 11.55 + d.i * 0.16);
        d.shade.material.opacity = d.aspect ? eo(clamp01((k - 0.5) * 2)) * 0.5 : 0;
        d.shade.scale.set(d.h * (d.aspect || 1) * 1.05, 0.28, 1);
        m.visible = k > 0 && !!d.aspect;
        if (!m.visible) return;
        const e = eo(k),
          drop = Math.pow(1 - e, 2.2) * 2.2;
        const settle = k > 0.72 ? (Math.sin(((k - 0.72) / 0.28) * Math.PI * 2) * 0.035 * (1 - k)) / 0.28 : 0;
        m.scale.set(d.h * d.aspect, d.h, 1);
        m.position.set(d.x + Math.sign(d.x || 1) * (1 - e) * 0.25, d.y + d.h * 0.5 + drop, d.z);
        m.quaternion.copy(camera.quaternion); // a cut-out always faces the camera
        m.rotateZ(d.spin * Math.pow(1 - e, 2) + settle);
      });
      // V
      const band = io3(W(t, 13.9, 14.9));
      reveal(bandL, band);
      reveal(bandR, band);
      cross.forEach((m, i) =>
        m.scale.setScalar(Math.max(0.001, eo(W(t, 14.85 + i * 0.12, 15.1 + i * 0.12)) * (1 - eo(W(t, 15.3, 15.7))))),
      );
      const lk = W(t, 15.1, 15.9),
        le = eo(lk);
      loops.forEach((g) => g.scale.setScalar(Math.max(0.001, le * (1 + Math.sin(lk * Math.PI) * 0.06))));
      knot.scale.set(
        Math.max(0.001, eo(W(t, 15.0, 15.35))),
        Math.max(0.001, eo(W(t, 15.0, 15.35))),
        Math.max(0.001, eo(W(t, 15.0, 15.35)) * 0.62),
      );
      const tk = W(t, 15.5, 17.4);
      tails.forEach((g, i) => {
        g.visible = tk > 0;
        g.rotation.z = Math.sin(tk * Math.PI * 3.2) * 0.16 * (1 - tk) * (i ? -1 : 1);
        g.scale.y = Math.max(0.001, eo(clamp01(tk * 3)));
      });
      // VI: one warm pass of light
      const sw = W(t, 16.4, 17.6);
      sweep.intensity = Math.sin(sw * Math.PI) * 1.4;
      sweep.position.set(-4 + sw * 8, 3, 3);
      sweep.target.position.set(-0.6 + sw * 1.2, 0.6, 0);
    }

    // drag sideways to turn the finished basket (vertical moves keep scrolling the page)
    canvas.addEventListener(
      'pointerdown',
      (e) => {
        if (!film.done) return;
        dragX = e.clientX;
        canvas.classList.add('turning');
      },
      { signal },
    );
    addEventListener(
      'pointermove',
      (e) => {
        if (dragX === null) return;
        vel = (e.clientX - dragX) * 0.004;
        film.userRot -= vel;
        dragX = e.clientX;
      },
      { signal },
    );
    const release = () => {
      dragX = null;
      canvas.classList.remove('turning');
    };
    addEventListener('pointerup', release, { signal });
    addEventListener('pointercancel', release, { signal });

    function resize() {
      const w = heroStage.clientWidth,
        h = heroStage.clientHeight;
      if (w < 10 || h < 10) return;
      renderer.setSize(w, h, false);
      camera.aspect = w / h;
      camera.updateProjectionMatrix();
    }
    const ro = new ResizeObserver(resize);
    ro.observe(heroStage);
    resize();
    let visible = true;
    // the quick version begins only when its stage is really on screen, so it is never missed
    const seen = new IntersectionObserver(
      (e) => {
        visible = e[0].isIntersecting;
      },
      quick ? { threshold: 0.35 } : { rootMargin: '100px 0px' },
    );
    seen.observe(quick ? heroStage : section);
    cleanups.push(() => {
      ro.disconnect();
      seen.disconnect();
      scene.traverse((o) => {
        // give the memory back: every geometry, material and texture
        if (o.geometry) o.geometry.dispose();
        [].concat(o.material || []).forEach((m) => {
          Object.values(m).forEach((v) => v && v.isTexture && v.dispose());
          m.dispose();
        });
      });
      if (scene.environment) scene.environment.dispose();
      renderer.dispose();
      canvas.remove();
    });

    // switch: the 3D basket takes the stage, the still lifes step aside (kept in the page as the fallback)
    section.classList.add('is-3d');

    // the film starts once the opening veil has lifted; it waits while the hero is off screen or paused
    const veil = document.getElementById('maison-veil');
    const startAt = !quick && veil && !veil.classList.contains('veil-pass') ? 1900 : 0; // page time; moving between pages has no wait
    const prepare = () => {
      const all = [bed, bouquet, ...solids, ...pieces],
        was = all.map((o) => o.visible);
      all.forEach((o) => {
        o.visible = true;
      });
      try {
        renderer.compile(scene, camera);
      } catch {
        /* only a head start: drawing still works without it */
      }
      all.forEach((o, i) => {
        o.visible = was[i];
      });
    };
    await breath();
    if (halted()) return;
    prepare();
    let last = performance.now(),
      shot = null,
      warm = false,
      idle = 0;
    // a slow graphics chip: fewer pixels rather than a jerky film (measured each second, only ever stepping down)
    let ratio = renderer.getPixelRatio(),
      frames = 0,
      since = last;
    (function frame(now) {
      if (stopped) return;
      requestAnimationFrame(frame);
      const dt = Math.min(0.1, (now - last) / 1000);
      last = now; // real time down to 10 frames a second
      if (!visible || now < startAt) {
        since = now;
        frames = 0;
        return;
      }
      frames++;
      if (now - since > 1000) {
        if (frames < 24 && ratio > 1) {
          ratio = Math.max(1, ratio - 0.25);
          renderer.setPixelRatio(ratio);
        }
        frames = 0;
        since = now;
      }
      if (film.paused) {
        /* held */
      } else if (hooks.progress) {
        // follows the scroll: the making runs over 4 % → 84 % of the section, the clock eases toward it
        const target = clamp01((hooks.progress() - 0.04) / 0.8) * LENGTH;
        film.clock += (target - film.clock) * Math.min(1, dt * 7);
        if (Math.abs(target - film.clock) < 0.002) film.clock = target;
        if (film.clock < LENGTH && film.done) {
          film.done = false;
          film.userRot = 0;
        }
      } else film.clock = Math.min(LENGTH, film.clock + dt);
      const t = film.clock * (DURATION / LENGTH); // the film's own time
      // once, before the filling: everything that goes in is prepared for the graphics chip, so the pieces do not stutter as they land
      if (!warm && t > 9) {
        warm = true;
        prepare();
      } // again for the scanned models that arrived after the first time
      if (t >= DURATION) {
        if (!film.done) {
          film.done = true;
          if (hooks.onDone) hooks.onDone();
        }
        if (!film.paused && !hooks.progress) film.orbit += dt * 0.06; // led by the scroll, it turns only when dragged
        if (dragX === null) {
          vel *= 0.94;
          film.userRot -= vel;
        }
      }
      // the caption and the progress line: the caption only when it changes, the line straight on the element
      let c = -1;
      CAPTION_AT.forEach(([at, i]) => {
        if (t >= at) c = i;
      });
      if (c !== shot) {
        shot = c;
        if (hooks.onShot) hooks.onShot(c);
      }
      if (hooks.bar) hooks.bar.style.transform = 'scaleX(' + (t / DURATION).toFixed(4) + ')';
      if (film.done && dragX === null && Math.abs(vel) < 0.0005 && ++idle % 3) return;
      try {
        update(t);
        cameraAt(t);
        renderer.render(scene, camera);
      } catch {
        section.classList.remove('is-3d');
        fallback();
        stop();
      }
    })(last);
  }

  return stop;
}
