@extends('layouts.visitor')

@section('title', 'Renas Tour — Gateway to Memorable Asia Journeys')
@section('page', 'home')

@section('content')
  <main>
    <!-- 1. HERO SLIDER + FLOATING TOUR FINDER -->
    <section class="v5-hero-wrap" aria-label="Destinasi Utama">
      <div class="v5-hero">
        @foreach ($heroSlides as $heroIndex => $heroSlide)
          <div class="v5-slide{{ $heroIndex === 0 ? ' active' : '' }}">
            <img src="{{ $heroSlide['image_url'] }}" alt="{{ $heroSlide['image_alt'] }}" />
            <div class="v5-slide-scrim"></div>
            <div class="container v5-hero-content">
              @if ($heroSlide['kicker'] !== null)
                <div class="v5-hero-kicker">{{ $heroSlide['kicker'] }}</div>
              @endif
              @if ($heroIndex === 0)
                <h1 class="v5-hero-title">{{ $heroSlide['title'] }}</h1>
              @else
                <h2 class="v5-hero-title">{{ $heroSlide['title'] }}</h2>
              @endif
              @if ($heroSlide['caption'] !== null)
                <p class="v5-hero-caption">{{ $heroSlide['caption'] }}</p>
              @endif
              @if ($heroSlide['primary_button_url'] !== null || $heroSlide['secondary_button_url'] !== null)
                <div style="display: flex; gap: 12px; flex-wrap: wrap;">
                  @if ($heroSlide['primary_button_url'] !== null && $heroSlide['primary_button_label'] !== null)
                    <a
                      href="{{ $heroSlide['primary_button_url'] }}"
                      class="btn btn-gold"
                      @if (! str_starts_with($heroSlide['primary_button_url'], '/')) target="_blank" rel="noopener" @endif
                    >{{ $heroSlide['primary_button_label'] }}</a>
                  @endif
                  @if ($heroSlide['secondary_button_url'] !== null && $heroSlide['secondary_button_label'] !== null)
                    <a
                      href="{{ $heroSlide['secondary_button_url'] }}"
                      class="btn btn-glass"
                      @if (! str_starts_with($heroSlide['secondary_button_url'], '/')) target="_blank" rel="noopener" @endif
                    >{{ $heroSlide['secondary_button_label'] }}</a>
                  @endif
                </div>
              @endif
            </div>
          </div>
        @endforeach

        @if (count($heroSlides) > 1)
          <div class="v5-hero-controls">
            <div class="container v5-controls-row">
              <div class="v5-dots" id="v5-dots" aria-label="Indikator slide">
                @foreach ($heroSlides as $heroIndex => $heroSlide)
                  <button
                    type="button"
                    class="v5-dot{{ $heroIndex === 0 ? ' active' : '' }}"
                    data-s="{{ $heroIndex }}"
                    aria-label="Slide {{ $heroIndex + 1 }}"
                  ></button>
                @endforeach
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
        @endif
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
          @foreach ($portalItems as $portalItem)
            <a
              href="{{ $portalItem['href'] }}"
              class="portal-card{{ $portalItem['type'] === 'cta' ? ' portal-card--cta portal-card--cta-'.$portalItem['variant'] : '' }}"
              data-portal-type="{{ $portalItem['type'] }}"
              @if ($portalItem['external']) target="_blank" rel="noopener" @endif
            >
              @if ($portalItem['image_url'] !== null)
                <img src="{{ $portalItem['image_url'] }}" alt="{{ $portalItem['image_alt'] }}" />
              @else
                <div class="portal-card-media" aria-hidden="true">
                  @if ($portalItem['icon'] === 'compass')
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"></polygon></svg>
                  @elseif ($portalItem['icon'] === 'whatsapp')
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path></svg>
                  @elseif ($portalItem['icon'] === 'gallery')
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline></svg>
                  @else
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                  @endif
                </div>
              @endif
              <div>
                <strong>{{ $portalItem['title'] }}</strong>
                <span>{{ $portalItem['subtitle'] }}</span>
              </div>
            </a>
          @endforeach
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
    @if ($eduBand['items'] !== [])
      <section class="edu-band">
        <div class="container">
          <div class="sec-header">
            <div>
              <h2 class="sec-title">
                {{ $eduBand['title'] }}
                @if ($eduBand['title_highlight'] !== null)
                  <span>{{ $eduBand['title_highlight'] }}</span>
                @endif
              </h2>
              @if ($eduBand['subtitle'] !== null)
                <p class="sec-sub">{{ $eduBand['subtitle'] }}</p>
              @endif
            </div>
          </div>

          <div class="edu-grid">
            @foreach ($eduBand['items'] as $eduItem)
              <article class="edu-card">
                <div class="edu-icon" aria-hidden="true">
                  @if ($eduItem['icon'] === 'sun')
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line></svg>
                  @elseif ($eduItem['icon'] === 'plane')
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 2L11 13"></path><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
                  @elseif ($eduItem['icon'] === 'luggage')
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="7" width="12" height="14" rx="2"></rect><path d="M9 7V5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
                  @elseif ($eduItem['icon'] === 'shield')
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path><polyline points="9 12 11 14 15 10"></polyline></svg>
                  @elseif ($eduItem['icon'] === 'wallet')
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 12V8H6a2 2 0 0 1-2-2c0-1.1.9-2 2-2h12v4"></path><path d="M4 6v12c0 1.1.9 2 2 2h14v-4"></path><path d="M18 12a2 2 0 0 0 0 4h4v-4h-4z"></path></svg>
                  @else
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="2" width="16" height="20" rx="2"></rect><circle cx="12" cy="11" r="3"></circle><line x1="8" y1="18" x2="16" y2="18"></line></svg>
                  @endif
                </div>
                <h3>{{ $eduItem['title'] }}</h3>
                <p>{{ $eduItem['description'] }}</p>
              </article>
            @endforeach
          </div>
        </div>
      </section>
    @endif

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
              <a href="{{ $homeWhatsappUrl }}" target="_blank" rel="noopener" class="btn btn-glass">Chat WhatsApp</a>
            </div>
          </div>

          <div class="cta-photo-frame">
            <img src="{{ asset('assets/images/travelers-group.jpg') }}" alt="Sahabat Renas Tour" />
          </div>
        </div>
      </div>
    </section>

    <!-- 5. TESTIMONY — FULL-WIDTH SOFT SKY-MIST BAND -->
    @if ($testimonies['items'] !== [])
      <section class="testi-band">
        <div class="container">
          <div class="sec-header" style="justify-content: center; text-align: center;">
            <div>
              <h2 class="sec-title">
                {{ $testimonies['title'] }}
                @if ($testimonies['title_highlight'] !== null)
                  <span>{{ $testimonies['title_highlight'] }}</span>
                @endif
              </h2>
              @if ($testimonies['subtitle'] !== null)
                <p class="sec-sub" style="margin: 8px auto 0;">{{ $testimonies['subtitle'] }}</p>
              @endif
            </div>
          </div>

          <div class="testi-grid">
            @foreach ($testimonies['items'] as $testimony)
              <article class="testi-card">
                <p class="testi-quote">{{ $testimony['quote'] }}</p>
                <div class="testi-person">
                  <div class="testi-avatar{{ in_array($testimony['avatar_tone'], ['gold', 'twilight'], true) ? ' testi-avatar--'.$testimony['avatar_tone'] : '' }}">
                    {{ $testimony['initials'] }}
                  </div>
                  <div>
                    <strong style="display: block; font-size: 0.94rem; color: var(--twilight);">{{ $testimony['name'] }}</strong>
                    @if ($testimony['tour_label'] !== null)
                      <span style="font-size: 0.8rem; color: var(--ink-muted);">{{ $testimony['tour_label'] }}</span>
                    @endif
                  </div>
                </div>
              </article>
            @endforeach
          </div>
        </div>
      </section>
    @endif
  </main>
@endsection

@push('scripts')
  <script>
    // Hero Slider with Dots & Left/Right Arrows
    (function initV5Hero() {
      const slides = document.querySelectorAll('.v5-slide');
      const dots = document.querySelectorAll('#v5-dots .v5-dot');
      const prevBtn = document.getElementById('v5-prev');
      const nextBtn = document.getElementById('v5-next');
      if (slides.length <= 1) return;

      let cur = 0;
      let timer;

      function go(n) {
        slides[cur].classList.remove('active');
        if (dots[cur]) dots[cur].classList.remove('active');
        cur = (n + slides.length) % slides.length;
        slides[cur].classList.add('active');
        if (dots[cur]) dots[cur].classList.add('active');
      }

      function auto() {
        clearInterval(timer);
        timer = setInterval(() => go(cur + 1), 6200);
      }

      dots.forEach((b) => b.addEventListener('click', () => { go(Number(b.dataset.s)); auto(); }));
      if (prevBtn) prevBtn.addEventListener('click', () => { go(cur - 1); auto(); });
      if (nextBtn) nextBtn.addEventListener('click', () => { go(cur + 1); auto(); });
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
