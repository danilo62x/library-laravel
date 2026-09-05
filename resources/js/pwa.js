/* ===== PWA bootstrap — garante a meta theme-color e registra o service worker =====
   O <link rel="manifest"> é declarado direto no <head> do Blade; aqui só o SW. */
(function () {
  if (!document.querySelector('meta[name="theme-color"]')) {
    const meta = document.createElement('meta');
    meta.name = 'theme-color';
    meta.content = '#7a5af8';
    document.head.appendChild(meta);
  }
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
      navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
  }
})();
