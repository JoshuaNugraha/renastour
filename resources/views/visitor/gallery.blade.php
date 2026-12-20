@extends('layouts.visitor')

@section('title', 'Gallery Perjalanan — Renas Tour')
@section('page', 'gallery')

@section('content')
  @php
    $categories = $gallery['categories'];
    $items = $gallery['items'];
    $activeCategory = $gallery['active_category'];
    $visibleCount = count(array_filter(
        $items,
        static fn (array $item): bool => $activeCategory === 'All' || $item['category_slug'] === $activeCategory,
    ));
  @endphp

  <main>
    <section class="daylight-banner">
      <div class="container">
        <h1>Gallery Perjalanan</h1>
        <p>{{ $gallery['banner_subtitle'] }}</p>
      </div>
    </section>

    <section class="section" style="padding-top: 40px;">
      <div class="container">
        @if ($categories !== [])
          <div style="display: flex; justify-content: center; margin-bottom: 32px;">
            <div class="tab-pills" id="v5-gal-tabs" role="tablist" aria-label="Filter Kategori Gallery">
              <button
                type="button"
                class="tab-pill{{ $activeCategory === 'All' ? ' active' : '' }}"
                data-f="All"
              >Semua</button>
              @foreach ($categories as $category)
                <button
                  type="button"
                  class="tab-pill{{ $activeCategory === $category['slug'] ? ' active' : '' }}"
                  data-f="{{ $category['slug'] }}"
                >{{ $category['name'] }}</button>
              @endforeach
            </div>
          </div>
        @endif

        <div class="gal-grid" id="v5-gal-grid"@if ($visibleCount === 0) hidden @endif>
          @foreach ($items as $item)
            <figure
              class="gal-item{{ $item['is_wide'] ? ' wide' : '' }}{{ $item['is_video'] ? ' gal-item--video' : '' }}"
              data-cat="{{ $item['category_slug'] }}"
              data-type="{{ $item['media_type'] }}"
              data-alt="{{ $item['alt'] }}"
              @if ($item['is_video'])
                data-video-src="{{ $item['video_url'] }}"
                data-video-mime="{{ $item['video_mime_type'] ?? '' }}"
                data-poster="{{ $item['image_url'] ?? '' }}"
              @endif
              @if ($activeCategory !== 'All' && $item['category_slug'] !== $activeCategory) style="display: none;" @endif
            >
              @if ($item['is_video'])
                @if ($item['image_url'] !== null)
                  <img
                    src="{{ $item['image_url'] }}"
                    alt="{{ $item['alt'] }}"
                    loading="lazy"
                  />
                @else
                  <video
                    src="{{ $item['video_url'] }}#t=0.1"
                    muted
                    playsinline
                    preload="metadata"
                    aria-label="{{ $item['alt'] }}"
                  ></video>
                @endif
                <span class="gal-type-pill">Video</span>
                <span class="gal-play-badge" aria-hidden="true">
                  <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M8 5.14v14l11-7-11-7z" />
                  </svg>
                </span>
              @else
                <img
                  src="{{ $item['image_url'] }}"
                  alt="{{ $item['alt'] }}"
                  loading="lazy"
                />
              @endif
              <figcaption class="gal-cap">
                <h4>{{ $item['title'] }}</h4>
                <span style="font-size: 0.8rem; opacity: 0.85;">{{ $item['category_name'] }}</span>
              </figcaption>
            </figure>
          @endforeach
        </div>

        <div
          id="v5-gal-empty"
          style="text-align: center; padding: 48px 20px; border-radius: 20px; background: var(--surface, #f8fafc); color: var(--muted, #475569);"
          @if ($visibleCount > 0) hidden @endif
        >
          <p style="font-weight: 600; margin: 0 0 6px;">Belum ada foto gallery tersedia</p>
          <p style="font-size: 0.92rem; margin: 0;">Silakan pilih kategori lain atau kembali lagi nanti untuk melihat dokumentasi terbaru Renas Tour.</p>
        </div>
      </div>
    </section>
  </main>

  <!-- Lightbox Modal -->
  <div class="modal-bg" id="v5-lb" role="dialog" aria-modal="true" aria-label="Pratinjau Media Gallery">
    <div style="position: relative; text-align: center; max-width: 90vw;">
      <img src="" alt="" id="v5-lb-img" class="gal-lb-media" />
      <video id="v5-lb-video" class="gal-lb-media gal-lb-video" controls playsinline preload="metadata" hidden></video>
      <p id="v5-lb-cap" style="color: #fff; margin-top: 12px; font-weight: 600;"></p>
      <button type="button" class="v5-arrow light" id="v5-lb-close" aria-label="Tutup" style="position: absolute; top: -14px; right: -14px; width: 38px; height: 38px;">&times;</button>
      <div style="display: flex; justify-content: center; gap: 12px; margin-top: 14px;">
        <button type="button" class="v5-arrow light" id="v5-lb-prev" aria-label="Sebelumnya">&larr;</button>
        <button type="button" class="v5-arrow light" id="v5-lb-next" aria-label="Berikutnya">&rarr;</button>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
  <script>
    (function initV5Gallery() {
      const tabs = document.querySelectorAll('#v5-gal-tabs .tab-pill');
      const grid = document.getElementById('v5-gal-grid');
      const emptyState = document.getElementById('v5-gal-empty');
      const items = Array.from(document.querySelectorAll('#v5-gal-grid .gal-item'));
      const lb = document.getElementById('v5-lb');
      const lbImg = document.getElementById('v5-lb-img');
      const lbVideo = document.getElementById('v5-lb-video');
      const lbCap = document.getElementById('v5-lb-cap');
      let visible = items.filter((item) => item.style.display !== 'none');
      let cur = 0;

      function stopVideo() {
        if (!lbVideo) {
          return;
        }

        lbVideo.pause();
        lbVideo.removeAttribute('src');
        lbVideo.removeAttribute('poster');
        lbVideo.load();
      }

      function applyFilter(categorySlug, syncUrl) {
        tabs.forEach((tab) => {
          tab.classList.toggle('active', tab.dataset.f === categorySlug);
        });

        items.forEach((item) => {
          const matches = categorySlug === 'All' || item.dataset.cat === categorySlug;
          item.style.display = matches ? '' : 'none';
        });

        visible = items.filter((item) => item.style.display !== 'none');

        if (grid) {
          grid.hidden = visible.length === 0;
        }

        if (emptyState) {
          emptyState.hidden = visible.length > 0;
        }

        if (syncUrl && window.history && typeof window.history.replaceState === 'function') {
          const url = new URL(window.location.href);
          if (categorySlug === 'All') {
            url.searchParams.delete('cat');
          } else {
            url.searchParams.set('cat', categorySlug);
          }
          window.history.replaceState({}, '', url.toString());
        }
      }

      tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
          applyFilter(tab.dataset.f || 'All', true);
        });
      });

      function openAt(idx) {
        if (visible.length === 0) {
          return;
        }

        stopVideo();
        cur = (idx + visible.length) % visible.length;
        const fig = visible[cur];
        const isVideo = fig.dataset.type === 'video' && Boolean(fig.dataset.videoSrc);

        if (isVideo && lbVideo) {
          if (lbImg) {
            lbImg.hidden = true;
            lbImg.removeAttribute('src');
          }

          lbVideo.hidden = false;
          if (fig.dataset.poster) {
            lbVideo.poster = fig.dataset.poster;
          }
          lbVideo.setAttribute('aria-label', fig.dataset.alt || '');
          lbVideo.src = fig.dataset.videoSrc;
          lbVideo.load();
          lbVideo.play().catch(() => {});
        } else if (lbImg) {
          if (lbVideo) {
            lbVideo.hidden = true;
          }

          const img = fig.querySelector('img');
          if (!img) {
            return;
          }

          lbImg.hidden = false;
          lbImg.src = img.src;
          lbImg.alt = img.alt;
        }

        if (lbCap) {
          lbCap.textContent = fig.querySelector('h4')?.textContent || '';
        }

        lb?.classList.add('open');
      }

      items.forEach((item) => {
        item.addEventListener('click', () => {
          const idx = visible.indexOf(item);
          if (idx >= 0) openAt(idx);
        });
      });

      const close = () => {
        stopVideo();
        lb?.classList.remove('open');
      };

      document.getElementById('v5-lb-close')?.addEventListener('click', close);
      document.getElementById('v5-lb-prev')?.addEventListener('click', () => openAt(cur - 1));
      document.getElementById('v5-lb-next')?.addEventListener('click', () => openAt(cur + 1));
      lb?.addEventListener('click', (e) => { if (e.target === lb) close(); });
      document.addEventListener('keydown', (e) => {
        if (!lb || !lb.classList.contains('open')) return;
        if (e.key === 'Escape') close();
        if (e.key === 'ArrowLeft') openAt(cur - 1);
        if (e.key === 'ArrowRight') openAt(cur + 1);
      });
    })();
  </script>
@endpush
