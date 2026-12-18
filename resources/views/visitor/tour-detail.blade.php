@extends('layouts.visitor')

@section('title', 'Singapore Iconic Discovery 4H3M — Renas Tour')
@section('page', 'tours')

@section('content')
  <main class="section" style="padding-top: 34px;">
    <div class="container">
      <div style="margin-bottom: 18px;">
        <a href="{{ route('visitor.tours') }}" style="font-weight: 600; font-size: 0.92rem; color: var(--azure);">&larr; Kembali ke Daftar Paket Tour</a>
      </div>

      <div class="detail-layout">
        <!-- Left: Photo Slider, Details, Specs, Itinerary -->
        <div>
          <div class="detail-slider" id="v5-d-slider">
            <img src="{{ asset('assets/images/singapore-hero.jpg') }}" alt="Marina Bay Sands Singapura" class="active" />
            <img src="{{ asset('assets/images/singapore-jewel.jpg') }}" alt="Jewel Changi Rain Vortex" />
            <img src="{{ asset('assets/images/travelers-group.jpg') }}" alt="Peserta Renas Tour" />
            <img src="{{ asset('assets/images/thailand-island.jpg') }}" alt="Wisata Asia Tenggara" />

            <div class="v5-arrows" style="position: absolute; right: 16px; bottom: 16px;">
              <button type="button" class="v5-arrow" id="d-prev" aria-label="Foto sebelumnya">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>
              </button>
              <button type="button" class="v5-arrow" id="d-next" aria-label="Foto berikutnya">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>
              </button>
            </div>
          </div>

          <div class="detail-thumbs" id="v5-d-thumbs">
            <button type="button" class="thumb-btn active" data-i="0"><img src="{{ asset('assets/images/singapore-hero.jpg') }}" alt="Slide 1" /></button>
            <button type="button" class="thumb-btn" data-i="1"><img src="{{ asset('assets/images/singapore-jewel.jpg') }}" alt="Slide 2" /></button>
            <button type="button" class="thumb-btn" data-i="2"><img src="{{ asset('assets/images/travelers-group.jpg') }}" alt="Slide 3" /></button>
            <button type="button" class="thumb-btn" data-i="3"><img src="{{ asset('assets/images/thailand-island.jpg') }}" alt="Slide 4" /></button>
          </div>

          <h1 class="sec-title" style="margin-bottom: 12px;">Singapore Iconic Discovery 4H3M</h1>
          <p style="color: var(--ink-muted); font-size: 0.98rem;">
            Perjalanan 4 hari 3 malam bersama Singapore Airlines menjelajahi ikon modern Singapura, taman tropis kelas dunia, serta hiburan keluarga di Sentosa Island. Termasuk tiket pesawat PP, hotel bintang 4 strategis, transportasi wisata AC, dan pendampingan penuh tour leader dari Jakarta.
          </p>

          <!-- Specs: Airlines, Berapa Hari, Berapa Negara -->
          <div class="specs-grid">
            <div class="spec-box">
              <small>Airlines</small>
              <strong>Singapore Airlines</strong>
            </div>
            <div class="spec-box">
              <small>Durasi Perjalanan</small>
              <strong>4 Hari 3 Malam</strong>
            </div>
            <div class="spec-box">
              <small>Jumlah Negara</small>
              <strong>1 Negara (Singapura)</strong>
            </div>
          </div>

          <!-- Itinerary Perjalanan -->
          <h2 style="font-size: 1.45rem; color: var(--twilight);">Itinerary Perjalanan</h2>
          <p style="font-size: 0.92rem; color: var(--ink-muted); margin-top: 4px;">Jadwal kegiatan harian yang terstruktur rapi untuk kenyamanan rombongan.</p>

          <div class="itin-stack">
            <article class="itin-item">
              <div class="itin-day">Hari 1</div>
              <h4>Jakarta – Singapore Changi Airport – Jewel Changi – Check-in Hotel</h4>
              <p>
                Peserta berkumpul di Bandara Soekarno-Hatta untuk penerbangan menuju Singapura menggunakan Singapore Airlines. Setibanya di Changi Airport, Anda akan mengunjungi air terjun indoor Rain Vortex di Jewel Changi dan bersantap siang, lalu menuju hotel di pusat kota untuk check-in dan beristirahat.
              </p>
            </article>

            <article class="itin-item">
              <div class="itin-day">Hari 2</div>
              <h4>Merlion Park – Gardens by the Bay – Marina Bay Sands</h4>
              <p>
                Setelah sarapan, rombongan menuju Merlion Park untuk berfoto dengan latar Marina Bay. Dilanjutkan menjelajahi Flower Dome dan Cloud Forest di Gardens by the Bay, santap siang menu lokal pilihan, serta menikmati panorama malam dan pertunjukan cahaya Spectra di kawasan Marina Bay Sands.
              </p>
            </article>

            <article class="itin-item">
              <div class="itin-day">Hari 3</div>
              <h4>Sentosa Island – Universal Studios Singapore – Orchard Road</h4>
              <p>
                Hari penuh keseruan di Sentosa Island! Peserta menikmati beragam wahana di Universal Studios Singapore dan berjalan santai di pantai Siloso. Sore harinya kembali ke pusat kota untuk waktu bebas berbelanja di sepanjang Orchard Road.
              </p>
            </article>

            <article class="itin-item">
              <div class="itin-day">Hari 4</div>
              <h4>Haji Lane – Bugis Street – Changi Airport – Jakarta</h4>
              <p>
                Setelah sarapan dan check-out hotel, rombongan mengunjungi kawasan artistik Haji Lane serta berbelanja oleh-oleh khas Singapura di Bugis Street. Siang hari diantar menuju Changi Airport untuk penerbangan kembali ke Jakarta.
              </p>
            </article>
          </div>
        </div>

        <!-- Right: Booking Card -->
        <aside class="booking-card" aria-label="Pemesanan Paket">
          <div style="padding-bottom: 18px; margin-bottom: 18px; border-bottom: 1px dashed var(--border);">
            <span style="font-size: 0.82rem; color: var(--ink-muted);">Harga per peserta dewasa</span>
            <div style="font-family: var(--font-display); font-size: 1.9rem; font-weight: 800; color: var(--gold-hover); line-height: 1.15;">Rp 8.900.000</div>
            <span style="font-size: 0.82rem; color: var(--ink-muted);">Anak (2–11 tahun): Rp 7.200.000</span>
          </div>

          <h4 style="font-size: 0.92rem; color: var(--twilight); margin-bottom: 10px;">Pilih Tanggal Keberangkatan</h4>
          <label class="radio-opt">
            <span style="display: flex; align-items: center; gap: 9px; font-weight: 600; color: var(--twilight);">
              <input type="radio" name="v5-date" value="18 – 21 Desember 2026" checked />
              <span>18 – 21 Des 2026</span>
            </span>
            <span style="font-size: 0.78rem; color: var(--ink-muted);">Sisa 6 kursi</span>
          </label>
          <label class="radio-opt">
            <span style="display: flex; align-items: center; gap: 9px; font-weight: 600; color: var(--twilight);">
              <input type="radio" name="v5-date" value="15 – 18 Januari 2027" />
              <span>15 – 18 Jan 2027</span>
            </span>
            <span style="font-size: 0.78rem; color: var(--ink-muted);">Sisa 10 kursi</span>
          </label>
          <label class="radio-opt">
            <span style="display: flex; align-items: center; gap: 9px; font-weight: 600; color: var(--twilight);">
              <input type="radio" name="v5-date" value="12 – 15 Februari 2027" />
              <span>12 – 15 Feb 2027</span>
            </span>
            <span style="font-size: 0.78rem; color: var(--ink-muted);">Sisa 8 kursi</span>
          </label>
          <label class="radio-opt" style="margin-bottom: 20px;">
            <span style="display: flex; align-items: center; gap: 9px; font-weight: 600; color: var(--twilight);">
              <input type="radio" name="v5-date" value="19 – 22 Maret 2027" />
              <span>19 – 22 Mar 2027</span>
            </span>
            <span style="font-size: 0.78rem; color: var(--ink-muted);">Tersedia</span>
          </label>

          <h4 style="font-size: 0.92rem; color: var(--twilight); margin-bottom: 4px;">Jumlah Peserta</h4>
          <div class="pax-line">
            <div>
              <strong style="display: block; font-size: 0.92rem; color: var(--twilight);">Dewasa</strong>
              <small style="color: var(--ink-muted);">12 tahun ke atas</small>
            </div>
            <div style="display: flex; align-items: center; gap: 12px;">
              <button type="button" class="pax-btn" id="a-min">&minus;</button>
              <strong id="a-val" style="min-width: 20px; text-align: center;">2</strong>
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
            <strong id="v5-total" style="font-family: var(--font-display); font-size: 1.42rem; color: var(--twilight);">Rp 17.800.000</strong>
          </div>

          <button type="button" id="v5-go-pay" class="btn btn-gold" style="width: 100%; padding: 15px;">
            Lanjut ke Pembayaran
          </button>

          <div style="text-align: center; margin-top: 14px;">
            <button type="button" id="v5-open-sk" style="background: none; border: none; color: var(--azure); font-weight: 600; font-size: 0.88rem; cursor: pointer; text-decoration: underline; text-underline-offset: 4px;">
              Syarat &amp; Ketentuan
            </button>
          </div>
        </aside>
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
          <li><strong>Fasilitas Termasuk:</strong> Tiket pesawat PP Singapore Airlines, bagasi tercatat, hotel bintang 4, transportasi AC, tiket masuk objek utama, serta pendampingan tour leader.</li>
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
    // Photo Slider
    (function initSlider() {
      const imgs = document.querySelectorAll('#v5-d-slider img');
      const thumbs = document.querySelectorAll('#v5-d-thumbs .thumb-btn');
      let i = 0;
      function show(n) {
        imgs[i].classList.remove('active');
        thumbs[i].classList.remove('active');
        i = (n + imgs.length) % imgs.length;
        imgs[i].classList.add('active');
        thumbs[i].classList.add('active');
      }
      document.getElementById('d-prev').addEventListener('click', () => show(i - 1));
      document.getElementById('d-next').addEventListener('click', () => show(i + 1));
      thumbs.forEach((b) => b.addEventListener('click', () => show(Number(b.dataset.i))));
    })();

    // Calculator
    (function initCalc() {
      const ADULT = 8900000, CHILD = 7200000;
      let a = 2, c = 0;
      const aEl = document.getElementById('a-val');
      const cEl = document.getElementById('c-val');
      const tot = document.getElementById('v5-total');

      function update() {
        aEl.textContent = a;
        cEl.textContent = c;
        tot.textContent = formatIDR(a * ADULT + c * CHILD);
      }

      document.getElementById('a-min').addEventListener('click', () => { if (a > 1) { a--; update(); } });
      document.getElementById('a-add').addEventListener('click', () => { if (a < 15) { a++; update(); } });
      document.getElementById('c-min').addEventListener('click', () => { if (c > 0) { c--; update(); } });
      document.getElementById('c-add').addEventListener('click', () => { if (c < 10) { c++; update(); } });

      document.getElementById('v5-go-pay').addEventListener('click', () => {
        const date = document.querySelector('input[name="v5-date"]:checked')?.value || '18 – 21 Desember 2026';
        try {
          sessionStorage.setItem('renasV5Booking', JSON.stringify({
            title: 'Singapore Iconic Discovery 4H3M',
            airline: 'Singapore Airlines',
            duration: '4 Hari 3 Malam',
            date,
            adults: a,
            children: c,
            total: a * ADULT + c * CHILD
          }));
        } catch (e) {}
        window.location.href = window.RENAS_ROUTES.payment;
      });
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
