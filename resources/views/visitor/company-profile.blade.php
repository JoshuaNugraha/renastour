@extends('layouts.visitor')

@section('title', 'Company Profile — Renas Tour')
@section('page', 'company')

@section('content')
  <main>
    <section class="daylight-banner">
      <div class="container">
        <h1>Tentang Renas Tour</h1>
        <p>Mengenal perjalanan, visi, dan komitmen layanan PT Renas Tour &amp; Travel sebagai mitra wisata Asia Tenggara Anda sejak 2016.</p>
      </div>
    </section>

    <section class="section">
      <div class="container">
        <div class="company-story">
          <div>
            <h2 class="sec-title" style="margin-bottom: 16px;">Menghadirkan Liburan yang <span>Terencana &amp; Hangat</span></h2>
            <p style="color: var(--ink-muted); margin-bottom: 14px;">
              Berdiri di Jakarta sejak tahun 2016, PT Renas Tour &amp; Travel hadir untuk memberikan pengalaman perjalanan luar negeri yang terang, jujur, dan nyaman bagi keluarga maupun rombongan perusahaan Indonesia.
            </p>
            <p style="color: var(--ink-muted); margin-bottom: 26px;">
              Dengan fokus destinasi unggulan di Singapura, Thailand, dan Vietnam, kami bermitra langsung dengan maskapai internasional, jaringan hotel berbintang, serta pemandu lokal berpengalaman.
            </p>
            <a href="{{ route('visitor.tours') }}" class="btn btn-azure">Lihat Paket Tour Kami</a>
          </div>
          <div style="border-radius: 24px; overflow: hidden; box-shadow: var(--shadow-md);">
            <img src="{{ asset('assets/images/travelers-group.jpg') }}" alt="Sahabat Renas Tour" style="width: 100%; aspect-ratio: 4/3; object-fit: cover;" />
          </div>
        </div>

        <div class="stats-row">
          <div class="stat-tile">
            <div style="font-family: var(--font-display); font-size: 2.15rem; font-weight: 800; color: var(--azure);">10+</div>
            <p style="font-size: 0.88rem; color: var(--ink-muted); margin-top: 6px;">Tahun pengalaman mendampingi wisatawan</p>
          </div>
          <div class="stat-tile">
            <div style="font-family: var(--font-display); font-size: 2.15rem; font-weight: 800; color: var(--azure);">14.500+</div>
            <p style="font-size: 0.88rem; color: var(--ink-muted); margin-top: 6px;">Peserta berangkat dengan aman &amp; nyaman</p>
          </div>
          <div class="stat-tile">
            <div style="font-family: var(--font-display); font-size: 2.15rem; font-weight: 800; color: var(--azure);">98%</div>
            <p style="font-size: 0.88rem; color: var(--ink-muted); margin-top: 6px;">Tingkat kepuasan &amp; rekomendasi pelanggan</p>
          </div>
          <div class="stat-tile">
            <div style="font-family: var(--font-display); font-size: 2.15rem; font-weight: 800; color: var(--gold-hover);">24 / 7</div>
            <p style="font-size: 0.88rem; color: var(--ink-muted); margin-top: 6px;">Dukungan operasional selama perjalanan</p>
          </div>
        </div>

        <div class="edu-grid" style="margin-top: 32px;">
          <div class="edu-card">
            <h3>Visi Kami</h3>
            <p>Menjadi biro perjalanan Asia pilihan utama keluarga dan korporasi Indonesia melalui keandalan jadwal serta keramahan layanan.</p>
          </div>
          <div class="edu-card">
            <h3>Misi Kami</h3>
            <p>Menyusun itinerary yang seimbang, menyajikan rincian biaya yang transparan, dan memberikan pendampingan penuh sejak keberangkatan hingga pulang.</p>
          </div>
          <div class="edu-card">
            <h3>Kantor Pusat Jakarta</h3>
            <p>PT Renas Tour &amp; Travel<br />Jl. Jenderal Sudirman Kav. 45, Jakarta Selatan 12930<br />WhatsApp: +62 812-8800-9911</p>
          </div>
        </div>
      </div>
    </section>
  </main>
@endsection
