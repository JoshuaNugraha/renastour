@extends('layouts.visitor')

@section('title', 'Renas Tour — Gateway to Memorable Asia Journeys')
@section('page', 'home')

@section('content')
  <main>
    <!-- 1. HERO SLIDER + FLOATING TOUR FINDER -->
    <section class="v5-hero-wrap" aria-label="Destinasi Utama">
      <div class="v5-hero">
        <div class="v5-slide active">
          <img src="{{ asset('assets/images/singapore-hero.jpg') }}" alt="Marina Bay Sands Singapura" />
          <div class="v5-slide-scrim"></div>
          <div class="container v5-hero-content">
            <div class="v5-hero-kicker">Singapura &bull; 4 Hari 3 Malam</div>
            <h1 class="v5-hero-title">Singapore Iconic Discovery Bersama Keluarga</h1>
            <p class="v5-hero-caption">
              Terbang nyaman bersama Singapore Airlines menjelajahi Marina Bay Sands, Gardens by the Bay, Jewel Changi, dan Sentosa Island.
            </p>
            <div style="display: flex; gap: 12px; flex-wrap: wrap;">
              <a href="{{ route('visitor.tour-detail') }}" class="btn btn-gold">Lihat Detail Paket</a>
              <a href="{{ route('visitor.tours') }}" class="btn btn-glass">Semua Paket Tour</a>
            </div>
          </div>
        </div>

        <div class="v5-slide">
          <img src="{{ asset('assets/images/thailand-hero.jpg') }}" alt="Wat Arun Bangkok Thailand" />
          <div class="v5-slide-scrim"></div>
          <div class="container v5-hero-content">
            <div class="v5-hero-kicker">Thailand &bull; 5 Hari 4 Malam</div>
            <h1 class="v5-hero-title">Pesona Budaya Bangkok &amp; Pulau Tropis</h1>
            <p class="v5-hero-caption">
              Menyusuri tepi Chao Phraya di depan Wat Arun, wisata belanja malam, hingga jernihnya laguna toska Phi Phi Islands.
            </p>
            <div style="display: flex; gap: 12px; flex-wrap: wrap;">
              <a href="{{ route('visitor.tours', ['cat' => 'Thailand']) }}" class="btn btn-gold">Lihat Tour Thailand</a>
              <a href="{{ route('visitor.gallery') }}" class="btn btn-glass">Gallery Perjalanan</a>
            </div>
          </div>
        </div>

        <div class="v5-slide">
          <img src="{{ asset('assets/images/vietnam-hero.jpg') }}" alt="Ha Long Bay Vietnam" />
          <div class="v5-slide-scrim"></div>
          <div class="container v5-hero-content">
            <div class="v5-hero-kicker">Vietnam &bull; 5 Hari 4 Malam</div>
            <h1 class="v5-hero-title">Pelayaran Ha Long Bay &amp; Lampion Hoi An</h1>
            <p class="v5-hero-caption">
              Nikmati pagi berkabut di antara tebing kapur zamrud Ha Long, jembatan tangan Da Nang, dan suasana hangat kota tua Hoi An.
            </p>
            <div style="display: flex; gap: 12px; flex-wrap: wrap;">
              <a href="{{ route('visitor.tours', ['cat' => 'Vietnam']) }}" class="btn btn-gold">Lihat Tour Vietnam</a>
              <a href="{{ route('visitor.company-profile') }}" class="btn btn-glass">Tentang Renas Tour</a>
            </div>
          </div>
        </div>

        <div class="v5-hero-controls">
          <div class="container v5-controls-row">
            <div class="v5-dots" id="v5-dots" aria-label="Indikator slide">
              <button type="button" class="v5-dot active" data-s="0" aria-label="Slide 1"></button>
              <button type="button" class="v5-dot" data-s="1" aria-label="Slide 2"></button>
              <button type="button" class="v5-dot" data-s="2" aria-label="Slide 3"></button>
            </div>
            <div class="v5-arrows">
              <button type="button" class="v5-arrow" id="v5-prev" aria-label="Slide sebelumnya">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>
              </button>
              <button type="button" class="v5-arrow" id="v5-next" aria-label="Slide berikutnya">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- Floating Tour Finder -->
      <div class="container finder-wrap">
        <form class="finder-card" id="v5-finder">
          <div class="finder-field">
            <label for="f-q">Cari Destinasi</label>
            <input type="text" id="f-q" class="v5-input" placeholder="Marina Bay, Bangkok, Ha Long Bay..." />
          </div>
          <div class="finder-field">
            <label for="f-cat">Negara Tujuan</label>
            <select id="f-cat" class="v5-select">
              <option value="All">Semua Negara</option>
              <option value="Singapore">Singapore</option>
              <option value="Thailand">Thailand</option>
              <option value="Vietnam">Vietnam</option>
            </select>
          </div>
          <div class="finder-field">
            <label for="f-month">Bulan Keberangkatan</label>
            <select id="f-month" class="v5-select">
              <option value="All">Semua Bulan (2026–2027)</option>
              <option value="2026-12">Desember 2026</option>
              <option value="2027-01">Januari 2027</option>
              <option value="2027-02">Februari 2027</option>
              <option value="2027-03">Maret 2027</option>
              <option value="2027-04">April 2027</option>
              <option value="2027-05">Mei 2027</option>
              <option value="2027-06">Juni 2027</option>
              <option value="2027-07">Juli 2027</option>
              <option value="2027-08">Agustus 2027</option>
              <option value="2027-09">September 2027</option>
              <option value="2027-10">Oktober 2027</option>
              <option value="2027-11">November 2027</option>
              <option value="2027-12">Desember 2027</option>
            </select>
          </div>
          <button type="submit" class="btn btn-azure" style="height: 46px; padding: 0 28px;">
            Cari Tour
          </button>
        </form>

        <!-- 3 Quick Destination Portals -->
        <div class="portal-grid">
          <a href="{{ route('visitor.tours', ['cat' => 'Singapore']) }}" class="portal-card">
            <img src="{{ asset('assets/images/singapore-jewel.jpg') }}" alt="Tour Singapore" />
            <div>
              <strong>Singapore</strong>
              <span>Marina Bay, Jewel &amp; Sentosa</span>
            </div>
          </a>
          <a href="{{ route('visitor.tours', ['cat' => 'Thailand']) }}" class="portal-card">
            <img src="{{ asset('assets/images/thailand-island.jpg') }}" alt="Tour Thailand" />
            <div>
              <strong>Thailand</strong>
              <span>Bangkok, Pattaya &amp; Phi Phi</span>
            </div>
          </a>
          <a href="{{ route('visitor.tours', ['cat' => 'Vietnam']) }}" class="portal-card">
            <img src="{{ asset('assets/images/vietnam-hoian.jpg') }}" alt="Tour Vietnam" />
            <div>
              <strong>Vietnam</strong>
              <span>Ha Long, Da Nang &amp; Hoi An</span>
            </div>
          </a>
        </div>
      </div>
    </section>

    <!-- 2. SLIDER LIST PAKET TOUR -->
    <section class="section">
      <div class="container">
        <div class="sec-header">
          <div>
            <h2 class="sec-title">Pilihan Paket <span>Tour Populer</span></h2>
            <p class="sec-sub">Keberangkatan terjadwal dari Jakarta bersama maskapai terpercaya dan akomodasi pilihan.</p>
          </div>
          <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap;">
            <div class="tab-pills" id="v5-home-tabs">
              <button type="button" class="tab-pill active" data-cat="All">Semua</button>
              <button type="button" class="tab-pill" data-cat="Singapore">Singapore</button>
              <button type="button" class="tab-pill" data-cat="Thailand">Thailand</button>
              <button type="button" class="tab-pill" data-cat="Vietnam">Vietnam</button>
            </div>
            <div class="v5-arrows">
              <button type="button" class="v5-arrow light" id="pkg-prev" aria-label="Geser ke kiri">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>
              </button>
              <button type="button" class="v5-arrow light" id="pkg-next" aria-label="Geser ke kanan">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>
              </button>
            </div>
          </div>
        </div>

        <div class="v5-slider-track" id="v5-home-slider"></div>

        <div style="text-align: center; margin-top: 32px;">
          <a href="{{ route('visitor.tours') }}" class="btn btn-outline">Lihat Semua Paket Tour</a>
        </div>
      </div>
    </section>

    <!-- 3. EDUKASI TOUR — FULL-WIDTH WARM SAND-GOLD BAND -->
    <section class="edu-band">
      <div class="container">
        <div class="sec-header">
          <div>
            <h2 class="sec-title">Panduan Singkat Sebelum <span>Berangkat</span></h2>
            <p class="sec-sub">Tiga hal penting agar liburan luar negeri Anda berlangsung santai dan tanpa kendala.</p>
          </div>
        </div>

        <div class="edu-grid">
          <article class="edu-card">
            <div class="edu-icon" aria-hidden="true">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="2" width="16" height="20" rx="2"></rect><circle cx="12" cy="11" r="3"></circle><line x1="8" y1="18" x2="16" y2="18"></line></svg>
            </div>
            <h3>Paspor &amp; Bebas Visa ASEAN</h3>
            <p>
              Pastikan masa berlaku paspor minimal 6 bulan dari tanggal pulang. Wisatawan Indonesia menikmati bebas visa wisata hingga 30 hari ke Singapura, Thailand, dan Vietnam.
            </p>
          </article>

          <article class="edu-card">
            <div class="edu-icon" aria-hidden="true">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line></svg>
            </div>
            <h3>Waktu Terbaik Berkunjung</h3>
            <p>
              Periode November–Maret menawarkan udara sejuk di Thailand dan Vietnam Utara, sedangkan Singapura nyaman dikunjungi sepanjang tahun dengan atraksi indoor dan outdoor yang lengkap.
            </p>
          </article>

          <article class="edu-card">
            <div class="edu-icon" aria-hidden="true">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 2L11 13"></path><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
            </div>
            <h3>Cek Maskapai &amp; Rute Harian</h3>
            <p>
              Seluruh paket Renas Tour mencantumkan maskapai, lokasi hotel strategis, dan jadwal harian secara transparan sehingga perjalanan keluarga terasa santai tanpa terburu-buru.
            </p>
          </article>
        </div>
      </div>
    </section>

    <!-- 4. CTA — SUNLIT AZURE BANNER -->
    <section class="section">
      <div class="container">
        <div class="sunlit-cta">
          <div style="position: relative; z-index: 2;">
            <h2>Rencanakan Liburan Cerah Bersama Renas Tour</h2>
            <p>
              Mulai dari open trip keluarga, bulan madu, hingga gathering perusahaan — konsultan kami siap membantu memilih jadwal dan rute terbaik untuk Anda.
            </p>
            <div style="display: flex; gap: 12px; flex-wrap: wrap;">
              <a href="{{ route('visitor.tours') }}" class="btn btn-gold">Jelajahi Paket Tour</a>
              <a href="https://wa.me/6281288009911?text=Halo%20Renas%20Tour%2C%20saya%20ingin%20konsultasi%20tour." target="_blank" rel="noopener" class="btn btn-glass">Chat WhatsApp</a>
            </div>
          </div>

          <div class="cta-photo-frame">
            <img src="{{ asset('assets/images/travelers-group.jpg') }}" alt="Sahabat Renas Tour" />
          </div>
        </div>
      </div>
    </section>

    <!-- 5. TESTIMONY — FULL-WIDTH SOFT SKY-MIST BAND -->
    <section class="testi-band">
      <div class="container">
        <div class="sec-header" style="justify-content: center; text-align: center;">
          <div>
            <h2 class="sec-title">Cerita Hangat dari <span>Peserta Tour</span></h2>
            <p class="sec-sub" style="margin: 8px auto 0;">Pengalaman nyata para pelanggan yang telah menjelajahi Asia Tenggara bersama tim kami.</p>
          </div>
        </div>

        <div class="testi-grid">
          <article class="testi-card">
            <p class="testi-quote">
              Itinerary Singapura 4 hari terasa pas sekali untuk orang tua dan anak-anak. Hotel sangat dekat MRT, jadwal santai, dan tour leader sabar mendampingi dari bandara.
            </p>
            <div class="testi-person">
              <div class="testi-avatar">DR</div>
              <div>
                <strong style="display: block; font-size: 0.94rem; color: var(--twilight);">Dina Rahmawati</strong>
                <span style="font-size: 0.8rem; color: var(--ink-muted);">Singapore Iconic Discovery 4H3M</span>
              </div>
            </div>
          </article>

          <article class="testi-card">
            <p class="testi-quote">
              Pelayaran di Ha Long Bay dan suasana malam penuh lampion di Hoi An sangat memukau. Semua jadwal makan teratur dan sangat sesuai di lidah keluarga kami.
            </p>
            <div class="testi-person">
              <div class="testi-avatar" style="background: var(--gold); color: var(--twilight);">BP</div>
              <div>
                <strong style="display: block; font-size: 0.94rem; color: var(--twilight);">Budi Prakoso</strong>
                <span style="font-size: 0.8rem; color: var(--ink-muted);">Hanoi &amp; Ha Long Bay Cruise 5H4M</span>
              </div>
            </div>
          </article>

          <article class="testi-card">
            <p class="testi-quote">
              Company outing ke Bangkok dan Pattaya berjalan sangat lancar. Mulai dari urusan bagasi, bus wisata yang nyaman, hingga waktu belanja semua tertata rapi.
            </p>
            <div class="testi-person">
              <div class="testi-avatar" style="background: var(--twilight);">NS</div>
              <div>
                <strong style="display: block; font-size: 0.94rem; color: var(--twilight);">Nadia Salsabila</strong>
                <span style="font-size: 0.8rem; color: var(--ink-muted);">Bangkok &amp; Pattaya Golden Heritage</span>
              </div>
            </div>
          </article>
        </div>
      </div>
    </section>
  </main>
