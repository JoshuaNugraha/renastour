@extends('layouts.visitor')

@section('title', $tourDetail['name'].' — Renas Tour')
@section('page', 'tours')

@section('content')
  @php
    $images = $tourDetail['images'];
    $departures = $tourDetail['departures'];
    $firstDeparture = $departures[0] ?? null;
    $firstDepartureId = $firstDeparture['id'] ?? null;
    $variantItineraries = $tourDetail['itineraries']['by_variant'];
    $initialItineraries = ($firstDepartureId !== null && isset($variantItineraries[$firstDepartureId]) && $variantItineraries[$firstDepartureId] !== [])
        ? $variantItineraries[$firstDepartureId]
        : $tourDetail['itineraries']['default'];
    $initialAdults = ($firstDeparture !== null && $firstDeparture['quota'] !== null && $firstDeparture['quota'] < 2)
        ? max(1, (int) $firstDeparture['quota'])
        : 2;
    $initialTotal = $firstDeparture !== null
        ? (float) $firstDeparture['price_adult'] * $initialAdults
        : 0.0;
  @endphp

  <main class="section" style="padding-top: 34px;">
    <div class="container">
      <div style="margin-bottom: 18px;">
        <a href="{{ route('visitor.tours') }}" style="font-weight: 600; font-size: 0.92rem; color: var(--azure);">&larr; Kembali ke Daftar Paket Tour</a>
      </div>

      <div class="detail-layout">
        <!-- Overview: Photo Slider, Details, Specs -->
        <div class="detail-overview">
          <div class="detail-slider" id="v5-d-slider">
            @foreach ($images as $imageIndex => $image)
              <img
                src="{{ $image['url'] }}"
                alt="{{ $image['alt'] }}"
                class="{{ $imageIndex === 0 ? 'active' : '' }}"
              />
            @endforeach

            @if (count($images) > 1)
              <div class="v5-arrows" style="position: absolute; right: 16px; bottom: 16px;">
                <button type="button" class="v5-arrow" id="d-prev" aria-label="Foto sebelumnya">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>
                </button>
                <button type="button" class="v5-arrow" id="d-next" aria-label="Foto berikutnya">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>
                </button>
              </div>
            @endif
          </div>

          @if (count($images) > 1)
            <div class="detail-thumbs" id="v5-d-thumbs">
              @foreach ($images as $imageIndex => $image)
                <button type="button" class="thumb-btn{{ $imageIndex === 0 ? ' active' : '' }}" data-i="{{ $imageIndex }}">
                  <img src="{{ $image['url'] }}" alt="{{ $image['alt'] }}" />
                </button>
              @endforeach
            </div>
          @endif

          <h1 class="sec-title" style="margin-bottom: 12px;">{{ $tourDetail['name'] }}</h1>
          @if ($tourDetail['description'] !== null)
            <p style="color: var(--ink-muted); font-size: 0.98rem;">
              {{ $tourDetail['description'] }}
            </p>
          @endif

          <!-- Specs: Kategori, Durasi, Rute -->
          <div class="specs-grid">
            <div class="spec-box">
              <small>Kategori</small>
              <strong>{{ $tourDetail['category_name'] }}</strong>
            </div>
            <div class="spec-box">
              <small>Durasi Perjalanan</small>
              <strong id="v5-spec-duration">{{ $tourDetail['duration_label'] }}</strong>
            </div>
            <div class="spec-box">
              <small>Rute Perjalanan</small>
              <strong>{{ $tourDetail['route_label'] }}</strong>
            </div>
          </div>
        </div>

        <!-- Booking Card (before Itinerary in DOM & mobile/tablet flow, sticky right on desktop) -->
        <aside class="booking-card detail-booking" aria-label="Pemesanan Paket">
          <div style="padding-bottom: 18px; margin-bottom: 18px; border-bottom: 1px dashed var(--border);">
            <span style="font-size: 0.82rem; color: var(--ink-muted);">Harga per peserta dewasa</span>
            <div id="v5-price-adult" style="font-family: var(--font-display); font-size: 1.9rem; font-weight: 800; color: var(--gold-hover); line-height: 1.15;">
              {{ $tourDetail['price_adult_formatted'] }}
            </div>
            <span id="v5-price-child" style="font-size: 0.82rem; color: var(--ink-muted);">
              @if ($tourDetail['price_child_formatted'] !== null)
                Anak (2–11 tahun): {{ $tourDetail['price_child_formatted'] }}
              @endif
            </span>
          </div>

          @if ($departures !== [])
            <h4 style="font-size: 0.92rem; color: var(--twilight); margin-bottom: 10px;">
              {{ count($departures) > 1 ? 'Pilih Tanggal Keberangkatan' : 'Tanggal Keberangkatan' }}
            </h4>

            @foreach ($departures as $departureIndex => $departure)
              <label class="radio-opt" @if ($loop->last) style="margin-bottom: 20px;" @endif>
                <span style="display: flex; align-items: center; gap: 9px; font-weight: 600; color: var(--twilight);">
                  <input
                    type="radio"
                    name="v5-date"
                    value="{{ $departureIndex }}"
                    @checked($departureIndex === 0)
                  />
                  <span>{{ $departure['date_short_label'] }}</span>
                </span>
                <span style="font-size: 0.78rem; color: var(--ink-muted);">{{ $departure['quota_label'] }}</span>
              </label>
            @endforeach

            <h4 style="font-size: 0.92rem; color: var(--twilight); margin-bottom: 4px;">Jumlah Peserta</h4>
            <div class="pax-line">
              <div>
                <strong style="display: block; font-size: 0.92rem; color: var(--twilight);">Dewasa</strong>
                <small style="color: var(--ink-muted);">12 tahun ke atas</small>
              </div>
              <div style="display: flex; align-items: center; gap: 12px;">
                <button type="button" class="pax-btn" id="a-min">&minus;</button>
                <strong id="a-val" style="min-width: 20px; text-align: center;">{{ $initialAdults }}</strong>
                <button type="button" class="pax-btn" id="a-add">+</button>
              </div>
            </div>

            <div class="pax-line" style="border-bottom: none;">
              <div>
                <strong style="display: block; font-size: 0.92rem; color: var(--twilight);">Anak</strong>
                <small style="color: var(--ink-muted);">2 – 11 tahun</small>
              </div>
              <div style="display: flex; align-items: center; gap: 12px;">
                <button type="button" class="pax-btn" id="c-min">&minus;</button>
                <strong id="c-val" style="min-width: 20px; text-align: center;">0</strong>
                <button type="button" class="pax-btn" id="c-add">+</button>
              </div>
            </div>

            <div style="display: flex; justify-content: space-between; align-items: center; margin: 18px 0 20px; padding-top: 16px; border-top: 1px dashed var(--border);">
              <span style="font-weight: 600; color: var(--ink-muted);">Total Estimasi</span>
              <strong id="v5-total" style="font-family: var(--font-display); font-size: 1.42rem; color: var(--twilight);">
                Rp {{ number_format((int) round($initialTotal), 0, ',', '.') }}
              </strong>
            </div>

            <button type="button" id="v5-go-pay" class="btn btn-gold" style="width: 100%; padding: 15px;">
              Lanjut ke Info Peserta
            </button>
          @else
            <div style="background: var(--pearl); border-radius: 14px; padding: 16px; margin-bottom: 18px; font-size: 0.9rem; color: var(--ink-muted);">
              Jadwal keberangkatan aktif untuk paket ini sedang diperbarui. Hubungi tim kami untuk mendapatkan jadwal dan penawaran terbaru.
            </div>

            <a
              href="{{ $tourWhatsappUrl }}"
              target="_blank"
              rel="noopener"
              class="btn btn-gold"
              style="width: 100%; padding: 15px; text-align: center;"
            >
              Tanya Jadwal via WhatsApp
            </a>
          @endif

          <div style="text-align: center; margin-top: 14px;">
            <button type="button" id="v5-open-sk" style="background: none; border: none; color: var(--azure); font-weight: 600; font-size: 0.88rem; cursor: pointer; text-decoration: underline; text-underline-offset: 4px;">
              Syarat &amp; Ketentuan
            </button>
          </div>
        </aside>

        <!-- Itinerary Perjalanan -->
        <section class="detail-itinerary" aria-label="Itinerary Perjalanan">
          <h2 style="font-size: 1.45rem; color: var(--twilight);">Itinerary Perjalanan</h2>
          <p style="font-size: 0.92rem; color: var(--ink-muted); margin-top: 4px;">Jadwal kegiatan harian yang terstruktur rapi untuk kenyamanan rombongan.</p>

          <div class="itin-stack" id="v5-itin-stack">
            @forelse ($initialItineraries as $itineraryItem)
              <details class="itin-item"{{ (int) $itineraryItem['day'] === 1 ? ' open' : '' }}>
                <summary class="itin-summary">
                  <div class="itin-summary-head">
                    <div class="itin-day">Hari {{ $itineraryItem['day'] }}</div>
                    <h4>{{ $itineraryItem['title'] }}</h4>
                  </div>
                  <span class="itin-chevron" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
                  </span>
                </summary>
                @if ($itineraryItem['description'] !== null)
                  <div class="itin-body">
                    <p>{{ $itineraryItem['description'] }}</p>
                  </div>
                @endif
              </details>
            @empty
              <article class="itin-item">
                <div class="itin-day">Informasi Itinerary</div>
                <h4>Brosur Itinerary Harian Tersedia via Tim Renas Tour</h4>
                <p>
                  Detail jadwal harian untuk paket {{ $tourDetail['name'] }} sedang diperbarui. Hubungi konsultan kami melalui
                  <a href="{{ $tourWhatsappUrl }}" target="_blank" rel="noopener" style="color: var(--azure); font-weight: 600; text-decoration: underline;">WhatsApp</a>
                  untuk mendapatkan itinerary lengkap.
                </p>
              </article>
            @endforelse
          </div>
        </section>
      </div>
    </div>
  </main>

  <!-- Modal Syarat & Ketentuan -->
  <div class="modal-bg" id="v5-sk-modal" role="dialog" aria-modal="true" aria-labelledby="v5-sk-title">
    <div class="modal-card">
      <div class="modal-head">
        <h3 id="v5-sk-title" style="color: var(--twilight);">Syarat &amp; Ketentuan Renas Tour</h3>
        <button type="button" class="v5-arrow light" id="v5-sk-close" aria-label="Tutup" style="width: 36px; height: 36px;">&times;</button>
      </div>
      <div class="modal-body">
        <ol>
          <li><strong>Pendaftaran &amp; Uang Muka:</strong> Kursi dikonfirmasi setelah penyerahan salinan paspor aktif dan pembayaran uang muka minimal 30% dari total harga paket.</li>
          <li><strong>Pelunasan:</strong> Pelunasan biaya tour wajib dilakukan maksimal 14 hari kalender sebelum tanggal keberangkatan.</li>
          <li><strong>Masa Berlaku Paspor:</strong> Paspor peserta wajib berlaku minimal 6 bulan terhitung sejak tanggal kepulangan ke Indonesia.</li>
          <li><strong>Kebijakan Pembatalan:</strong> Pembatalan &gt;30 hari sebelum berangkat dikenakan potongan 20%; 15–29 hari sebesar 50%; kurang dari 14 hari biaya tidak dapat dikembalikan kecuali digantikan peserta lain.</li>
          <li><strong>Penyesuaian Jadwal:</strong> Urutan kunjungan itinerary dapat menyesuaikan cuaca atau jadwal maskapai setempat tanpa mengurangi destinasi utama.</li>
          <li><strong>Fasilitas Termasuk:</strong> Tiket pesawat PP sesuai paket, bagasi tercatat, hotel pilihan, transportasi AC, tiket masuk objek utama, serta pendampingan tour leader.</li>
        </ol>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn btn-azure" id="v5-sk-ok">Saya Mengerti</button>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
  <script>
    const tourDetailData = {{ Js::from($tourDetail) }};
    const whatsappConsultUrl = {{ Js::from($tourWhatsappUrl) }};

    function escapeDetailHtml(value) {
      return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
    }

    // Photo Slider
    (function initSlider() {
      const imgs = document.querySelectorAll('#v5-d-slider img');
      const thumbs = document.querySelectorAll('#v5-d-thumbs .thumb-btn');
      const prevBtn = document.getElementById('d-prev');
      const nextBtn = document.getElementById('d-next');
      if (imgs.length <= 1) return;

      let i = 0;
      function show(n) {
        imgs[i].classList.remove('active');
        if (thumbs[i]) thumbs[i].classList.remove('active');
        i = (n + imgs.length) % imgs.length;
        imgs[i].classList.add('active');
        if (thumbs[i]) thumbs[i].classList.add('active');
      }
      if (prevBtn) prevBtn.addEventListener('click', () => show(i - 1));
      if (nextBtn) nextBtn.addEventListener('click', () => show(i + 1));
      thumbs.forEach((b) => b.addEventListener('click', () => show(Number(b.dataset.i))));
    })();

    // Dynamic Departure, Itinerary & Price Calculator
    (function initCalc() {
      const departures = Array.isArray(tourDetailData.departures) ? tourDetailData.departures : [];
      if (!departures.length) return;

      const dateInputs = document.querySelectorAll('input[name="v5-date"]');
      const priceAdultEl = document.getElementById('v5-price-adult');
      const priceChildEl = document.getElementById('v5-price-child');
      const specDurationEl = document.getElementById('v5-spec-duration');
      const itinStackEl = document.getElementById('v5-itin-stack');
      const aEl = document.getElementById('a-val');
      const cEl = document.getElementById('c-val');
      const tot = document.getElementById('v5-total');
      const goPayBtn = document.getElementById('v5-go-pay');

      let selectedIndex = 0;
      let a = Number(aEl.textContent) || 2;
      let c = 0;

      function currentDeparture() {
        return departures[selectedIndex] || departures[0];
      }

      function maxTotalPax(departure) {
        if (departure && departure.quota !== null && Number(departure.quota) > 0) {
          return Number(departure.quota);
        }
        return 25;
      }

      function renderItineraries(departure) {
        if (!itinStackEl || !tourDetailData.itineraries) return;
        const byVariant = tourDetailData.itineraries.by_variant || {};
        const variantItems = departure && departure.id !== null ? byVariant[departure.id] : null;
        const items = Array.isArray(variantItems) && variantItems.length
          ? variantItems
          : (Array.isArray(tourDetailData.itineraries.default) ? tourDetailData.itineraries.default : []);

        if (!items.length) {
          itinStackEl.innerHTML = `
            <article class="itin-item">
              <div class="itin-day">Informasi Itinerary</div>
              <h4>Brosur Itinerary Harian Tersedia via Tim Renas Tour</h4>
              <p>
                Detail jadwal harian untuk paket ${escapeDetailHtml(tourDetailData.name)} sedang diperbarui. Hubungi konsultan kami melalui
                <a href="${escapeDetailHtml(whatsappConsultUrl)}" target="_blank" rel="noopener" style="color: var(--azure); font-weight: 600; text-decoration: underline;">WhatsApp</a>
                untuk mendapatkan itinerary lengkap.
              </p>
            </article>
          `;
          return;
        }

        itinStackEl.innerHTML = items.map((item) => `
          <details class="itin-item"${Number(item.day) === 1 ? ' open' : ''}>
            <summary class="itin-summary">
              <div class="itin-summary-head">
                <div class="itin-day">Hari ${escapeDetailHtml(item.day)}</div>
                <h4>${escapeDetailHtml(item.title)}</h4>
              </div>
              <span class="itin-chevron" aria-hidden="true">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
              </span>
            </summary>
            ${item.description ? `<div class="itin-body"><p>${escapeDetailHtml(item.description)}</p></div>` : ''}
          </details>
        `).join('');
      }

      function update() {
        const dep = currentDeparture();
        const limit = maxTotalPax(dep);
        if (a + c > limit) {
          c = Math.max(0, Math.min(c, limit - 1));
          a = Math.max(1, Math.min(a, limit - c));
        }

        const adultPrice = Number(dep.price_adult || 0);
        const childPrice = Number(dep.price_child || 0);

        if (priceAdultEl) priceAdultEl.textContent = formatIDR(adultPrice);
        if (priceChildEl) {
          priceChildEl.textContent = `Anak (2–11 tahun): ${formatIDR(childPrice)}`;
        }
        if (specDurationEl && dep.duration_label) {
          specDurationEl.textContent = dep.duration_label;
        }

        aEl.textContent = a;
        cEl.textContent = c;
        tot.textContent = formatIDR(a * adultPrice + c * childPrice);
      }

      dateInputs.forEach((input) => {
        input.addEventListener('change', () => {
          selectedIndex = Number(input.value) || 0;
          update();
          renderItineraries(currentDeparture());
        });
      });

      document.getElementById('a-min').addEventListener('click', () => {
        if (a > 1) { a--; update(); }
      });
      document.getElementById('a-add').addEventListener('click', () => {
        const dep = currentDeparture();
        if (a < 15 && a + c < maxTotalPax(dep)) { a++; update(); }
      });
      document.getElementById('c-min').addEventListener('click', () => {
        if (c > 0) { c--; update(); }
      });
      document.getElementById('c-add').addEventListener('click', () => {
        const dep = currentDeparture();
        if (c < 10 && a + c < maxTotalPax(dep)) { c++; update(); }
      });

      if (goPayBtn) {
        goPayBtn.addEventListener('click', () => {
          const dep = currentDeparture();
          const adultPrice = Number(dep.price_adult || 0);
          const childPrice = Number(dep.price_child || 0);
          try {
            sessionStorage.setItem('renasV5Booking', JSON.stringify({
              tourId: tourDetailData.id,
              tourSlug: tourDetailData.slug,
              tourCode: tourDetailData.code,
              variantId: dep.id,
              variantCode: dep.code,
              title: tourDetailData.name,
              airline: tourDetailData.route_label,
              route: tourDetailData.route_label,
              duration: dep.duration_label || tourDetailData.duration_label,
              date: dep.date_label,
              adults: a,
              children: c,
              priceAdult: adultPrice,
              priceChild: childPrice,
              total: a * adultPrice + c * childPrice,
              imageUrl: Array.isArray(tourDetailData.images) && tourDetailData.images[0] ? tourDetailData.images[0].url : null,
              detailUrl: tourDetailData.detail_url
            }));
          } catch (e) {}
          window.location.href = window.RENAS_ROUTES.participants;
        });
      }

      update();
    })();

    // S&K Modal
    (function initModal() {
      const m = document.getElementById('v5-sk-modal');
      const close = () => m.classList.remove('open');
      document.getElementById('v5-open-sk').addEventListener('click', () => m.classList.add('open'));
      document.getElementById('v5-sk-close').addEventListener('click', close);
      document.getElementById('v5-sk-ok').addEventListener('click', close);
      m.addEventListener('click', (e) => { if (e.target === m) close(); });
      document.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });
    })();
  </script>
@endpush
