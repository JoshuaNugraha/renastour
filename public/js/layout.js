/* ==========================================================================
   RENAS TOUR v5 — Shared Sunlit Header & WhatsApp Float
   ========================================================================== */

(function initV5Layout() {
  const page = document.body.dataset.page || 'home';
  const routes = window.RENAS_ROUTES || {
    home: '/',
    tours: '/tours',
    tourDetail: '/tour-detail',
    participants: '/participants',
    payment: '/payment',
    gallery: '/gallery',
    companyProfile: '/company-profile',
    portalLogin: '/login',
    logo: '/assets/logo.jpg'
  };

  const defaultSettings = {
    whatsapp_url: 'https://wa.me/6281288009911?text=Halo%20Renas%20Tour%2C%20saya%20ingin%20konsultasi%20paket%20tour.'
  };
  const settings = Object.assign({}, defaultSettings, window.RENAS_SETTINGS || {});
  const authState = Object.assign({ is_customer_authenticated: false }, window.RENAS_AUTH || {});
  const isCustomerAuthenticated = Boolean(authState.is_customer_authenticated);

  function safeHttpUrl(value) {
    if (typeof value !== 'string') return null;
    const trimmed = value.trim();
    return /^https?:\/\//i.test(trimmed) ? trimmed : null;
  }

  const navItems = [
    { id: 'home', label: 'Home', href: routes.home },
    { id: 'tours', label: 'Tours', href: routes.tours },
    { id: 'gallery', label: 'Gallery', href: routes.gallery },
    { id: 'company', label: 'Company Profile', href: routes.companyProfile }
  ];

  // 1. Header
  const header = document.getElementById('site-header');
  if (header) {
    header.className = 'v5-header';
    header.innerHTML = `
      <div class="v5-accent-line"></div>
      <div class="container v5-header-inner">
        <a href="${routes.home}" class="v5-brand" aria-label="Renas Tour Home">
          <img src="${routes.logo}" alt="Logo Renas Tour" />
          <div>
            <span class="v5-brand-name">Renas Tour</span>
            <span class="v5-brand-sub">Gateway to Asia Journeys</span>
          </div>
        </a>

        <nav class="v5-nav" id="v5-nav" aria-label="Navigasi Utama">
          ${navItems
            .map(
              (item) =>
                `<a href="${item.href}" class="v5-nav-link ${page === item.id ? 'active' : ''}">${item.label}</a>`
            )
            .join('')}
          ${isCustomerAuthenticated ? '' : `<a href="${routes.portalLogin}" class="btn btn-outline v5-nav-mobile-cta">Login</a>`}
          <a href="${routes.tours}" class="btn btn-gold v5-nav-mobile-cta">Cari Paket Tour</a>
        </nav>

        <div class="v5-header-right">
          ${
            isCustomerAuthenticated
              ? ''
              : `
                <a href="${routes.portalLogin}" class="btn btn-outline v5-header-cta" style="padding: 10px 20px;">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
                    <polyline points="10 17 15 12 10 7"></polyline>
                    <line x1="15" y1="12" x2="3" y2="12"></line>
                  </svg>
                  Login
                </a>
              `
          }
          <a href="${routes.tours}" class="btn btn-gold v5-header-cta" style="padding: 10px 22px;">Cari Paket Tour</a>
          <button type="button" class="v5-burger" id="v5-burger" aria-label="Buka menu">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
              <line x1="4" y1="7" x2="20" y2="7"></line>
              <line x1="4" y1="12" x2="20" y2="12"></line>
              <line x1="4" y1="17" x2="20" y2="17"></line>
            </svg>
          </button>
        </div>
      </div>
    `;

    const burger = document.getElementById('v5-burger');
    const nav = document.getElementById('v5-nav');
    if (burger && nav) burger.addEventListener('click', () => nav.classList.toggle('open'));

    window.addEventListener('scroll', () => {
      header.classList.toggle('scrolled', window.scrollY > 14);
    });
  }

  // 2. Floating WhatsApp Button (Every page, bottom-right)
  const wa = document.createElement('a');
  wa.href = safeHttpUrl(settings.whatsapp_url) || defaultSettings.whatsapp_url;
  wa.target = '_blank';
  wa.rel = 'noopener';
  wa.className = 'wa-float';
  wa.setAttribute('aria-label', 'Chat WhatsApp Renas Tour');
  wa.title = 'Chat via WhatsApp';
  wa.innerHTML = `
    <svg viewBox="0 0 32 32" aria-hidden="true">
      <path d="M16.01 3C8.83 3 3 8.82 3 16c0 2.29.6 4.53 1.74 6.5L3 29l6.68-1.72A12.95 12.95 0 0 0 16.01 29C23.18 29 29 23.18 29 16S23.18 3 16.01 3zm0 23.62c-2.02 0-4-.54-5.73-1.57l-.41-.24-3.96 1.02 1.06-3.86-.27-.43A10.58 10.58 0 0 1 5.38 16c0-5.86 4.77-10.63 10.63-10.63 5.86 0 10.63 4.77 10.63 10.63 0 5.86-4.77 10.62-10.63 10.62zm5.83-7.95c-.32-.16-1.89-.93-2.18-1.04-.29-.11-.5-.16-.72.16-.21.32-.82 1.04-1.01 1.25-.19.21-.37.24-.69.08-.32-.16-1.35-.5-2.57-1.59-.95-.85-1.59-1.89-1.78-2.21-.19-.32-.02-.49.14-.65.14-.14.32-.37.48-.56.16-.19.21-.32.32-.53.11-.21.05-.4-.03-.56-.08-.16-.72-1.73-.98-2.37-.26-.62-.52-.54-.72-.55h-.61c-.21 0-.56.08-.85.4-.29.32-1.12 1.09-1.12 2.66s1.15 3.09 1.31 3.3c.16.21 2.26 3.45 5.47 4.84.76.33 1.36.53 1.82.68.77.24 1.47.21 2.02.13.62-.09 1.89-.77 2.16-1.52.27-.75.27-1.39.19-1.52-.08-.13-.29-.21-.61-.37z"/>
    </svg>
  `;
  document.body.appendChild(wa);
})();
