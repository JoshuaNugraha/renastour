@extends('layouts.visitor')

@section('title', 'Daftar Paket Tour — Renas Tour')
@section('page', 'tours')

@section('content')
  @php
    $categories = $catalog['categories'];
    $months = $catalog['months'];
    $durations = $catalog['durations'];
    $priceRange = $catalog['price_range'];
    $initialFilters = $catalog['initial_filters'];
    $initialTours = $catalog['initial_tours'];
    $pagination = $catalog['pagination'];
    $buildPageUrl = static function (int $targetPage) use ($initialFilters): string {
        $queryParams = [];

        if ($initialFilters['q'] !== '') {
            $queryParams['q'] = $initialFilters['q'];
        }

        if ($initialFilters['cat'] !== 'All') {
            $queryParams['cat'] = $initialFilters['cat'];
        }

        if ($initialFilters['month'] !== 'All') {
            $queryParams['month'] = $initialFilters['month'];
        }

        if ($targetPage > 1) {
            $queryParams['page'] = $targetPage;
        }

        return route('visitor.tours', $queryParams);
    };
    $countSummary = $pagination['last_page'] > 1
        ? 'Menampilkan '.($pagination['from'] === $pagination['to'] ? $pagination['from'] : $pagination['from'].'-'.$pagination['to'])." dari {$pagination['total']} paket tour (Halaman {$pagination['current_page']} dari {$pagination['last_page']})"
        : "Menampilkan {$pagination['total']} paket tour";
  @endphp

  <main>
    <section class="daylight-banner">
      <div class="container">
        <h1>Daftar Paket Tour</h1>
        <p>{{ $catalog['banner_subtitle'] }}</p>
      </div>
    </section>

    <section class="section" style="padding-top: 38px;">
      <div class="container">
        <!-- Toolbar: Search, Dynamic Categories, Dynamic Months -->
        <div class="tours-toolbar">
          <input
            type="search"
            id="v5-search"
            class="v5-input"
            value="{{ $initialFilters['q'] }}"
            placeholder="Cari tujuan, kota, kode, atau nama paket..."
          />

          <div class="tab-pills" id="v5-cats" role="tablist" aria-label="Filter Kategori">
            <button
              type="button"
              class="tab-pill{{ $initialFilters['cat'] === 'All' ? ' active' : '' }}"
              data-cat="All"
            >Semua</button>
            @foreach ($categories as $category)
              <button
                type="button"
                class="tab-pill{{ $initialFilters['cat'] === $category['slug'] ? ' active' : '' }}"
                data-cat="{{ $category['slug'] }}"
                data-cat-name="{{ $category['name'] }}"
              >{{ $category['name'] }}</button>
            @endforeach
          </div>

          <select id="v5-month" class="v5-select" aria-label="Filter Bulan">
            <option value="All">Semua Bulan</option>
            @foreach ($months as $monthOption)
              <option
                value="{{ $monthOption['value'] }}"
                @selected($initialFilters['month'] === $monthOption['value'])
              >{{ $monthOption['label'] }}</option>
            @endforeach
          </select>
        </div>

        <div class="tours-shell">
          <!-- Sidebar: Range Harga & Berapa Lama -->
          <aside class="sidebar-card" aria-label="Filter Sidebar">
            <div class="side-group">
              <h4>Range Harga Maksimal</h4>
              <div style="display: flex; justify-content: space-between; font-size: 0.85rem; font-weight: 700; color: var(--azure); margin-bottom: 10px;">
                <span>Rp {{ number_format($priceRange['min'], 0, ',', '.') }}</span>
                <span id="v5-price-out">Rp {{ number_format($priceRange['max'], 0, ',', '.') }}</span>
              </div>
              <input
                type="range"
                id="v5-price"
                min="{{ $priceRange['min'] }}"
                max="{{ $priceRange['max'] }}"
                step="{{ $priceRange['step'] }}"
                value="{{ $priceRange['max'] }}"
                style="width: 100%; accent-color: var(--azure); cursor: pointer;"
              />
            </div>

            @if ($durations !== [])
              <div class="side-group">
                <h4>Berapa Lama</h4>
                @foreach ($durations as $durationOption)
                  <label class="chk-opt">
                    <input type="checkbox" class="v5-dur" value="{{ $durationOption['days'] }}" />
                    <span>{{ $durationOption['label'] }}</span>
                  </label>
                @endforeach
              </div>
            @endif

            <button type="button" id="v5-reset" class="btn btn-outline" style="width: 100%;">Reset Filter</button>
          </aside>

          <!-- Tour List -->
          <div id="v5-tour-results">
            <div style="margin-bottom: 16px; font-size: 0.9rem; color: var(--ink-muted);" id="v5-count">
              {{ $countSummary }}
            </div>
            <div class="tours-grid" id="v5-grid">
              @forelse ($initialTours as $tourItem)
                <a href="{{ $tourItem['detail_url'] }}" class="tour-card">
                  <div class="tour-thumb">
                    <img src="{{ $tourItem['image'] }}" alt="{{ $tourItem['image_alt'] }}" />
                  </div>
                  <div class="tour-body">
                    <div class="tour-meta">
                      <span>{{ $tourItem['category'] }}</span>
                      <span>{{ $tourItem['duration_label'] }}</span>
                    </div>
                    <h3 class="tour-title">{{ $tourItem['title'] }}</h3>
                    <p class="tour-desc">{{ $tourItem['short_desc'] }}</p>
                    <div class="tour-submeta">
                      <span>{{ $tourItem['route'] }}</span>
                      <span>Mulai: {{ $tourItem['next_date'] }}</span>
                    </div>
                    <div class="tour-foot">
                      <div>
                        <span class="tour-price-sub">Mulai dari /pax</span>
                        <span class="tour-price">{{ $tourItem['price_formatted'] }}</span>
                      </div>
                      <span class="tour-go" aria-hidden="true">&rarr;</span>
                    </div>
                  </div>
                </a>
              @empty
                <div class="pay-card" style="grid-column: 1 / -1; text-align: center; padding: 52px 24px;">
                  <h3 style="color: var(--twilight); margin-bottom: 8px;">
                    {{ $catalog['tours'] === [] ? 'Belum ada paket tour tersedia' : 'Paket tidak ditemukan' }}
                  </h3>
                  <p style="color: var(--ink-muted);">
                    {{ $catalog['tours'] === [] ? 'Paket tour terbaru akan segera ditampilkan. Hubungi tim kami melalui WhatsApp untuk konsultasi perjalanan.' : 'Coba ubah rentang harga, bulan keberangkatan, atau kata kunci pencarian Anda.' }}
                  </p>
                </div>
              @endforelse
            </div>

            <nav
              class="tours-pagination"
              id="v5-pagination"
              aria-label="Navigasi halaman paket tour"
              @if ($pagination['last_page'] <= 1) hidden @endif
            >
              @if ($pagination['last_page'] > 1)
                @if ($pagination['current_page'] > 1)
                  <a
                    href="{{ $buildPageUrl($pagination['current_page'] - 1) }}"
                    class="tours-page-btn tours-page-nav"
                    data-page="{{ $pagination['current_page'] - 1 }}"
                    rel="prev"
                  >Sebelumnya</a>
                @else
                  <span class="tours-page-btn tours-page-nav is-disabled" aria-disabled="true">Sebelumnya</span>
                @endif

                @foreach ($pagination['pages'] as $pageItem)
                  @if ($pageItem === 'ellipsis')
                    <span class="tours-page-ellipsis" aria-hidden="true">&hellip;</span>
                  @elseif ((int) $pageItem === $pagination['current_page'])
                    <span class="tours-page-btn is-active" aria-current="page">{{ $pageItem }}</span>
                  @else
                    <a
                      href="{{ $buildPageUrl((int) $pageItem) }}"
                      class="tours-page-btn"
                      data-page="{{ $pageItem }}"
                    >{{ $pageItem }}</a>
                  @endif
                @endforeach

                @if ($pagination['current_page'] < $pagination['last_page'])
                  <a
                    href="{{ $buildPageUrl($pagination['current_page'] + 1) }}"
                    class="tours-page-btn tours-page-nav"
                    data-page="{{ $pagination['current_page'] + 1 }}"
                    rel="next"
                  >Berikutnya</a>
                @else
                  <span class="tours-page-btn tours-page-nav is-disabled" aria-disabled="true">Berikutnya</span>
                @endif
              @endif
            </nav>
          </div>
        </div>
      </div>
    </section>
  </main>
