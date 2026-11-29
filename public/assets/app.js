/* AIFL application interactions: drawer, sidebar state, password reveal,
   account menu dismissal and the ambient authentication canvas. */
(() => {
  const root = document.documentElement;
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

  /* Mobile navigation drawer ------------------------------------------------ */
  const app = document.querySelector('[data-app]');
  const sidebar = document.getElementById('sidebar');
  const scrim = document.querySelector('[data-drawer-close].drawer-scrim');
  const openButton = document.querySelector('[data-drawer-open]');
  const closeButtons = document.querySelectorAll('[data-drawer-close]');

  const setDrawer = (open) => {
    if (!app) return;
    root.classList.toggle('is-drawer-open', open);
    if (openButton) openButton.setAttribute('aria-expanded', String(open));
    if (scrim) scrim.hidden = !open;
    if (open && sidebar) {
      const first = sidebar.querySelector('a, button');
      if (first) first.focus();
    } else if (!open && openButton) {
      openButton.focus();
    }
  };

  if (openButton) openButton.addEventListener('click', () => setDrawer(true));
  closeButtons.forEach((button) => button.addEventListener('click', () => setDrawer(false)));
  if (sidebar) {
    sidebar.addEventListener('click', (event) => {
      if (event.target.closest('a')) setDrawer(false);
    });
  }
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && root.classList.contains('is-drawer-open')) {
      setDrawer(false);
    }
  });
  window.addEventListener('resize', () => {
    if (window.innerWidth > 1024 && root.classList.contains('is-drawer-open')) setDrawer(false);
  });

  /* Sidebar collapse preference -------------------------------------------- */
  const collapseButton = document.querySelector('[data-sidebar-collapse]');
  const storedSidebar = (() => {
    try { return localStorage.getItem('aifl-sidebar'); } catch { return null; }
  })();
  if (storedSidebar === 'collapsed') root.setAttribute('data-sidebar', 'collapsed');

  const syncCollapseState = () => {
    const collapsed = root.getAttribute('data-sidebar') === 'collapsed';
    if (!collapseButton) return;
    collapseButton.setAttribute('aria-pressed', String(collapsed));
    collapseButton.setAttribute('aria-label', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
  };
  syncCollapseState();

  if (collapseButton) {
    collapseButton.addEventListener('click', () => {
      const collapsed = root.getAttribute('data-sidebar') === 'collapsed';
      if (collapsed) root.removeAttribute('data-sidebar');
      else root.setAttribute('data-sidebar', 'collapsed');
      try { localStorage.setItem('aifl-sidebar', collapsed ? 'expanded' : 'collapsed'); } catch { /* storage may be blocked */ }
      syncCollapseState();
    });
  }

  /* Account popover: close on outside click --------------------------------- */
  document.querySelectorAll('.account-menu').forEach((menu) => {
    document.addEventListener('click', (event) => {
      if (menu.open && !menu.contains(event.target)) menu.open = false;
    });
    menu.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') {
        menu.open = false;
        const summary = menu.querySelector('summary');
        if (summary) summary.focus();
      }
    });
  });

  /* Password visibility ----------------------------------------------------- */
  document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    const field = button.closest('.field-password')?.querySelector('input');
    if (!field) return;
    button.addEventListener('click', () => {
      const revealing = field.type === 'password';
      field.type = revealing ? 'text' : 'password';
      button.setAttribute('aria-pressed', String(revealing));
      button.setAttribute('aria-label', revealing ? 'Hide password' : 'Show password');
      const eye = button.querySelector('.eye-on');
      const eyeOff = button.querySelector('.eye-off');
      if (eye && eyeOff) {
        eye.hidden = revealing;
        eyeOff.hidden = !revealing;
      }
      field.focus({ preventScroll: true });
    });
  });

  /* Destructive-action confirmation ----------------------------------------- */
  document.addEventListener('submit', (event) => {
    const form = event.target.closest('form[data-confirm]');
    if (form && !window.confirm(form.getAttribute('data-confirm'))) {
      event.preventDefault();
    }
  });

  /* Ambient neural field (authentication pages) ----------------------------- */
  const canvas = document.querySelector('[data-neural-canvas]');
  if (!canvas) return;

  const context = canvas.getContext('2d');
  if (!context) return;
  const host = canvas.parentElement;
  const dpr = Math.min(window.devicePixelRatio || 1, 1.75);
  let width = 0;
  let height = 0;
  let nodes = [];
  let frame = 0;
  let visible = true;

  const seed = () => {
    const count = Math.max(18, Math.min(42, Math.round((width * height) / 14000)));
    nodes = Array.from({ length: count }, (_, index) => ({
      x: Math.random() * width,
      y: Math.random() * height,
      vx: (Math.random() - 0.5) * 0.16,
      vy: (Math.random() - 0.5) * 0.16,
      r: 1 + Math.random() * 1.8,
      warm: index % 7 === 0,
    }));
  };

  const resize = () => {
    width = host.clientWidth;
    height = host.clientHeight;
    if (!width || !height) return;
    canvas.width = Math.round(width * dpr);
    canvas.height = Math.round(height * dpr);
    context.setTransform(dpr, 0, 0, dpr, 0, 0);
    seed();
    draw();
  };

  const draw = () => {
    context.clearRect(0, 0, width, height);

    if (!reduceMotion.matches) {
      for (const node of nodes) {
        node.x += node.vx;
        node.y += node.vy;
        if (node.x < 0 || node.x > width) node.vx *= -1;
        if (node.y < 0 || node.y > height) node.vy *= -1;
      }
    }

    for (let a = 0; a < nodes.length; a += 1) {
      for (let b = a + 1; b < nodes.length; b += 1) {
        const dx = nodes[a].x - nodes[b].x;
        const dy = nodes[a].y - nodes[b].y;
        const distance = Math.hypot(dx, dy);
        if (distance > 118) continue;
        const alpha = (1 - distance / 118) * 0.35;
        context.strokeStyle = nodes[a].warm || nodes[b].warm
          ? `rgba(241, 140, 98, ${alpha * 0.8})`
          : `rgba(96, 139, 255, ${alpha})`;
        context.lineWidth = 1;
        context.beginPath();
        context.moveTo(nodes[a].x, nodes[a].y);
        context.lineTo(nodes[b].x, nodes[b].y);
        context.stroke();
      }
    }

    for (const node of nodes) {
      context.beginPath();
      context.fillStyle = node.warm ? 'rgba(241, 140, 98, 0.85)' : 'rgba(245, 245, 247, 0.72)';
      context.arc(node.x, node.y, node.r, 0, Math.PI * 2);
      context.fill();
    }
  };

  const loop = () => {
    if (!visible || reduceMotion.matches) return;
    draw();
    frame = window.requestAnimationFrame(loop);
  };

  const start = () => {
    if (reduceMotion.matches) {
      draw();
      return;
    }
    cancelAnimationFrame(frame);
    frame = window.requestAnimationFrame(loop);
  };

  if ('ResizeObserver' in window) {
    new ResizeObserver(resize).observe(host);
  } else {
    window.addEventListener('resize', resize);
  }

  if ('IntersectionObserver' in window) {
    new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        visible = entry.isIntersecting;
        if (visible) start();
        else cancelAnimationFrame(frame);
      });
    }, { threshold: 0.05 }).observe(canvas);
  }

  reduceMotion.addEventListener('change', () => {
    cancelAnimationFrame(frame);
    start();
  });

  resize();
  start();
})();
