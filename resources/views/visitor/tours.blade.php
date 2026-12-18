@extends('layouts.visitor')

@section('title', 'Daftar Paket Tour — Renas Tour')
@section('page', 'tours')

@section('content')
  <main>
    <section class="daylight-banner">
      <div class="container">
        <h1>Daftar Paket Tour</h1>
        <p>Temukan jadwal keberangkatan ke Singapura, Thailand, dan Vietnam berdasarkan bulan, durasi, serta rentang harga yang sesuai.</p>
      </div>
    </section>

    <section class="section" style="padding-top: 38px;">
      <div class="container">
        <!-- Toolbar: Search, Category (Singapore/Thailand/Vietnam), Month (Jan-Des + Tahun) -->
        <div class="tours-toolbar">
          <input type="search" id="v5-search" class="v5-input" placeholder="Cari tujuan, kota, maskapai, atau nama paket..." />

          <div class="tab-pills" id="v5-cats" role="tablist" aria-label="Filter Negara">
            <button type="button" class="tab-pill active" data-cat="All">Semua</button>
            <button type="button" class="tab-pill" data-cat="Singapore">Singapore</button>
            <button type="button" class="tab-pill" data-cat="Thailand">Thailand</button>
            <button type="button" class="tab-pill" data-cat="Vietnam">Vietnam</button>
          </div>

          <select id="v5-month" class="v5-select" aria-label="Filter Bulan">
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

        <div class="tours-shell">
          <!-- Sidebar: Range Harga & Berapa Lama -->
          <aside class="sidebar-card" aria-label="Filter Sidebar">
            <div class="side-group">
              <h4>Range Harga Maksimal</h4>
              <div style="display: flex; justify-content: space-between; font-size: 0.85rem; font-weight: 700; color: var(--azure); margin-bottom: 10px;">
                <span>Rp 6.000.000</span>
                <span id="v5-price-out">Rp 12.000.000</span>
              </div>
              <input type="range" id="v5-price" min="6500000" max="12000000" step="250000" value="12000000" style="width: 100%; accent-color: var(--azure); cursor: pointer;" />
            </div>

            <div class="side-group">
              <h4>Berapa Lama</h4>
              <label class="chk-opt">
                <input type="checkbox" class="v5-dur" value="3" />
                <span>3 Hari 2 Malam</span>
              </label>
              <label class="chk-opt">
                <input type="checkbox" class="v5-dur" value="4" />
                <span>4 Hari 3 Malam</span>
              </label>
              <label class="chk-opt">
                <input type="checkbox" class="v5-dur" value="5" />
                <span>5 Hari 4 Malam</span>
              </label>
            </div>

            <button type="button" id="v5-reset" class="btn btn-outline" style="width: 100%;">Reset Filter</button>
          </aside>

          <!-- Tour List -->
          <div>
            <div style="margin-bottom: 16px; font-size: 0.9rem; color: var(--ink-muted);" id="v5-count">Menampilkan 6 paket tour</div>
            <div class="tours-grid" id="v5-grid"></div>
          </div>
        </div>
      </div>
    </section>
  </main>
@endsection

@push('scripts')
  <script>
    (function initV5Tours() {
      const grid = document.getElementById('v5-grid');
      const countEl = document.getElementById('v5-count');
      const searchEl = document.getElementById('v5-search');
      const monthEl = document.getElementById('v5-month');
      const priceEl = document.getElementById('v5-price');
      const priceOut = document.getElementById('v5-price-out');
      const catBtns = document.querySelectorAll('#v5-cats .tab-pill');
      const durChecks = document.querySelectorAll('.v5-dur');
      const tourDetailUrl = window.RENAS_ROUTES.tourDetail;

      let activeCat = 'All';

      const params = new URLSearchParams(window.location.search);
      if (params.get('q')) searchEl.value = params.get('q');
      if (params.get('month')) monthEl.value = params.get('month');
      const urlCat = params.get('cat');
      if (urlCat && ['Singapore', 'Thailand', 'Vietnam'].includes(urlCat)) {
        activeCat = urlCat;
        catBtns.forEach((b) => b.classList.toggle('active', b.dataset.cat === activeCat));
      }

      function render() {
        const q = searchEl.value.trim().toLowerCase();
        const maxPrice = Number(priceEl.value);
        const month = monthEl.value;
        const durs = Array.from(durChecks).filter((c) => c.checked).map((c) => Number(c.value));

        priceOut.textContent = formatIDR(maxPrice);

        const list = RENAS_TOURS.filter((t) => {
          if (activeCat !== 'All' && t.category !== activeCat) return false;
          if (t.price > maxPrice) return false;
          if (month !== 'All' && !t.months.includes(month)) return false;
          if (durs.length && !durs.includes(t.durationDays)) return false;
          if (q && !`${t.title} ${t.category} ${t.shortDesc} ${t.airline}`.toLowerCase().includes(q)) return false;
          return true;
        });

        countEl.textContent = `Menampilkan ${list.length} paket tour`;

        if (!list.length) {
          grid.innerHTML = `
            <div class="pay-card" style="grid-column: 1 / -1; text-align: center; padding: 52px 24px;">
              <h3 style="color: var(--twilight); margin-bottom: 8px;">Paket tidak ditemukan</h3>
              <p style="color: var(--ink-muted);">Coba ubah rentang harga, bulan keberangkatan, atau kata kunci pencarian Anda.</p>
            </div>
          `;
          return;
        }

        grid.innerHTML = list.map((t) => {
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

        grid.querySelectorAll('[data-static]').forEach((el) => {
          el.addEventListener('click', () => {
            showToast('Paket ini tampilan statis. Klik "Singapore Iconic Discovery 4H3M" untuk melihat detail.');
          });
        });
      }

      catBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
          activeCat = btn.dataset.cat;
          catBtns.forEach((b) => b.classList.remove('active'));
          btn.classList.add('active');
          render();
        });
      });

      searchEl.addEventListener('input', render);
      monthEl.addEventListener('change', render);
      priceEl.addEventListener('input', render);
      durChecks.forEach((c) => c.addEventListener('change', render));

      document.getElementById('v5-reset').addEventListener('click', () => {
        activeCat = 'All';
        catBtns.forEach((b) => b.classList.toggle('active', b.dataset.cat === 'All'));
        searchEl.value = '';
        monthEl.value = 'All';
        priceEl.value = 12000000;
        durChecks.forEach((c) => (c.checked = false));
        render();
      });

      render();
    })();
  </script>
@endpush