@endsection

@push('scripts')
  <script>
    (function initV5Tours() {
      const catalogTours = {{ Js::from($catalog['tours']) }};
      const priceRange = {{ Js::from($catalog['price_range']) }};
      const initialFilters = {{ Js::from($catalog['initial_filters']) }};
      const initialPagination = {{ Js::from($catalog['pagination']) }};
      const toursBaseUrl = {{ Js::from(route('visitor.tours')) }};
      const perPage = Math.max(1, Number(initialPagination.per_page) || 6);

      const resultsEl = document.getElementById('v5-tour-results');
      const grid = document.getElementById('v5-grid');
      const countEl = document.getElementById('v5-count');
      const paginationEl = document.getElementById('v5-pagination');
      const searchEl = document.getElementById('v5-search');
      const monthEl = document.getElementById('v5-month');
      const priceEl = document.getElementById('v5-price');
      const priceOut = document.getElementById('v5-price-out');
      const catBtns = document.querySelectorAll('#v5-cats .tab-pill');
      const durChecks = document.querySelectorAll('.v5-dur');

      let activeCat = initialFilters.cat || 'All';
      let currentPage = Math.max(1, Number(initialPagination.current_page) || 1);

      function escapeHtml(value) {
        return String(value ?? '')
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;')
          .replace(/'/g, '&#39;');
      }

      function buildPageUrl(targetPage) {
        const params = new URLSearchParams();
        const q = searchEl.value.trim();
        const month = monthEl.value;

        if (q) params.set('q', q);
        if (activeCat && activeCat !== 'All') params.set('cat', activeCat);
        if (month && month !== 'All') params.set('month', month);
        if (targetPage > 1) params.set('page', String(targetPage));

        const queryString = params.toString();
        return queryString ? `${toursBaseUrl}?${queryString}` : toursBaseUrl;
      }

      function buildPageSequence(page, totalPages) {
        if (totalPages <= 7) {
          return Array.from({ length: totalPages }, (_, index) => index + 1);
        }

        const items = [1];
        const start = Math.max(2, page - 1);
        const end = Math.min(totalPages - 1, page + 1);

        if (start > 2) items.push('ellipsis');
        for (let p = start; p <= end; p++) items.push(p);
        if (end < totalPages - 1) items.push('ellipsis');
        items.push(totalPages);

        return items;
      }

      function renderPagination(totalPages) {
        if (!paginationEl) return;

        if (totalPages <= 1) {
          paginationEl.innerHTML = '';
          paginationEl.hidden = true;
          return;
        }

        const items = buildPageSequence(currentPage, totalPages);
        const parts = [];

        if (currentPage > 1) {
          parts.push(`<a href="${escapeHtml(buildPageUrl(currentPage - 1))}" class="tours-page-btn tours-page-nav" data-page="${currentPage - 1}" rel="prev">Sebelumnya</a>`);
        } else {
          parts.push('<span class="tours-page-btn tours-page-nav is-disabled" aria-disabled="true">Sebelumnya</span>');
        }

        items.forEach((item) => {
          if (item === 'ellipsis') {
            parts.push('<span class="tours-page-ellipsis" aria-hidden="true">&hellip;</span>');
          } else if (item === currentPage) {
            parts.push(`<span class="tours-page-btn is-active" aria-current="page">${item}</span>`);
          } else {
            parts.push(`<a href="${escapeHtml(buildPageUrl(item))}" class="tours-page-btn" data-page="${item}">${item}</a>`);
          }
        });

        if (currentPage < totalPages) {
          parts.push(`<a href="${escapeHtml(buildPageUrl(currentPage + 1))}" class="tours-page-btn tours-page-nav" data-page="${currentPage + 1}" rel="next">Berikutnya</a>`);
        } else {
          parts.push('<span class="tours-page-btn tours-page-nav is-disabled" aria-disabled="true">Berikutnya</span>');
        }

        paginationEl.innerHTML = parts.join('');
        paginationEl.hidden = false;
      }

      function syncUrl() {
        if (!window.history || typeof window.history.replaceState !== 'function') return;
        try {
          window.history.replaceState(null, '', buildPageUrl(currentPage));
        } catch (e) {}
      }

      function render(options = {}) {
        const resetPage = Boolean(options.resetPage);
        const scrollToTop = Boolean(options.scrollToTop);

        if (resetPage) {
          currentPage = 1;
        }

        const q = searchEl.value.trim().toLowerCase();
        const maxPrice = Number(priceEl.value);
        const isMaxPriceDefault = maxPrice >= Number(priceRange.max);
        const month = monthEl.value;
        const durs = Array.from(durChecks).filter((c) => c.checked).map((c) => Number(c.value));

        priceOut.textContent = formatIDR(maxPrice);

        const list = catalogTours.filter((t) => {
          if (activeCat !== 'All' && t.category_slug !== activeCat) return false;
          if (!isMaxPriceDefault && (t.price === null || Number(t.price) > maxPrice)) return false;
          if (month !== 'All' && !(Array.isArray(t.months) && t.months.includes(month))) return false;
          if (durs.length && !(Array.isArray(t.duration_days) && t.duration_days.some((d) => durs.includes(Number(d))))) return false;
          if (q) {
            const haystack = `${t.title} ${t.code} ${t.category} ${t.place_from} ${t.place_to} ${t.short_desc}`.toLowerCase();
            if (!haystack.includes(q)) return false;
          }
          return true;
        });

        const totalPages = Math.max(1, Math.ceil(list.length / perPage));
        if (currentPage > totalPages) currentPage = totalPages;
        if (currentPage < 1) currentPage = 1;

        const startIndex = (currentPage - 1) * perPage;
        const pageItems = list.slice(startIndex, startIndex + perPage);

        if (totalPages > 1) {
          const from = startIndex + 1;
          const to = Math.min(startIndex + perPage, list.length);
          const rangeLabel = from === to ? String(from) : `${from}-${to}`;
          countEl.textContent = `Menampilkan ${rangeLabel} dari ${list.length} paket tour (Halaman ${currentPage} dari ${totalPages})`;
        } else {
          countEl.textContent = `Menampilkan ${list.length} paket tour`;
        }

        if (!pageItems.length) {
          const emptyTitle = catalogTours.length === 0 ? 'Belum ada paket tour tersedia' : 'Paket tidak ditemukan';
          const emptyDesc = catalogTours.length === 0
            ? 'Paket tour terbaru akan segera ditampilkan. Hubungi tim kami melalui WhatsApp untuk konsultasi perjalanan.'
            : 'Coba ubah rentang harga, bulan keberangkatan, atau kata kunci pencarian Anda.';
          grid.innerHTML = `
            <div class="pay-card" style="grid-column: 1 / -1; text-align: center; padding: 52px 24px;">
              <h3 style="color: var(--twilight); margin-bottom: 8px;">${escapeHtml(emptyTitle)}</h3>
              <p style="color: var(--ink-muted);">${escapeHtml(emptyDesc)}</p>
            </div>
          `;
          renderPagination(1);
          syncUrl();
          return;
        }

        grid.innerHTML = pageItems.map((t) => `
          <a href="${escapeHtml(t.detail_url)}" class="tour-card">
            <div class="tour-thumb">
              <img src="${escapeHtml(t.image)}" alt="${escapeHtml(t.image_alt || t.title)}" />
            </div>
            <div class="tour-body">
              <div class="tour-meta">
                <span>${escapeHtml(t.category)}</span>
                <span>${escapeHtml(t.duration_label)}</span>
              </div>
              <h3 class="tour-title">${escapeHtml(t.title)}</h3>
              <p class="tour-desc">${escapeHtml(t.short_desc)}</p>
              <div class="tour-submeta">
                <span>${escapeHtml(t.route)}</span>
                <span>Mulai: ${escapeHtml(t.next_date)}</span>
              </div>
              <div class="tour-foot">
                <div>
                  <span class="tour-price-sub">Mulai dari /pax</span>
                  <span class="tour-price">${escapeHtml(t.price_formatted)}</span>
                </div>
                <span class="tour-go" aria-hidden="true">&rarr;</span>
              </div>
            </div>
          </a>
        `).join('');

        renderPagination(totalPages);
        syncUrl();

        if (scrollToTop && resultsEl) {
          const headerOffset = 96;
          const targetTop = Math.max(0, resultsEl.getBoundingClientRect().top + window.scrollY - headerOffset);
          window.scrollTo({ top: targetTop, behavior: 'smooth' });
        }
      }

      catBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
          activeCat = btn.dataset.cat;
          catBtns.forEach((b) => b.classList.remove('active'));
          btn.classList.add('active');
          render({ resetPage: true });
        });
      });

      searchEl.addEventListener('input', () => render({ resetPage: true }));
      monthEl.addEventListener('change', () => render({ resetPage: true }));
      priceEl.addEventListener('input', () => render({ resetPage: true }));
      durChecks.forEach((c) => c.addEventListener('change', () => render({ resetPage: true })));

      if (paginationEl) {
        paginationEl.addEventListener('click', (event) => {
          const link = event.target.closest('a[data-page]');
          if (!link) return;
          event.preventDefault();
          const nextPage = Number(link.dataset.page);
          if (!Number.isFinite(nextPage) || nextPage === currentPage) return;
          currentPage = nextPage;
          render({ scrollToTop: true });
        });
      }

      document.getElementById('v5-reset').addEventListener('click', () => {
        activeCat = 'All';
        catBtns.forEach((b) => b.classList.toggle('active', b.dataset.cat === 'All'));
        searchEl.value = '';
        monthEl.value = 'All';
        priceEl.value = priceRange.max;
        durChecks.forEach((c) => (c.checked = false));
        render({ resetPage: true });
      });
    })();
  </script>
@endpush
