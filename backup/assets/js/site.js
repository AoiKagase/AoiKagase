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
  const key = 'aoi-kagase-analytics-consent';
  let analyticsLoaded = false;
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
  else if (panel && !saved) panel.hidden = false;
  document.querySelectorAll('[data-consent]').forEach((button) => button.addEventListener('click', () => {
    const granted = button.dataset.consent === 'accept';
    localStorage.setItem(key, granted ? 'granted' : 'denied');
    if (granted) loadAnalytics();
    if (panel) panel.hidden = true;
  }));
  preferenceButtons.forEach((button) => button.addEventListener('click', () => { if (panel) panel.hidden = false; }));
})();