@endsection

@push('scripts')
  <script>
    // Hero Slider with Dots & Left/Right Arrows
    (function initV5Hero() {
      const slides = document.querySelectorAll('.v5-slide');
      const dots = document.querySelectorAll('#v5-dots .v5-dot');
      let cur = 0;
      let timer;

      function go(n) {
        slides[cur].classList.remove('active');
        dots[cur].classList.remove('active');
        cur = (n + slides.length) % slides.length;
        slides[cur].classList.add('active');
        dots[cur].classList.add('active');
      }

      function auto() {
        clearInterval(timer);
        timer = setInterval(() => go(cur + 1), 6200);
      }

      dots.forEach((b) => b.addEventListener('click', () => { go(Number(b.dataset.s)); auto(); }));
      document.getElementById('v5-prev').addEventListener('click', () => { go(cur - 1); auto(); });
      document.getElementById('v5-next').addEventListener('click', () => { go(cur + 1); auto(); });
      auto();
    })();

    // Floating Finder -> Tours page
    document.getElementById('v5-finder').addEventListener('submit', (e) => {
      e.preventDefault();
      const params = new URLSearchParams();
      const q = document.getElementById('f-q').value.trim();
      const cat = document.getElementById('f-cat').value;
      const month = document.getElementById('f-month').value;
      if (q) params.set('q', q);
      if (cat !== 'All') params.set('cat', cat);
      if (month !== 'All') params.set('month', month);
      const toursUrl = window.RENAS_ROUTES.tours;
      window.location.href = params.toString() ? `${toursUrl}?${params}` : toursUrl;
    });

    // Home Tour Card Slider
    (function initV5Slider() {
      const track = document.getElementById('v5-home-slider');
      const tabs = document.querySelectorAll('#v5-home-tabs .tab-pill');
      const tourDetailUrl = window.RENAS_ROUTES.tourDetail;

      function render(cat) {
        const list = cat === 'All' ? RENAS_TOURS : RENAS_TOURS.filter((t) => t.category === cat);
        track.innerHTML = list.map((t) => {
          const tag = t.clickable ? 'a' : 'article';
          const href = t.clickable ? `href="${tourDetailUrl}"` : '';
          const cls = t.clickable ? '' : 'is-static';
          return `
            <${tag} ${href} class="tour-card ${cls}" ${!t.clickable ? 'data-static="1"' : ''}>
              <div class="tour-thumb">
                <img src="${t.image}" alt="${t.title}" />
              </div>
              <div class="tour-body">
                <div class="tour-meta">
                  <span>${t.category}</span>
                  <span>${t.durationLabel}</span>
                </div>
                <h3 class="tour-title">${t.title}</h3>
                <p class="tour-desc">${t.shortDesc}</p>
                <div class="tour-submeta">
                  <span>${t.airline}</span>
                  <span>Mulai: ${t.nextDate}</span>
                </div>
                <div class="tour-foot">
                  <div>
                    <span class="tour-price-sub">Mulai dari /pax</span>
                    <span class="tour-price">${formatIDR(t.price)}</span>
                  </div>
                  <span class="tour-go" aria-hidden="true">&rarr;</span>
                </div>
              </div>
            </${tag}>
          `;
        }).join('');

        track.querySelectorAll('[data-static]').forEach((el) => {
          el.addEventListener('click', () => {
            showToast('Halaman detail aktif tersedia pada paket Singapore Iconic Discovery 4H3M.');
          });
        });
      }

      tabs.forEach((btn) => {
        btn.addEventListener('click', () => {
          tabs.forEach((b) => b.classList.remove('active'));
          btn.classList.add('active');
          render(btn.dataset.cat);
          track.scrollTo({ left: 0, behavior: 'smooth' });
        });
      });

      const step = () => Math.max(track.clientWidth * 0.65, 320);
      document.getElementById('pkg-next').addEventListener('click', () => track.scrollBy({ left: step(), behavior: 'smooth' }));
      document.getElementById('pkg-prev').addEventListener('click', () => track.scrollBy({ left: -step(), behavior: 'smooth' }));

      render('All');
    })();
  </script>
@endpush
