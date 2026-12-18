@extends('layouts.visitor')

@section('title', 'Pembayaran — Renas Tour')
@section('page', 'tours')

@section('content')
  <main>
    <section class="daylight-banner" style="padding: 44px 0 38px;">
      <div class="container">
        <h1>Konfirmasi &amp; Pembayaran</h1>
        <p>Lengkapi data pemesan dan pilih metode pembayaran resmi untuk mengamankan kursi keberangkatan Anda.</p>
      </div>
    </section>

    <section class="section" style="padding-top: 38px;">
      <div class="container">
        <div class="pay-layout">
          <!-- Left: Form -->
          <form id="v5-pay-form" class="pay-card">
            <h2 style="font-size: 1.32rem; color: var(--twilight); margin-bottom: 4px;">Data Pemesan</h2>
            <p style="font-size: 0.9rem; color: var(--ink-muted); margin-bottom: 22px;">
              E-voucher dan panduan perjalanan akan dikirim ke email dan WhatsApp Anda.
            </p>

            <div class="pay-form-grid">
              <div class="pay-field full">
                <label for="v5-name">Nama Lengkap (Sesuai Paspor)</label>
                <input type="text" id="v5-name" class="v5-input" placeholder="Contoh: Rina Kartika Sari" required />
              </div>
              <div class="pay-field">
                <label for="v5-email">Alamat Email</label>
                <input type="email" id="v5-email" class="v5-input" placeholder="nama@email.com" required />
              </div>
              <div class="pay-field">
                <label for="v5-phone">Nomor WhatsApp</label>
                <input type="tel" id="v5-phone" class="v5-input" placeholder="0812-xxxx-xxxx" required />
              </div>
              <div class="pay-field full">
                <label for="v5-note">Catatan Khusus (Opsional)</label>
                <input type="text" id="v5-note" class="v5-input" placeholder="Permintaan kamar berdampingan atau preferensi menu" />
              </div>
            </div>

            <hr style="border: none; border-top: 1px solid var(--border); margin: 28px 0;" />

            <h2 style="font-size: 1.32rem; color: var(--twilight); margin-bottom: 14px;">Metode Pembayaran</h2>
            <div class="pay-method-grid">
              <label class="pay-method-opt">
                <input type="radio" name="v5-pay" value="BCA Virtual Account" checked />
                <span><strong style="display: block; font-size: 0.92rem; color: var(--twilight);">BCA Virtual Account</strong><small style="color: var(--ink-muted);">Verifikasi otomatis</small></span>
              </label>
              <label class="pay-method-opt">
                <input type="radio" name="v5-pay" value="Mandiri Virtual Account" />
                <span><strong style="display: block; font-size: 0.92rem; color: var(--twilight);">Mandiri Virtual Account</strong><small style="color: var(--ink-muted);">Livin' &amp; ATM</small></span>
              </label>
              <label class="pay-method-opt">
                <input type="radio" name="v5-pay" value="QRIS" />
                <span><strong style="display: block; font-size: 0.92rem; color: var(--twilight);">QRIS</strong><small style="color: var(--ink-muted);">Bank &amp; E-Wallet</small></span>
              </label>
              <label class="pay-method-opt">
                <input type="radio" name="v5-pay" value="Kartu Kredit Visa / Mastercard" />
                <span><strong style="display: block; font-size: 0.92rem; color: var(--twilight);">Kartu Kredit</strong><small style="color: var(--ink-muted);">Visa &amp; Mastercard</small></span>
              </label>
            </div>

            <div class="pay-actions">
              <button type="submit" class="btn btn-gold" style="flex: 1; padding: 15px 24px;">Konfirmasi &amp; Bayar</button>
              <a href="{{ route('visitor.tour-detail') }}" class="btn btn-outline">Ubah Pesanan</a>
            </div>
          </form>

          <!-- Right: Order Summary -->
          <aside class="booking-card pay-summary-aside">
            <h3 style="font-size: 1.15rem; color: var(--twilight); margin-bottom: 14px;">Ringkasan Pesanan</h3>
            <img src="{{ asset('assets/images/singapore-hero.jpg') }}" alt="Singapore Iconic Discovery" style="border-radius: 14px; aspect-ratio: 16/9; object-fit: cover; margin-bottom: 16px;" />

            <div style="font-family: var(--font-display); font-weight: 700; font-size: 1.08rem; color: var(--twilight); margin-bottom: 12px;" id="v5-s-title">
              Singapore Iconic Discovery 4H3M
            </div>

            <div class="pay-summary-row">
              <span>Tanggal</span>
              <strong id="v5-s-date">18 – 21 Desember 2026</strong>
            </div>
            <div class="pay-summary-row">
              <span>Airlines</span>
              <strong id="v5-s-air">Singapore Airlines</strong>
            </div>
            <div class="pay-summary-row">
              <span>Durasi</span>
              <strong id="v5-s-dur">4 Hari 3 Malam</strong>
            </div>
            <div class="pay-summary-row">
              <span>Peserta</span>
              <strong id="v5-s-pax">2 Dewasa, 0 Anak</strong>
            </div>

            <div style="border-top: 1px dashed var(--border); margin-top: 14px; padding-top: 16px; display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;">
              <span style="font-weight: 600; color: var(--ink-muted);">Total Tagihan</span>
              <strong style="font-family: var(--font-display); font-size: 1.44rem; color: var(--gold-hover);" id="v5-s-total">Rp 17.800.000</strong>
            </div>
          </aside>
        </div>
      </div>
    </section>
  </main>

  <!-- Static Confirmation Modal -->
  <div class="modal-bg" id="v5-pay-modal" role="dialog" aria-modal="true">
    <div class="modal-card" style="max-width: 460px; text-align: center;">
      <div class="modal-body" style="padding: 36px 26px;">
        <div style="width: 60px; height: 60px; border-radius: 50%; background: var(--gold-soft); color: var(--gold-hover); display: flex; align-items: center; justify-content: center; margin: 0 auto 16px; font-size: 1.5rem;">&#10003;</div>
        <h3 style="color: var(--twilight); font-size: 1.32rem; margin-bottom: 8px;">Pemesanan Tercatat</h3>
        <p id="v5-pay-msg" style="margin-bottom: 18px;">Instruksi pembayaran telah disiapkan (tampilan statis).</p>
        <div style="background: var(--pearl); border-radius: 12px; padding: 12px; margin-bottom: 22px; font-size: 0.9rem;">
          Kode Booking: <strong style="color: var(--azure);">RNS-V5-3108</strong>
        </div>
        <a href="{{ route('visitor.home') }}" class="btn btn-azure" style="width: 100%;">Kembali ke Home</a>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
  <script>
    (function initV5Pay() {
      try {
        const saved = JSON.parse(sessionStorage.getItem('renasV5Booking') || 'null');
        if (saved) {
          document.getElementById('v5-s-title').textContent = saved.title;
          document.getElementById('v5-s-date').textContent = saved.date;
          document.getElementById('v5-s-air').textContent = saved.airline;
          document.getElementById('v5-s-dur').textContent = saved.duration;
          document.getElementById('v5-s-pax').textContent = `${saved.adults} Dewasa, ${saved.children} Anak`;
          document.getElementById('v5-s-total').textContent = formatIDR(saved.total);
        }
      } catch (e) {}

      const form = document.getElementById('v5-pay-form');
      const modal = document.getElementById('v5-pay-modal');
      const msg = document.getElementById('v5-pay-msg');

      form.addEventListener('submit', (e) => {
        e.preventDefault();
        const name = document.getElementById('v5-name').value.trim();
        const method = document.querySelector('input[name="v5-pay"]:checked')?.value || 'BCA Virtual Account';
        msg.textContent = `Terima kasih, ${name}. Instruksi pembayaran via ${method} telah disiapkan (simulasi statis).`;
        modal.classList.add('open');
      });

      modal.addEventListener('click', (e) => { if (e.target === modal) modal.classList.remove('open'); });
    })();
  </script>
@endpush
