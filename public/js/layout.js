/* ==========================================================================
   RENAS TOUR v5 — Shared Sunlit Header, Twilight Footer & WhatsApp Float
   ========================================================================== */

(function initV5Layout() {
  const page = document.body.dataset.page || 'home';
  const routes = window.RENAS_ROUTES || {
    home: '/',
    tours: '/tours',
    tourDetail: '/tour-detail',
    payment: '/payment',
    gallery: '/gallery',
    companyProfile: '/company-profile',
    logo: '/assets/logo.jpg'
  };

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
          <a href="${routes.tours}" class="btn btn-gold v5-nav-mobile-cta">Cari Paket Tour</a>
        </nav>

        <div class="v5-header-right">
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

  // 2. Shared Footer
  const footer = document.getElementById('site-footer');
  if (footer) {
    footer.className = 'v5-footer';
    footer.innerHTML = `
      <div class="container">
        <div class="v5-footer-grid">
          <div>
            <img src="${routes.logo}" alt="Logo Renas Tour" />
            <p style="font-size: 0.91rem; color: rgba(255,255,255,0.72); max-width: 300px;">
              Renas Tour menghadirkan perjalanan luar negeri yang hangat, nyaman, dan terencana rapi ke Singapura, Thailand, serta Vietnam.
            </p>
          </div>

          <div>
            <h4>Navigasi</h4>
            <ul>
              <li><a href="${routes.home}">Home</a></li>
              <li><a href="${routes.tours}">Paket Tour</a></li>
              <li><a href="${routes.gallery}">Gallery</a></li>
              <li><a href="${routes.companyProfile}">Company Profile</a></li>
            </ul>
          </div>

          <div>
            <h4>Destinasi Populer</h4>
            <ul>
              <li><a href="${routes.tours}?cat=Singapore">Singapore</a></li>
              <li><a href="${routes.tours}?cat=Thailand">Thailand</a></li>
              <li><a href="${routes.tours}?cat=Vietnam">Vietnam</a></li>
              <li><a href="${routes.tourDetail}">Singapore Iconic 4H3M</a></li>
            </ul>
          </div>

          <div>
            <h4>Hubungi Kami</h4>
            <ul>
              <li>Jl. Jenderal Sudirman Kav. 45, Jakarta Selatan</li>
              <li>+62 812-8800-9911 (WhatsApp)</li>
              <li>halo@renastour.id</li>
              <li>Senin – Sabtu, 09.00 – 18.00 WIB</li>
            </ul>
          </div>
        </div>

        <div class="v5-pay-strip">
          <span>Metode Pembayaran Resmi:</span>
          <div class="v5-banks">
            <span>BCA</span>
            <span>MANDIRI</span>
            <span>BNI</span>
            <span>QRIS</span>
            <span>VISA</span>
            <span>MASTERCARD</span>
          </div>
        </div>

        <div class="v5-footer-bot">
          <span>&copy; 2026 PT Renas Tour &amp; Travel. Seluruh hak cipta dilindungi.</span>
          <span>Singapura &bull; Thailand &bull; Vietnam</span>
        </div>
      </div>
    `;
  }

  // 3. Floating WhatsApp Button (Every page, bottom-right)
  const wa = document.createElement('a');
  wa.href = 'https://wa.me/6281288009911?text=Halo%20Renas%20Tour%2C%20saya%20ingin%20konsultasi%20paket%20tour.';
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
