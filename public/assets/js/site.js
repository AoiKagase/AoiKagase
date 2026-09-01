(() => {
  const menuButton = document.querySelector('.menu-toggle');
  const menu = document.querySelector('#site-menu');
  if (menuButton && menu) {
    menuButton.addEventListener('click', () => {
      const open = menuButton.getAttribute('aria-expanded') !== 'true';
      menuButton.setAttribute('aria-expanded', String(open));
      menu.dataset.open = String(open);
      menuButton.querySelector('.sr-only').textContent = open ? 'メニューを閉じる' : 'メニューを開く';
    });
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && menuButton.getAttribute('aria-expanded') === 'true') menuButton.click();
    });
  }

  const script = document.currentScript;
  const measurementId = script?.dataset.analyticsId;
  const panel = document.querySelector('[data-analytics-consent]');
  const preferenceButtons = document.querySelectorAll('[data-analytics-preferences]');
  const closeButton = document.querySelector('[data-analytics-close]');
  const key = 'aoi-kagase-analytics-consent';
  let analyticsLoaded = false;
  let panelTrigger = null;
  const panelControls = () => panel ? [...panel.querySelectorAll('button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])')] : [];
  const closePanel = () => {
    if (!panel) return;
    panel.hidden = true;
    (panelTrigger || preferenceButtons[0])?.focus();
  };
  const openPanel = (trigger) => {
    if (!panel) return;
    panelTrigger = trigger;
    panel.hidden = false;
    panel.focus();
  };
  const loadAnalytics = () => {
    if (!measurementId || analyticsLoaded) return;
    analyticsLoaded = true;
    const tag = document.createElement('script');
    tag.async = true;
    tag.src = `https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(measurementId)}`;
    document.head.append(tag);
    window.dataLayer = window.dataLayer || [];
    window.gtag = function gtag() { window.dataLayer.push(arguments); };
    window.gtag('js', new Date());
    window.gtag('config', measurementId);
  };
  const saved = localStorage.getItem(key);
  if (saved === 'granted') loadAnalytics();
  else if (panel && !saved) openPanel(null);
  document.querySelectorAll('[data-consent]').forEach((button) => button.addEventListener('click', () => {
    const granted = button.dataset.consent === 'accept';
    localStorage.setItem(key, granted ? 'granted' : 'denied');
    if (granted) loadAnalytics();
    closePanel();
  }));
  preferenceButtons.forEach((button) => button.addEventListener('click', () => openPanel(button)));
  closeButton?.addEventListener('click', closePanel);
  document.querySelectorAll('[data-good-form]').forEach((form) => {
    const button = form.querySelector('[data-good-button]');
    const count = form.querySelector('[data-good-count]');
    const active = form.querySelector('[data-good-active]');
    const status = form.querySelector('[data-good-status]');
    if (!button || !count || !active || !status) return;

    form.addEventListener('submit', async (event) => {
      if (typeof window.fetch !== 'function') return;
      event.preventDefault();
      button.disabled = true;
      form.setAttribute('aria-busy', 'true');
      status.textContent = '送信しています…';
      try {
        const response = await fetch(form.action, {
          method: 'POST',
          headers: {Accept: 'application/json'},
          body: new FormData(form),
        });
        const payload = await response.json();
        if (!response.ok || payload.ok !== true) throw new Error(payload.message || 'Goodを更新できませんでした。');
        const pressed = payload.pressed === true;
        count.textContent = String(payload.count);
        button.setAttribute('aria-pressed', String(pressed));
        active.value = pressed ? '0' : '1';
        status.textContent = payload.message;
      } catch (error) {
        status.textContent = error instanceof Error ? error.message : 'Goodを更新できませんでした。ページを再読み込みして再試行してください。';
      } finally {
        button.disabled = false;
        form.removeAttribute('aria-busy');
      }
    });
  });
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && panel && !panel.hidden) closePanel();
    if (event.key !== 'Tab' || !panel || panel.hidden) return;
    const controls = panelControls();
    if (controls.length === 0) return;
    const first = controls[0];
    const last = controls[controls.length - 1];
    if (event.shiftKey && document.activeElement === first) {
      event.preventDefault();
      last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
      event.preventDefault();
      first.focus();
    }
  });
})();
