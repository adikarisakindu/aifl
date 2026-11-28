/* AIFL hero — two signal streams converging into a neural lattice.
   Canvas 2D only: no dependencies, no external assets. */
(() => {
  const canvas = document.getElementById('hero-canvas');
  if (!canvas) return;
  const ctx = canvas.getContext('2d', { alpha: true });
  if (!ctx) return;

  const hero = canvas.closest('.hero');
  const media = canvas.parentElement;
  const TAU = Math.PI * 2;
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  const coarsePointer = window.matchMedia('(pointer: coarse)');

  let W = 0, H = 0, cx = 0, cy = 0, R = 0;
  let nodes = [], edges = [], dust = [], streams = [];
  let sprites = null;
  let pointer = { x: 0, y: 0, tx: 0, ty: 0 };
  let raf = 0, lastFrame = 0, visible = true, started = false;

  const clamp = (v, a, b) => Math.min(b, Math.max(a, v));

  function makeGlow(r, g, b) {
    const c = document.createElement('canvas');
    c.width = c.height = 64;
    const g2 = c.getContext('2d');
    const grad = g2.createRadialGradient(32, 32, 0, 32, 32, 32);
    grad.addColorStop(0, 'rgba(255,255,255,0.95)');
    grad.addColorStop(0.16, `rgba(${r},${g},${b},0.85)`);
    grad.addColorStop(0.48, `rgba(${r},${g},${b},0.22)`);
    grad.addColorStop(1, `rgba(${r},${g},${b},0)`);
    g2.fillStyle = grad;
    g2.fillRect(0, 0, 64, 64);
    return c;
  }

  function buildStreamPath(color) {
    if (color === 'blue') {
      return {
        p0: [-0.08 * W, 0.74 * H],
        c1: [0.2 * W, 0.66 * H],
        c2: [0.48 * W, 0.5 * H],
        p1: [cx, cy],
      };
    }
    return {
      p0: [W * 1.06, 0.16 * H],
      c1: [0.84 * W, 0.24 * H],
      c2: [0.72 * W, 0.4 * H],
      p1: [cx, cy],
    };
  }

  function bezier(path, t, out) {
    const u = 1 - t;
    const a = u * u * u, b = 3 * u * u * t, c = 3 * u * t * t, d = t * t * t;
    out[0] = a * path.p0[0] + b * path.c1[0] + c * path.c2[0] + d * path.p1[0];
    out[1] = a * path.p0[1] + b * path.c1[1] + c * path.c2[1] + d * path.p1[1];
    return out;
  }

  function bezierTangent(path, t, out) {
    const u = 1 - t;
    const a = 3 * u * u, b = 6 * u * t, c = 3 * t * t;
    out[0] = a * (path.c1[0] - path.p0[0]) + b * (path.c2[0] - path.c1[0]) + c * (path.p1[0] - path.c2[0]);
    out[1] = a * (path.c1[1] - path.p0[1]) + b * (path.c2[1] - path.c1[1]) + c * (path.p1[1] - path.c2[1]);
    return out;
  }

  function build() {
    const rect = media.getBoundingClientRect();
    W = Math.max(1, rect.width);
    H = Math.max(1, rect.height);
    const dpr = Math.min(window.devicePixelRatio || 1, 1.75);
    canvas.width = Math.round(W * dpr);
    canvas.height = Math.round(H * dpr);
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

    const small = W < 760;
    cx = W * (small ? 0.56 : 0.71);
    cy = H * (small ? 0.33 : 0.43);
    R = Math.min(W, H) * (small ? 0.24 : 0.235);

    const nodeCount = small ? 54 : 96;
    nodes = [];
    for (let i = 0; i < nodeCount; i++) {
      const k = i + 0.5;
      const phi = Math.acos(1 - (2 * k) / nodeCount);
      const theta = Math.PI * (1 + Math.sqrt(5)) * k;
      const radius = R * (0.74 + 0.26 * Math.sin(i * 1.71));
      nodes.push({
        x: radius * Math.sin(phi) * Math.cos(theta),
        y: radius * Math.cos(phi) * 0.9,
        z: radius * Math.sin(phi) * Math.sin(theta),
        r: 0.9 + (i % 6) * 0.16,
        accent: i % 17 === 0 ? 'blue' : i % 23 === 0 ? 'orange' : null,
      });
    }

    edges = [];
    const seen = new Set();
    for (let i = 0; i < nodes.length; i++) {
      const a = nodes[i];
      const near = nodes
        .map((b, j) => ({ j, d: (a.x - b.x) ** 2 + (a.y - b.y) ** 2 + (a.z - b.z) ** 2 }))
        .filter((o) => o.j !== i)
        .sort((p, q) => p.d - q.d)
        .slice(0, 2);
      for (const o of near) {
        const lo = Math.min(i, o.j), hi = Math.max(i, o.j);
        const key = lo + ':' + hi;
        if (!seen.has(key)) { seen.add(key); edges.push([lo, hi]); }
      }
    }

    dust = Array.from({ length: small ? 26 : 64 }, () => ({
      x: Math.random() * W,
      y: Math.random() * H,
      r: 0.4 + Math.random() * 1.1,
      a: 0.08 + Math.random() * 0.28,
      vy: 0.012 + Math.random() * 0.045,
      phase: Math.random() * TAU,
    }));

    const streamCount = small ? 34 : 72;
    streams = Array.from({ length: streamCount }, (_, i) => ({
      color: i % 2 === 0 ? 'blue' : 'orange',
      path: buildStreamPath(i % 2 === 0 ? 'blue' : 'orange'),
      t: Math.random(),
      speed: 0.000042 + Math.random() * 0.000075,
      offset: (Math.random() * 2 - 1) * (small ? 24 : 44),
      size: 5 + Math.random() * 8,
      wobble: Math.random() * TAU,
    }));

    if (!sprites) {
      sprites = { blue: makeGlow(96, 139, 255), orange: makeGlow(241, 140, 98), white: makeGlow(245, 245, 247) };
    }
    if (reduceMotion.matches) render(9000);
  }

  const pA = [0, 0], pB = [0, 0], tan = [0, 0];
  const proj = [];

  function render(now) {
    if (!visible) return;
    ctx.clearRect(0, 0, W, H);

    pointer.x += (pointer.tx - pointer.x) * 0.045;
    pointer.y += (pointer.ty - pointer.y) * 0.045;

    const scrollY = window.scrollY || 0;
    const heroH = H || 1;
    const fade = clamp(1 - (scrollY / (heroH * 1.05)) * 0.8, 0.2, 1);
    ctx.globalAlpha = fade;

    /* Ambient dust */
    for (const d of dust) {
      d.y -= d.vy;
      if (d.y < -4) { d.y = H + 4; d.x = Math.random() * W; }
      const twinkle = 0.65 + 0.35 * Math.sin(now * 0.0009 + d.phase);
      ctx.beginPath();
      ctx.fillStyle = `rgba(197,205,225,${d.a * twinkle})`;
      ctx.arc(d.x, d.y, d.r, 0, TAU);
      ctx.fill();
    }

    /* Stream guide lines */
    ctx.lineWidth = 1;
    for (const color of ['blue', 'orange']) {
      const path = buildStreamPath(color);
      ctx.beginPath();
      ctx.moveTo(path.p0[0], path.p0[1]);
      ctx.bezierCurveTo(path.c1[0], path.c1[1], path.c2[0], path.c2[1], path.p1[0], path.p1[1]);
      ctx.strokeStyle = color === 'blue' ? 'rgba(96,139,255,0.10)' : 'rgba(241,140,98,0.10)';
      ctx.stroke();
    }

    /* Lattice */
    const rotY = now * 0.000085 + pointer.x * 0.35;
    const rotX = Math.sin(now * 0.00006) * 0.1 + pointer.y * 0.22;
    const cosY = Math.cos(rotY), sinY = Math.sin(rotY);
    const cosX = Math.cos(rotX), sinX = Math.sin(rotX);

    for (let i = 0; i < nodes.length; i++) {
      const n = nodes[i];
      const x1 = n.x * cosY - n.z * sinY;
      const z1 = n.x * sinY + n.z * cosY;
      const y1 = n.y * cosX - z1 * sinX;
      const z2 = n.y * sinX + z1 * cosX;
      const depth = clamp((z2 + R) / (2 * R), 0, 1);
      const scale = 0.68 + 0.34 * depth;
      proj[i] = {
        x: cx + x1 * scale,
        y: cy + y1 * scale,
        depth,
        scale,
      };
    }

    for (const [a, b] of edges) {
      const p = proj[a], q = proj[b];
      if (!p || !q) continue;
      const depth = (p.depth + q.depth) * 0.5;
      if (depth < 0.28) continue;
      const alpha = 0.018 + depth * 0.16;
      const midX = (p.x + q.x) * 0.5;
      ctx.strokeStyle = midX < cx ? `rgba(96,139,255,${alpha})` : `rgba(241,140,98,${alpha})`;
      ctx.lineWidth = 0.6 + depth * 0.8;
      ctx.beginPath();
      ctx.moveTo(p.x, p.y);
      ctx.lineTo(q.x, q.y);
      ctx.stroke();
    }

    for (let i = 0; i < nodes.length; i++) {
      const p = proj[i];
      if (!p) continue;
      const a = 0.12 + p.depth * 0.7;
      ctx.beginPath();
      ctx.fillStyle = `rgba(245,245,247,${a})`;
      ctx.arc(p.x, p.y, nodes[i].r * p.scale, 0, TAU);
      ctx.fill();
      const accent = nodes[i].accent;
      if (accent && p.depth > 0.4) {
        const sprite = accent === 'blue' ? sprites.blue : sprites.orange;
        const s = 7 + p.depth * 7;
        ctx.globalAlpha = fade * (0.25 + p.depth * 0.35);
        ctx.drawImage(sprite, p.x - s, p.y - s, s * 2, s * 2);
        ctx.globalAlpha = fade;
      }
    }

    /* Core pulse */
    const pulse = 0.5 + 0.5 * Math.sin(now * 0.0011);
    ctx.strokeStyle = `rgba(245,245,247,${0.07 + pulse * 0.05})`;
    ctx.lineWidth = 1;
    ctx.beginPath();
    ctx.arc(cx, cy, R * (0.2 + pulse * 0.03), 0, TAU);
    ctx.stroke();
    ctx.strokeStyle = `rgba(245,245,247,${0.03 + pulse * 0.03})`;
    ctx.beginPath();
    ctx.arc(cx, cy, R * (0.34 + pulse * 0.04), 0, TAU);
    ctx.stroke();

    const coreSize = 18 + pulse * 6;
    ctx.globalAlpha = fade * 0.55;
    ctx.drawImage(sprites.white, cx - coreSize, cy - coreSize, coreSize * 2, coreSize * 2);
    ctx.globalAlpha = fade;

    /* Streams */
    for (const s of streams) {
      const t = (s.t + now * s.speed) % 1;
      bezier(s.path, t, pA);
      bezierTangent(s.path, t, tan);
      const len = Math.hypot(tan[0], tan[1]) || 1;
      const nx = -tan[1] / len, ny = tan[0] / len;
      const spread = Math.sin(Math.PI * t) * s.offset * (1 + 0.08 * Math.sin(now * 0.0008 + s.wobble));
      const x = pA[0] + nx * spread;
      const y = pA[1] + ny * spread;
      const incoming = Math.sin(Math.PI * clamp(t, 0, 1));
      const alpha = 0.22 + incoming * 0.6;
      const sprite = s.color === 'blue' ? sprites.blue : sprites.orange;
      const size = s.size * (0.65 + incoming * 0.6);

      // short comet tail
      const tPrev = Math.max(0, t - 0.012);
      bezier(s.path, tPrev, pB);
      const px = pB[0] + nx * spread, py = pB[1] + ny * spread;
      ctx.strokeStyle = s.color === 'blue'
        ? `rgba(96,139,255,${alpha * 0.22})`
        : `rgba(241,140,98,${alpha * 0.22})`;
      ctx.lineWidth = 1.1;
      ctx.beginPath();
      ctx.moveTo(px, py);
      ctx.lineTo(x, y);
      ctx.stroke();

      ctx.globalAlpha = fade * alpha;
      ctx.drawImage(sprite, x - size, y - size, size * 2, size * 2);
    }
    ctx.globalAlpha = 1;
  }

  function loop(now) {
    if (!visible) { raf = 0; return; }
    raf = requestAnimationFrame(loop);
    if (now - lastFrame < 15) return;
    lastFrame = now;
    render(now);
  }

  function start() {
    if (started || reduceMotion.matches) return;
    started = true;
    raf = requestAnimationFrame(loop);
  }

  function stop() {
    started = false;
    if (raf) cancelAnimationFrame(raf);
    raf = 0;
  }

  const resizeObserver = new ResizeObserver(() => {
    const wasStarted = started && !reduceMotion.matches;
    stop();
    build();
    if (wasStarted) start();
  });
  resizeObserver.observe(media);

  if ('IntersectionObserver' in window) {
    new IntersectionObserver((entries) => {
      visible = entries[0]?.isIntersecting ?? true;
      if (visible) start();
      else stop();
    }, { threshold: 0 }).observe(hero);
  }

  document.addEventListener('visibilitychange', () => {
    if (document.hidden) stop();
    else if (!reduceMotion.matches) start();
  });

  if (!coarsePointer.matches) {
    hero.addEventListener('pointermove', (event) => {
      const rect = hero.getBoundingClientRect();
      pointer.tx = clamp((event.clientX - rect.left) / rect.width - 0.5, -0.5, 0.5);
      pointer.ty = clamp((event.clientY - rect.top) / rect.height - 0.5, -0.5, 0.5);
    }, { passive: true });
    hero.addEventListener('pointerleave', () => { pointer.tx = 0; pointer.ty = 0; }, { passive: true });
  }

  reduceMotion.addEventListener?.('change', () => {
    if (reduceMotion.matches) { stop(); render(9000); }
    else start();
  });

  build();
  render(0);
  start();
})();
