@extends('layouts.visitor')

@section('title', 'Gallery Perjalanan — Renas Tour')
@section('page', 'gallery')

@section('content')
  <main>
    <section class="daylight-banner">
      <div class="container">
        <h1>Gallery Perjalanan</h1>
        <p>Dokumentasi destinasi pilihan dan keceriaan peserta Renas Tour di Singapura, Thailand, dan Vietnam.</p>
      </div>
    </section>

    <section class="section" style="padding-top: 40px;">
      <div class="container">
        <div style="display: flex; justify-content: center; margin-bottom: 32px;">
          <div class="tab-pills" id="v5-gal-tabs">
            <button type="button" class="tab-pill active" data-f="All">Semua</button>
            <button type="button" class="tab-pill" data-f="Singapore">Singapore</button>
            <button type="button" class="tab-pill" data-f="Thailand">Thailand</button>
            <button type="button" class="tab-pill" data-f="Vietnam">Vietnam</button>
            <button type="button" class="tab-pill" data-f="Peserta">Momen Peserta</button>
          </div>
        </div>

        <div class="gal-grid" id="v5-gal-grid">
          <figure class="gal-item wide" data-cat="Singapore">
            <img src="{{ asset('assets/images/singapore-hero.jpg') }}" alt="Senja Marina Bay Sands" />
            <figcaption class="gal-cap">
              <h4>Senja di Marina Bay Sands</h4>
              <span style="font-size: 0.8rem; opacity: 0.85;">Singapura</span>
            </figcaption>
          </figure>

          <figure class="gal-item" data-cat="Singapore">
            <img src="{{ asset('assets/images/singapore-jewel.jpg') }}" alt="Jewel Changi Rain Vortex" />
            <figcaption class="gal-cap">
              <h4>Jewel Changi Rain Vortex</h4>
              <span style="font-size: 0.8rem; opacity: 0.85;">Singapura</span>
            </figcaption>
          </figure>

          <figure class="gal-item" data-cat="Thailand">
            <img src="{{ asset('assets/images/thailand-hero.jpg') }}" alt="Wat Arun Bangkok" />
            <figcaption class="gal-cap">
              <h4>Matahari Terbenam Wat Arun</h4>
              <span style="font-size: 0.8rem; opacity: 0.85;">Bangkok, Thailand</span>
            </figcaption>
          </figure>

          <figure class="gal-item" data-cat="Peserta">
            <img src="{{ asset('assets/images/travelers-group.jpg') }}" alt="Rombongan Renas Tour" />
            <figcaption class="gal-cap">
              <h4>Kebersamaan Peserta Tour</h4>
              <span style="font-size: 0.8rem; opacity: 0.85;">Momen Peserta</span>
            </figcaption>
          </figure>

          <figure class="gal-item" data-cat="Thailand">
            <img src="{{ asset('assets/images/thailand-island.jpg') }}" alt="Phi Phi Island" />
            <figcaption class="gal-cap">
              <h4>Laguna Toska Phi Phi</h4>
              <span style="font-size: 0.8rem; opacity: 0.85;">Phuket, Thailand</span>
            </figcaption>
          </figure>

          <figure class="gal-item wide" data-cat="Vietnam">
            <img src="{{ asset('assets/images/vietnam-hero.jpg') }}" alt="Ha Long Bay" />
            <figcaption class="gal-cap">
              <h4>Pagi Berkabut Ha Long Bay</h4>
              <span style="font-size: 0.8rem; opacity: 0.85;">Ha Long, Vietnam</span>
            </figcaption>
          </figure>

          <figure class="gal-item" data-cat="Vietnam">
            <img src="{{ asset('assets/images/vietnam-hoian.jpg') }}" alt="Lampion Hoi An" />
            <figcaption class="gal-cap">
              <h4>Malam Lampion Hoi An</h4>
              <span style="font-size: 0.8rem; opacity: 0.85;">Hoi An, Vietnam</span>
            </figcaption>
          </figure>

          <figure class="gal-item" data-cat="Vietnam">
            <img src="{{ asset('assets/images/vietnam-danang.jpg') }}" alt="Golden Bridge Da Nang" />
            <figcaption class="gal-cap">
              <h4>Golden Bridge Ba Na Hills</h4>
              <span style="font-size: 0.8rem; opacity: 0.85;">Da Nang, Vietnam</span>
            </figcaption>
          </figure>
        </div>
      </div>
    </section>
  </main>

  <!-- Lightbox Modal -->
  <div class="modal-bg" id="v5-lb" role="dialog" aria-modal="true" aria-label="Pratinjau Foto">
    <div style="position: relative; text-align: center; max-width: 90vw;">
      <img src="" alt="" id="v5-lb-img" style="max-width: 88vw; max-height: 76vh; border-radius: 18px; box-shadow: var(--shadow-lg);" />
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
      const items = Array.from(document.querySelectorAll('#v5-gal-grid .gal-item'));
      const lb = document.getElementById('v5-lb');
      const lbImg = document.getElementById('v5-lb-img');
      const lbCap = document.getElementById('v5-lb-cap');
      let visible = items;
      let cur = 0;

      tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
          const f = tab.dataset.f;
          tabs.forEach((t) => t.classList.remove('active'));
          tab.classList.add('active');
          items.forEach((item) => {
            item.style.display = f === 'All' || item.dataset.cat === f ? '' : 'none';
          });
          visible = items.filter((item) => item.style.display !== 'none');
        });
      });

      function openAt(idx) {
        cur = (idx + visible.length) % visible.length;
        const fig = visible[cur];
        const img = fig.querySelector('img');
        lbImg.src = img.src;
        lbImg.alt = img.alt;
        lbCap.textContent = fig.querySelector('h4')?.textContent || '';
        lb.classList.add('open');
      }

      items.forEach((item) => {
        item.addEventListener('click', () => {
          const idx = visible.indexOf(item);
          if (idx >= 0) openAt(idx);
        });
      });

      const close = () => lb.classList.remove('open');
      document.getElementById('v5-lb-close').addEventListener('click', close);
      document.getElementById('v5-lb-prev').addEventListener('click', () => openAt(cur - 1));
      document.getElementById('v5-lb-next').addEventListener('click', () => openAt(cur + 1));
      lb.addEventListener('click', (e) => { if (e.target === lb) close(); });
      document.addEventListener('keydown', (e) => {
        if (!lb.classList.contains('open')) return;
        if (e.key === 'Escape') close();
        if (e.key === 'ArrowLeft') openAt(cur - 1);
        if (e.key === 'ArrowRight') openAt(cur + 1);
      });
    })();
  </script>
@endpush
