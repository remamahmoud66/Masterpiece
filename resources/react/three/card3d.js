/* The card, written in front of you (home page, #spin "The atelier").
 *
 * A real 3D greeting card follows the scroll through the section's three steps:
 *   01 Choose your card              — the card turns over and shows its printed face
 *   02 Write it in your hand         — the words are written letter by letter while a pen moves with them
 *                                      (handwriting font: Caveat in English, Aref Ruqaa in Arabic, written right to left)
 *   03 Sealed as a QR on the wrapping — a kraft tag with a real QR code slides in and a scan line passes over it
 * Drag sideways to turn it. It replaces the picture basket only where WebGL works and motion is allowed;
 * otherwise the section stays as it was. Three.js is shared with the weaving hero (loaded once).
 *
 * React: mountCard(section) starts it and returns stop(), which the page calls when it closes (pages/home/Atelier.jsx).
 */
import loadScript from '../lib/loadScript.js';

export default function mountCard(spin) {
  const ctrl = new AbortController(); // React stops the scene when the page closes: every listener, observer and frame ends
  const signal = ctrl.signal;
  const cleanups = [];
  let stopped = false;
  const stop = () => {
    stopped = true;
    ctrl.abort();
    cleanups.forEach((f) => f());
  };
  (function run() {
    const stage = spin && spin.querySelector('.spin-scene');
    if (!spin || !stage) return;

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
    if (reduce || weak || !gl) return;

    const ar = document.documentElement.lang === 'ar';
    const css = getComputedStyle(document.documentElement);
    const ACCENT = css.getPropertyValue('--accent').trim() || '#9b4433';
    const INK = '#241a12'; // calligraphy ink (iron-gall brown-black): written with a reed pen, not printed
    const LINES = ar
      ? ['صباح الخير يا لينا،', 'قهوتك اليوم عليّ،', 'استمتعي بكل رشفة', 'وكل لقمة.', '— سارة']
      : ['Dear Lina,', 'Good morning, sunshine.', 'Coffee is on me today,', 'enjoy every sip.', '— Sara'];

    const load = loadScript; // shared with the hero: each library is loaded once
    const io = new IntersectionObserver(
      async function (entries) {
        if (!entries.some((e) => e.isIntersecting)) return;
        io.disconnect();
        try {
          if (!window.THREE) await load('/vendor/three/three.min.js');
          if (!window.qrcode) await load('/vendor/qrcode/qrcode.min.js');
          if (document.fonts)
            await Promise.all([
              document.fonts.load('92px Caveat'),
              document.fonts.load('80px "Aref Ruqaa"'),
              document.fonts.load('500 26px Manrope'),
            ]);
          if (!stopped) start();
        } catch {
          /* the picture section stays */
        }
      },
      { rootMargin: '700px 0px' },
    );
    io.observe(spin);
    cleanups.push(() => io.disconnect());

    function start() {
      const T = window.THREE;
      const canvas = document.createElement('canvas');
      canvas.className = 'spin-3d';
      canvas.setAttribute('aria-hidden', 'true');
      stage.appendChild(canvas);
      let renderer;
      try {
        renderer = new T.WebGLRenderer({ canvas, antialias: true, alpha: true });
      } catch {
        canvas.remove();
        return;
      }
      renderer.setPixelRatio(Math.min(devicePixelRatio, 2));
      renderer.outputEncoding = T.sRGBEncoding;
      renderer.toneMapping = T.ACESFilmicToneMapping;
      renderer.shadowMap.enabled = true;
      renderer.shadowMap.type = T.PCFSoftShadowMap;
      renderer.setClearColor(0, 0);

      const scene = new T.Scene();
      const camera = new T.PerspectiveCamera(30, 1, 0.1, 50);
      scene.add(new T.HemisphereLight(0xffffff, 0xb8b2aa, 0.85));
      const key = new T.DirectionalLight(0xfff4e6, 1.05);
      key.position.set(-2.5, 4, 3.5);
      key.castShadow = true;
      key.shadow.mapSize.set(1024, 1024);
      key.shadow.radius = 4;
      key.shadow.bias = -0.0008;
      Object.assign(key.shadow.camera, { left: -2, right: 2, top: 2, bottom: -2 });
      scene.add(key);
      const ground = new T.Mesh(new T.PlaneGeometry(12, 12), new T.ShadowMaterial({ opacity: 0.12 }));
      ground.position.z = -0.12;
      ground.receiveShadow = true;
      scene.add(ground);

      // ---------- the card: a thick sheet of paper; its face is a canvas we write on ----------
      const W = 1024,
        H = 1434;
      const face = document.createElement('canvas');
      face.width = W;
      face.height = H;
      const fx = face.getContext('2d');
      const faceTex = new T.CanvasTexture(face);
      faceTex.encoding = T.sRGBEncoding;
      faceTex.anisotropy = 8;
      const paper = new T.MeshStandardMaterial({ color: new T.Color(0xf6f4ef).convertSRGBToLinear(), roughness: 0.9 });

      // cotton paper: a fine fibre grain, drawn once and reused under the writing
      const grain = document.createElement('canvas');
      grain.width = W;
      grain.height = H;
      (function () {
        const g = grain.getContext('2d');
        g.fillStyle = '#fbf9f4';
        g.fillRect(0, 0, W, H);
        for (let i = 0; i < 9000; i++) {
          g.fillStyle = 'rgba(120,105,85,' + Math.random() * 0.05 + ')';
          g.fillRect(Math.random() * W, Math.random() * H, 1 + Math.random() * 2, 1);
        }
        for (let i = 0; i < 300; i++) {
          g.strokeStyle = 'rgba(140,125,100,' + (0.03 + Math.random() * 0.05) + ')';
          g.lineWidth = 0.6;
          const x = Math.random() * W,
            y = Math.random() * H;
          g.beginPath();
          g.moveTo(x, y);
          g.quadraticCurveTo(x + 6, y + 4, x + 10 + Math.random() * 18, y + (Math.random() - 0.5) * 10);
          g.stroke();
        }
        const v2 = g.createRadialGradient(W / 2, H / 2, 260, W / 2, H / 2, 920);
        v2.addColorStop(0, 'rgba(255,255,255,0)');
        v2.addColorStop(1, 'rgba(120,105,85,.08)');
        g.fillStyle = v2;
        g.fillRect(0, 0, W, H);
      })();

      // hand-torn (deckled) edges: the sheet's outline wanders a little, like handmade cotton paper
      const deckle = document.createElement('canvas');
      deckle.width = 512;
      deckle.height = 717;
      (function () {
        const d = deckle.getContext('2d'),
          m = 10,
          w = 512,
          h = 717,
          jag = () => (Math.random() - 0.5) * 7;
        d.fillStyle = '#000';
        d.fillRect(0, 0, w, h);
        d.fillStyle = '#fff';
        d.beginPath();
        for (let x = m; x <= w - m; x += 6) d.lineTo(x, m + jag());
        for (let y = m; y <= h - m; y += 6) d.lineTo(w - m + jag(), y);
        for (let x = w - m; x >= m; x -= 6) d.lineTo(x, h - m + jag());
        for (let y = h - m; y >= m; y -= 6) d.lineTo(m + jag(), y);
        d.closePath();
        d.filter = 'blur(1px)';
        d.fill();
      })();
      const deckleTex = new T.CanvasTexture(deckle);

      // gold foil: the border and the bow are metallic (they catch the light as the card turns)
      const foil = document.createElement('canvas');
      foil.width = W;
      foil.height = H;
      const bowPath = new Path2D(
        'M0 40 C -30 -12, -98 -8, -80 31 C -67 59, -26 51, 0 40 C 26 51, 67 59, 80 31 C 98 -8, 30 -12, 0 40 Z M-2 44 C -10 72, -27 97, -46 118 M2 44 C 10 72, 27 97, 46 118',
      );
      function drawFoil(c, gold) {
        c.save();
        c.strokeStyle = gold;
        c.lineWidth = 3;
        c.strokeRect(62, 62, W - 124, H - 124);
        c.lineWidth = 1.2;
        c.strokeRect(76, 76, W - 152, H - 152);
        c.translate(W / 2, 150);
        c.scale(0.75, 0.75);
        c.lineWidth = 7;
        c.lineCap = 'round';
        c.lineJoin = 'round';
        c.stroke(bowPath);
        c.beginPath();
        c.arc(0, 40, 9, 0, Math.PI * 2);
        c.fillStyle = gold;
        c.fill();
        c.restore();
      }
      (function () {
        const f = foil.getContext('2d');
        f.fillStyle = '#000';
        f.fillRect(0, 0, W, H);
        drawFoil(f, '#fff');
      })();
      const foilTex = new T.CanvasTexture(foil);
      const roughC = document.createElement('canvas');
      roughC.width = W;
      roughC.height = H;
      (function () {
        const f = roughC.getContext('2d');
        f.fillStyle = '#e6e6e6';
        f.fillRect(0, 0, W, H);
        drawFoil(f, '#3a3a3a');
      })();
      const roughTex = new T.CanvasTexture(roughC);

      const back = document.createElement('canvas');
      back.width = 512;
      back.height = 717;
      (function () {
        const b = back.getContext('2d');
        b.drawImage(grain, 0, 0, 512, 717);
        b.fillStyle = '#9a948c';
        b.font = '500 18px Manrope';
        b.textAlign = 'center';
        if ('letterSpacing' in b) b.letterSpacing = '6px';
        b.fillText('SALLA', 256, 640);
      })();
      const backTex = new T.CanvasTexture(back);
      backTex.encoding = T.sRGBEncoding;
      const front = new T.Mesh(
        new T.PlaneGeometry(1, 1.4),
        new T.MeshStandardMaterial({
          map: faceTex,
          alphaMap: deckleTex,
          alphaTest: 0.5,
          metalnessMap: foilTex,
          metalness: 1,
          roughnessMap: roughTex,
          roughness: 1,
        }),
      );
      const rear = new T.Mesh(
        new T.PlaneGeometry(1, 1.4),
        new T.MeshStandardMaterial({ map: backTex, alphaMap: deckleTex, alphaTest: 0.5, roughness: 0.92 }),
      );
      rear.rotation.y = Math.PI;
      rear.position.z = -0.006;
      // shadows follow the torn outline too
      const shadowDepth = new T.MeshDepthMaterial({
        depthPacking: T.RGBADepthPacking,
        alphaMap: deckleTex,
        alphaTest: 0.5,
      });
      front.customDepthMaterial = rear.customDepthMaterial = shadowDepth;
      front.castShadow = rear.castShadow = true;
      const card = new T.Group();
      card.add(front, rear);
      const holder = new T.Group();
      holder.add(card);
      scene.add(holder);

      // the printed face (fixed) + the handwriting (grows with the scroll)
      const font = ar ? '70px "Aref Ruqaa"' : '78px Caveat';
      const lineH = ar ? 140 : 128,
        top = 470,
        left = 110,
        right = W - 110;
      const total = LINES.reduce((n, l) => n + l.length, 0);
      let written = -1;
      function drawFace(count) {
        fx.drawImage(grain, 0, 0);
        const gold = fx.createLinearGradient(0, 0, W, H);
        gold.addColorStop(0, '#b38b45');
        gold.addColorStop(0.45, '#e3c98e');
        gold.addColorStop(0.6, '#c39a52');
        gold.addColorStop(1, '#a37b3a');
        drawFoil(fx, gold);
        fx.fillStyle = '#8d877f';
        fx.font = '500 26px Manrope';
        fx.textAlign = 'center';
        if ('letterSpacing' in fx) fx.letterSpacing = '10px';
        fx.fillText(ar ? 'إلك' : 'FOR YOU', W / 2, 300);
        if ('letterSpacing' in fx) fx.letterSpacing = '0px';
        // handwriting
        fx.font = font;
        fx.fillStyle = INK;
        fx.direction = ar ? 'rtl' : 'ltr';
        fx.textAlign = ar ? 'right' : 'left';
        let left2 = count,
          pen = null;
        LINES.forEach(function (line, i) {
          if (left2 <= 0) return;
          const part = line.slice(0, Math.min(line.length, left2));
          left2 -= line.length;
          const y = top + i * lineH + (i === LINES.length - 1 ? 30 : 0);
          const x = ar ? right : left;
          fx.fillText(part, x, y);
          const w = fx.measureText(part).width;
          pen = { x: ar ? x - w : x + w, y: y - 18 };
        });
        faceTex.needsUpdate = true;
        return pen;
      }
      let penAt = drawFace(0);

      // ---------- the pen ----------
      // a reed pen (qalam qasab), the calligrapher's pen: a cane shaft with its nodes, cut to an angled nib
      const lin = (hex) => new T.Color(hex).convertSRGBToLinear();
      const cane = new T.MeshStandardMaterial({ color: lin(0xc9a26a), roughness: 0.55, metalness: 0 });
      const pen = new T.Group();
      const shaft = new T.Mesh(new T.CylinderGeometry(0.024, 0.028, 0.92, 20), cane);
      shaft.position.y = 0.56;
      shaft.castShadow = true;
      [0.34, 0.66, 0.9].forEach(function (y) {
        // the cane's nodes, a little darker and thicker
        const node = new T.Mesh(
          new T.TorusGeometry(0.028, 0.006, 8, 24),
          new T.MeshStandardMaterial({ color: lin(0x8f6a3a), roughness: 0.6 }),
        );
        node.rotation.x = Math.PI / 2;
        node.position.y = y;
        pen.add(node);
      });
      const nib = new T.Mesh(new T.ConeGeometry(0.026, 0.16, 20), cane);
      nib.rotation.x = Math.PI;
      nib.position.y = 0.08;
      nib.scale.set(1.25, 1, 0.45);
      nib.rotation.y = 0.3;
      const wet = new T.Mesh(
        new T.ConeGeometry(0.012, 0.05, 16),
        new T.MeshStandardMaterial({ color: lin(0x241a12), roughness: 0.15 }),
      );
      wet.rotation.x = Math.PI;
      wet.position.y = 0.02;
      wet.scale.set(1.25, 1, 0.45); // the ink on the tip
      pen.add(shaft, nib, wet);
      const penTilt = new T.Group();
      penTilt.add(pen);
      penTilt.rotation.set(0.55, 0, ar ? 0.5 : -0.5);
      scene.add(penTilt);
      penTilt.scale.setScalar(0.001);

      // the ink pot (dawat): dark glass, a brass collar, glossy ink — the pen is dipped before it writes
      const ink = new T.Group();
      const pot = new T.Mesh(
        new T.CylinderGeometry(0.1, 0.12, 0.14, 40),
        new T.MeshStandardMaterial({ color: lin(0x23201d), roughness: 0.08, metalness: 0.25 }),
      );
      pot.castShadow = true;
      const collar = new T.Mesh(
        new T.TorusGeometry(0.078, 0.014, 12, 40),
        new T.MeshStandardMaterial({ color: lin(0xc9a46a), roughness: 0.25, metalness: 0.9 }),
      );
      collar.rotation.x = Math.PI / 2;
      collar.position.y = 0.074;
      const well = new T.Mesh(
        new T.CircleGeometry(0.066, 32),
        new T.MeshStandardMaterial({ color: lin(0x120c08), roughness: 0.02, metalness: 0.4 }),
      );
      well.rotation.x = -Math.PI / 2;
      well.position.y = 0.068;
      ink.add(pot, collar, well);
      ink.rotation.x = 0.55; // standing on the same tilted table as the card
      scene.add(ink);
      ink.scale.setScalar(0.001);

      // the wax seal, pressed on at the end: the house colour, the bow embossed
      const sealC = document.createElement('canvas');
      sealC.width = 256;
      sealC.height = 256;
      (function () {
        const s = sealC.getContext('2d');
        s.fillStyle = ACCENT;
        s.fillRect(0, 0, 256, 256);
        s.save();
        s.translate(128, 112);
        s.scale(0.62, 0.62);
        s.lineCap = 'round';
        s.lineJoin = 'round';
        s.strokeStyle = 'rgba(0,0,0,.35)';
        s.lineWidth = 12;
        s.translate(2, 3);
        s.stroke(bowPath); // the pressed groove
        s.strokeStyle = 'rgba(255,220,205,.45)';
        s.lineWidth = 7;
        s.translate(-3, -4);
        s.stroke(bowPath); // its lit edge
        s.restore();
        s.strokeStyle = 'rgba(0,0,0,.25)';
        s.lineWidth = 3;
        s.beginPath();
        s.arc(128, 128, 92, 0, Math.PI * 2);
        s.stroke();
      })();
      const sealTex = new T.CanvasTexture(sealC);
      sealTex.encoding = T.sRGBEncoding;
      const sealGeo = new T.CylinderGeometry(0.12, 0.12, 0.026, 48, 1);
      (function () {
        // melted wax: the rim is never a perfect circle
        const a = sealGeo.attributes.position;
        for (let i = 0; i < a.count; i++) {
          const x = a.getX(i),
            z = a.getZ(i),
            r = Math.hypot(x, z);
          if (r > 0.05) {
            const k = 1 + Math.sin(Math.atan2(z, x) * 7) * 0.05 + Math.sin(Math.atan2(z, x) * 13) * 0.03;
            a.setX(i, x * k);
            a.setZ(i, z * k);
          }
        }
        sealGeo.computeVertexNormals();
      })();
      const waxMat = new T.MeshStandardMaterial({
        color: lin(0xffffff),
        map: sealTex,
        bumpMap: sealTex,
        bumpScale: 0.004,
        roughness: 0.38,
      });
      const seal = new T.Mesh(sealGeo, [
        new T.MeshStandardMaterial({ color: new T.Color(ACCENT), roughness: 0.4 }),
        waxMat,
        waxMat,
      ]);
      seal.rotation.x = Math.PI / 2;
      seal.castShadow = true;
      const sealHolder = new T.Group();
      sealHolder.add(seal);
      sealHolder.position.set(0, -0.5, 0.02);
      card.add(sealHolder);
      sealHolder.scale.setScalar(0.001);

      // ---------- the kraft tag with a real QR, tied on at the end ----------
      const tagC = document.createElement('canvas');
      tagC.width = 512;
      tagC.height = 720;
      (function () {
        const t = tagC.getContext('2d');
        t.fillStyle = '#c8a77a';
        t.fillRect(0, 0, 512, 720);
        for (let i = 0; i < 2600; i++) {
          t.fillStyle = 'rgba(90,60,30,' + Math.random() * 0.06 + ')';
          t.fillRect(Math.random() * 512, Math.random() * 720, 2, 2);
        }
        t.beginPath();
        t.arc(256, 70, 22, 0, Math.PI * 2);
        t.fillStyle = '#f3efe8';
        t.fill();
        t.fillStyle = '#fbfaf7';
        t.fillRect(76, 170, 360, 360);
        const qr = window.qrcode(0, 'M');
        qr.addData(location.origin + '/card');
        qr.make();
        const n = qr.getModuleCount(),
          cell = 320 / n;
        t.fillStyle = '#1c1b1a';
        for (let r = 0; r < n; r++)
          for (let c = 0; c < n; c++)
            if (qr.isDark(r, c)) t.fillRect(96 + c * cell, 190 + r * cell, Math.ceil(cell), Math.ceil(cell));
        t.fillStyle = '#3b2a1a';
        t.font = '500 30px Manrope';
        t.textAlign = 'center';
        if ('letterSpacing' in t) t.letterSpacing = '8px';
        t.fillText(ar ? 'امسحني' : 'SCAN ME', 256, 610);
      })();
      const tagTex = new T.CanvasTexture(tagC);
      tagTex.encoding = T.sRGBEncoding;
      const tag = new T.Mesh(new T.BoxGeometry(0.5, 0.7, 0.008), [
        paper,
        paper,
        paper,
        paper,
        new T.MeshStandardMaterial({ map: tagTex, roughness: 0.95 }),
        paper,
      ]);
      tag.castShadow = true;
      const scan = new T.Mesh(
        new T.PlaneGeometry(0.38, 0.008),
        new T.MeshBasicMaterial({ color: new T.Color(ACCENT), transparent: true, opacity: 0.9 }),
      );
      scan.position.z = 0.006;
      tag.add(scan);
      const tagHolder = new T.Group();
      tagHolder.add(tag);
      scene.add(tagHolder);
      tagHolder.visible = false;

      // ---------- scroll → the three steps (same thresholds as the words: .30 and .76) ----------
      const clamp01 = (v) => Math.max(0, Math.min(1, v));
      const ease = (k) => 1 - Math.pow(1 - k, 3);
      let p = 0,
        userRot = 0,
        vel = 0,
        dragX = null,
        visible = true;
      const v = new T.Vector3();

      function update(t) {
        const win = (a, b) => clamp01((p - a) / (b - a));
        // 01 — the card turns over and settles at a writing angle
        const turn = ease(win(0, 0.26));
        holder.rotation.set(-0.32 * turn, (1 - turn) * Math.PI + userRot, (1 - turn) * -0.25);
        holder.position.set(0, (1 - turn) * 0.25, 0);
        // 03 — it moves aside for the tag
        const narrow = camera.aspect < 0.9; // phones: keep the card and the tag inside the frame
        const aside = ease(win(0.78, 0.9));
        holder.position.x = -aside * (narrow ? 0.2 : 0.34);
        holder.scale.setScalar(narrow ? 0.9 : 1);
        holder.rotation.z += -aside * 0.06;

        // 02 — the words, letter by letter
        const count = Math.round(ease(win(0.3, 0.74)) * total);
        if (count !== written) {
          written = count;
          penAt = drawFace(count);
        }
        // the ink pot stands beside the card while it is written
        const potIn = ease(win(0.22, 0.28)) * (1 - ease(win(0.76, 0.82)));
        ink.scale.setScalar(Math.max(0.001, potIn * (narrow ? 0.75 : 1)));
        card.updateMatrixWorld();
        const at = (cx, cy) => {
          v.set(cx / W - 0.5, (0.5 - cy / H) * 1.4, 0.004);
          card.localToWorld(v);
          return v.clone();
        };
        const potPos = at(ar ? 70 : W - 70, H - 230);
        potPos.x += ar ? -0.16 : 0.16;
        potPos.z += 0.06;
        ink.position.copy(potPos);
        const mouth = potPos.clone().add(new T.Vector3(0, 0.07, 0.05));

        const writing = win(0.24, 0.27) * (1 - win(0.74, 0.8));
        penTilt.scale.setScalar(Math.max(0.001, writing * (narrow ? 0.62 : 1)));
        const first = at(ar ? right : left, top - 18);
        let target = penAt ? at(penAt.x, penAt.y) : first;
        // before the first letter: dip into the ink, lift, and travel to the start of the line
        const dip = win(0.25, 0.28),
          travel = ease(win(0.28, 0.31));
        if (count === 0 || p < 0.31) {
          const dipped = mouth.clone().add(new T.Vector3(0, -0.05 * Math.sin(dip * Math.PI), 0));
          target = dipped.lerp(first, travel);
          target.z += Math.sin(travel * Math.PI) * 0.18; // an arc through the air
        }
        const wiggle = count > 0 && count < total ? Math.sin(t / 60) * 0.006 : 0;
        penTilt.position.set(target.x + wiggle, target.y + wiggle * 0.6, target.z + 0.01);

        // the wax seal is pressed on once the last word is written
        const press = win(0.74, 0.79);
        const squash = press < 1 ? 1 + Math.sin(press * Math.PI) * 0.25 : 1;
        sealHolder.scale.set(
          Math.max(0.001, ease(press) * (narrow ? 0.85 : 1)),
          Math.max(0.001, ease(press) * (narrow ? 0.85 : 1)),
          squash > 1 ? 1 / squash : 1,
        );
        sealHolder.position.z = 0.02 + (1 - ease(press)) * 0.3;

        // 03 — the tag slides in, the scan line passes over the QR
        const tagIn = ease(win(0.8, 0.9));
        tagHolder.visible = tagIn > 0;
        tagHolder.position.set(
          (narrow ? 0.36 : 0.62) - (1 - tagIn) * 1.2,
          (narrow ? -0.18 : -0.08) + (1 - tagIn) * 0.2,
          0.05,
        );
        tagHolder.scale.setScalar(narrow ? 0.8 : 1);
        tagHolder.rotation.set(-0.25, userRot * 0.5, 0.12 + (1 - tagIn) * 0.5);
        const s = win(0.9, 1);
        scan.position.y = 0.17 - ((t / 1400) % 1) * 0.34 * (s > 0 ? 1 : 0);
        scan.visible = s > 0;
      }

      canvas.addEventListener('pointerdown', (e) => {
        dragX = e.clientX;
        canvas.classList.add('turning');
      });
      addEventListener(
        'pointermove',
        (e) => {
          if (dragX === null) return;
          vel = (e.clientX - dragX) * 0.005;
          userRot = Math.max(-0.7, Math.min(0.7, userRot + vel));
          dragX = e.clientX;
        },
        { signal },
      );
      addEventListener(
        'pointerup',
        () => {
          dragX = null;
          canvas.classList.remove('turning');
        },
        { signal },
      );
      addEventListener(
        'pointercancel',
        () => {
          dragX = null;
          canvas.classList.remove('turning');
        },
        { signal },
      );

      function resize() {
        const w = stage.clientWidth,
          h = stage.clientHeight;
        if (w < 10 || h < 10) return;
        renderer.setSize(w, h, false);
        camera.aspect = w / h;
        const far = 3.3 * Math.max(1, 0.95 / Math.max(0.3, camera.aspect));
        camera.position.set(0, 0.15, far);
        camera.lookAt(0, 0, 0);
        camera.updateProjectionMatrix();
      }
      const ro = new ResizeObserver(resize);
      ro.observe(stage);
      resize();
      const seen = new IntersectionObserver(
        (e) => {
          visible = e[0].isIntersecting;
        },
        { rootMargin: '200px 0px' },
      );
      seen.observe(spin);
      cleanups.push(() => {
        ro.disconnect();
        seen.disconnect();
        renderer.dispose();
        canvas.remove();
      });
      spin.classList.add('is-3d');

      (function frame(t) {
        if (stopped) return;
        requestAnimationFrame(frame);
        if (!visible) return;
        const r = spin.getBoundingClientRect();
        const target = clamp01(-r.top / Math.max(1, r.height - innerHeight));
        p += (target - p) * 0.12;
        if (dragX === null) {
          vel *= 0.9;
          userRot *= 0.96;
        }
        try {
          update(t || 0);
          renderer.render(scene, camera);
        } catch {
          spin.classList.remove('is-3d');
          canvas.remove();
        }
      })(0);
    }
  })();
  return stop;
}
