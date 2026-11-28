/* AIFL prototype interactions: navigation, tabs, reveals, spotlight. */
(() => {
  const APP_ORIGIN = window.AIFL_APP_ORIGIN || 'http://localhost:8080';
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

  /* Standalone preview: keep CTAs pointing at the real PHP application.
     Remove this block when the markup is moved into the app layout. */
  if (location.origin !== APP_ORIGIN) {
    document.querySelectorAll('[data-app-link]').forEach((link) => {
      const href = link.getAttribute('href');
      if (href && href.startsWith('/')) link.setAttribute('href', APP_ORIGIN + href);
    });
  }

  /* Header surface after scrolling */
  const header = document.querySelector('[data-header]');
  if (header) {
    const sync = () => header.classList.toggle('is-scrolled', window.scrollY > 10);
    sync();
    window.addEventListener('scroll', sync, { passive: true });
  }

  /* Mobile menu */
  const toggle = document.querySelector('.nav-toggle');
  const menu = document.getElementById('mobile-menu');
  if (toggle && menu) {
    const setOpen = (open) => {
      toggle.setAttribute('aria-expanded', String(open));
      toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
      menu.hidden = !open;
      document.documentElement.style.overflow = open ? 'hidden' : '';
    };
    toggle.addEventListener('click', () => setOpen(toggle.getAttribute('aria-expanded') !== 'true'));
    menu.addEventListener('click', (event) => {
      if (event.target.closest('a')) setOpen(false);
    });
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
        setOpen(false);
        toggle.focus();
      }
    });
  }

  /* Tabs (workflow steps, audience switch) */
  document.querySelectorAll('[data-tabs]').forEach((root) => {
    const tabs = [...root.querySelectorAll('[role="tab"]')];
    const panels = [...root.querySelectorAll('[role="tabpanel"]')];
    if (!tabs.length || !panels.length) return;

    const activate = (tab, focus) => {
      const target = tab.dataset.target;
      tabs.forEach((t) => {
        const on = t === tab;
        t.classList.toggle('is-active', on);
        t.setAttribute('aria-selected', String(on));
        t.tabIndex = on ? 0 : -1;
      });
      panels.forEach((p) => {
        const on = p.dataset.panel === target;
        p.classList.toggle('is-active', on);
        p.hidden = !on;
      });
      if (focus) tab.focus();
    };

    tabs.forEach((tab, index) => {
      tab.addEventListener('click', () => activate(tab, false));
      tab.addEventListener('keydown', (event) => {
        const forward = event.key === 'ArrowRight' || event.key === 'ArrowDown';
        const back = event.key === 'ArrowLeft' || event.key === 'ArrowUp';
        if (!forward && !back && event.key !== 'Home' && event.key !== 'End') return;
        event.preventDefault();
        let next = index;
        if (forward) next = (index + 1) % tabs.length;
        if (back) next = (index - 1 + tabs.length) % tabs.length;
        if (event.key === 'Home') next = 0;
        if (event.key === 'End') next = tabs.length - 1;
        activate(tabs[next], true);
      });
    });
  });

  /* Reveal on viewport entry */
  const revealItems = [...document.querySelectorAll('[data-reveal]')];
  if (revealItems.length && 'IntersectionObserver' in window && !reduceMotion.matches) {
    document.documentElement.classList.add('reveal-ready');
    revealItems.forEach((el) => {
      const siblings = [...(el.parentElement?.children || [])].filter((c) => c.hasAttribute('data-reveal'));
      const order = siblings.indexOf(el);
      if (order > 0) el.style.setProperty('--reveal-delay', `${Math.min(order * 70, 280)}ms`);
    });
    const observer = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('is-in');
        observer.unobserve(entry.target);
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });
    revealItems.forEach((el) => observer.observe(el));
  }

  /* Cursor spotlight on marketing cards (fine pointers only) */
  if (window.matchMedia('(pointer: fine)').matches && !reduceMotion.matches) {
    document.querySelectorAll('[data-spotlight]').forEach((card) => {
      card.addEventListener('pointermove', (event) => {
        const rect = card.getBoundingClientRect();
        card.style.setProperty('--mx', `${event.clientX - rect.left}px`);
        card.style.setProperty('--my', `${event.clientY - rect.top}px`);
      }, { passive: true });
      card.addEventListener('pointerleave', () => {
        card.style.removeProperty('--mx');
        card.style.removeProperty('--my');
      }, { passive: true });
    });
  }
})();
