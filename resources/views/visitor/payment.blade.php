@extends('layouts.visitor')

@section('title', 'Pembayaran — Renas Tour')
@section('page', 'tours')

@section('content')
  @if ($canAccessPayment)
    <main>
      <section class="daylight-banner" style="padding: 44px 0 38px;">
        <div class="container">
          <h1>Konfirmasi &amp; Pembayaran</h1>
          <p>Periksa kembali ringkasan info peserta Anda lalu pilih metode pembayaran resmi untuk mengamankan kursi keberangkatan.</p>
          <ol class="pay-steps" aria-label="Tahapan pemesanan">
            <li class="pay-step is-done">
              <a href="{{ route('visitor.participants', ['edit' => 1]) }}" class="pay-step-link">
                <span class="pay-step-num" aria-hidden="true">&#10003;</span>
                <span>Info Peserta</span>
              </a>
            </li>
            <li class="pay-step is-active" aria-current="step">
              <span class="pay-step-num">2</span>
              <span>Pembayaran</span>
            </li>
          </ol>
        </div>
      </section>

      <section class="section" style="padding-top: 38px;">
        <div class="container">
          <div class="pay-layout">
            <!-- Left: Review Participants & Payment Method -->
            <form id="v5-pay-form" class="pay-card">
              <section id="v5-pay-review-section" aria-labelledby="v5-pay-review-heading">
                <div class="pay-review-head">
                  <div>
                    <h2 id="v5-pay-review-heading" class="pay-section-title">Ringkasan Info Pemesan &amp; Peserta</h2>
                    <p class="pay-section-sub" style="margin-bottom: 0;">
                      Pastikan data pemesan, data peserta, dan kontak sudah benar sebelum melanjutkan pembayaran.
                    </p>
                  </div>
                  <a href="{{ route('visitor.participants', ['edit' => 1]) }}" class="pay-use-my-data-btn" id="v5-edit-participants-link">
                    Ubah Info Peserta
                  </a>
                </div>

                <div id="v5-pay-missing-participants" class="pay-missing-participants">
                  <div>
                    <h3 class="pay-missing-title">Info peserta belum dilengkapi</h3>
                    <p class="pay-missing-desc">
                      Lengkapi data pemesan dan seluruh peserta terlebih dahulu sebelum memilih metode pembayaran.
                    </p>
                  </div>
                  <a href="{{ route('visitor.participants') }}" class="btn btn-gold pay-missing-cta">
                    Lengkapi Info Peserta
                  </a>
                </div>

                <div id="v5-pay-review-content" class="pay-review-content" hidden>
                  <div class="pay-review-box">
                    <h3 class="pay-review-subtitle">Data Pemesan</h3>
                    <dl class="pay-review-grid" id="v5-review-booker"></dl>
                  </div>

                  <div class="pay-review-box">
                    <h3 class="pay-review-subtitle" id="v5-review-participants-title">Daftar Peserta</h3>
                    <ul class="pay-review-list" id="v5-review-participants"></ul>
                  </div>
                </div>
              </section>

              <hr style="border: none; border-top: 1px solid var(--border); margin: 28px 0;" />

              <h2 class="pay-section-title" style="margin-bottom: 14px;">Metode Pembayaran</h2>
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
                <button type="submit" id="v5-pay-submit-btn" class="btn btn-gold" style="flex: 1; padding: 15px 24px;" disabled>Konfirmasi &amp; Bayar</button>
                <a href="{{ route('visitor.participants', ['edit' => 1]) }}" class="btn btn-outline">Kembali ke Info Peserta</a>
              </div>
            </form>

            <!-- Right: Order Summary -->
            <aside class="booking-card pay-summary-aside">
              <h3 style="font-size: 1.15rem; color: var(--twilight); margin-bottom: 14px;">Ringkasan Pesanan</h3>
              <img id="v5-s-image" src="{{ asset('assets/images/singapore-hero.jpg') }}" alt="Singapore Iconic Discovery" style="border-radius: 14px; aspect-ratio: 16/9; object-fit: cover; margin-bottom: 16px;" />

              <div style="font-family: var(--font-display); font-weight: 700; font-size: 1.08rem; color: var(--twilight); margin-bottom: 12px;" id="v5-s-title">
                Singapore Iconic Discovery 4H3M
              </div>

              <div class="pay-summary-row">
                <span>Tanggal</span>
                <strong id="v5-s-date">18 - 21 Desember 2026</strong>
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
  @else
    <main class="pay-locked-main" inert aria-hidden="true">
      <section class="daylight-banner" style="padding: 44px 0 38px;">
        <div class="container">
          <h1>Konfirmasi &amp; Pembayaran</h1>
          <p>Masuk ke akun customer Anda terlebih dahulu untuk melanjutkan konfirmasi dan pembayaran paket tour.</p>
        </div>
      </section>

      <section class="section" style="padding-top: 38px;">
        <div class="container">
          <div class="pay-locked-card">
            <p class="pay-locked-message">Halaman pembayaran hanya dapat diakses setelah login sebagai customer.</p>
          </div>
        </div>
      </section>
    </main>

    @include('visitor.partials.customer-auth-modal', [
      'portalLoginUrl' => $portalLoginUrl,
      'modalDescription' => 'Silakan login melalui Customer Portal untuk mengakses halaman pembayaran dan menyelesaikan pemesanan paket tour Anda.',
    ])
  @endif
@endsection

@push('scripts')
  @if ($canAccessPayment)
    <script>
      (function initV5Pay() {
        const customerProfile = {{ Js::from($customerProfile ?? ['name' => '', 'email' => '']) }};
        const missingAlert = document.getElementById('v5-pay-missing-participants');
        const reviewContent = document.getElementById('v5-pay-review-content');
        const reviewBooker = document.getElementById('v5-review-booker');
        const reviewParticipants = document.getElementById('v5-review-participants');
        const reviewParticipantsTitle = document.getElementById('v5-review-participants-title');
        const submitBtn = document.getElementById('v5-pay-submit-btn');
        const form = document.getElementById('v5-pay-form');
        const modal = document.getElementById('v5-pay-modal');
        const msg = document.getElementById('v5-pay-msg');

        function escapePayHtml(value) {
          return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
        }

        let savedBooking = null;

        try {
          savedBooking = JSON.parse(sessionStorage.getItem('renasV5Booking') || 'null');
          if (savedBooking) {
            document.getElementById('v5-s-title').textContent = savedBooking.title;
            document.getElementById('v5-s-date').textContent = savedBooking.date;
            document.getElementById('v5-s-air').textContent = savedBooking.airline;
            document.getElementById('v5-s-dur').textContent = savedBooking.duration;
            document.getElementById('v5-s-pax').textContent = `${savedBooking.adults} Dewasa, ${savedBooking.children} Anak`;
            document.getElementById('v5-s-total').textContent = formatIDR(savedBooking.total);

            const summaryImage = document.getElementById('v5-s-image');
            if (summaryImage && savedBooking.imageUrl) {
              summaryImage.src = savedBooking.imageUrl;
              summaryImage.alt = savedBooking.title || 'Paket Tour';
            }
          }
        } catch (e) {}

        const participants = savedBooking && Array.isArray(savedBooking.participants)
          ? savedBooking.participants.filter((item) => item && String(item.name || '').trim() !== '')
          : [];
        const hasCompletedParticipants = participants.length > 0;

        if (hasCompletedParticipants) {
          const booker = savedBooking.booker || {};
          const bookerRows = [
            ['Nama Lengkap', booker.name || customerProfile.name || '-'],
            ['Alamat Email', booker.email || customerProfile.email || '-'],
            ['Nomor WhatsApp', booker.phone || '-'],
          ];

          if (booker.note && String(booker.note).trim() !== '') {
            bookerRows.push(['Catatan Khusus', booker.note]);
          }

          if (reviewBooker) {
            reviewBooker.innerHTML = bookerRows
              .map(([label, value]) => `
                <div class="pay-review-pair">
                  <dt>${escapePayHtml(label)}</dt>
                  <dd>${escapePayHtml(value)}</dd>
                </div>
              `)
              .join('');
          }

          if (reviewParticipantsTitle) {
            reviewParticipantsTitle.textContent = `Daftar Peserta (${participants.length} Orang)`;
          }

          if (reviewParticipants) {
            reviewParticipants.innerHTML = participants
              .map((participant, index) => {
                const isChild = participant.type === 'child';
                const badgeClass = isChild ? 'pay-participant-type--child' : 'pay-participant-type--adult';
                const details = [
                  participant.email,
                  participant.phone,
                  participant.genderLabel || participant.gender,
                  participant.birth_date,
                ].filter((part) => String(part || '').trim() !== '');

                return `
                  <li class="pay-review-item">
                    <div class="pay-review-item-head">
                      <strong>${index + 1}. ${escapePayHtml(participant.name)}</strong>
                      <span class="pay-participant-type ${badgeClass}">${escapePayHtml(participant.badge || (isChild ? 'Anak' : 'Dewasa'))}</span>
                    </div>
                    ${details.length ? `<div class="pay-review-item-meta">${escapePayHtml(details.join(' | '))}</div>` : ''}
                  </li>
                `;
              })
              .join('');
          }

          if (missingAlert) {
            missingAlert.hidden = true;
          }
          if (reviewContent) {
            reviewContent.hidden = false;
          }
          if (submitBtn) {
            submitBtn.disabled = false;
          }
        }

        if (form) {
          form.addEventListener('submit', (e) => {
            e.preventDefault();

            if (!hasCompletedParticipants) {
              window.location.href = window.RENAS_ROUTES.participants;
              return;
            }

            const bookerName = (savedBooking && savedBooking.booker && savedBooking.booker.name)
              ? savedBooking.booker.name
              : (customerProfile.name || 'Customer');
            const method = document.querySelector('input[name="v5-pay"]:checked')?.value || 'BCA Virtual Account';
            msg.textContent = `Terima kasih, ${bookerName}. Data ${participants.length} peserta telah dikonfirmasi dan instruksi pembayaran via ${method} telah disiapkan (simulasi statis).`;
            modal.classList.add('open');
          });
        }

        if (modal) {
          modal.addEventListener('click', (e) => {
            if (e.target === modal) {
              modal.classList.remove('open');
            }
          });
        }
      })();
    </script>
  @else
    <script>
      (function initV5PayAuthGate() {
        const modal = document.getElementById('v5-pay-auth-modal');
        const loginBtn = document.getElementById('v5-pay-auth-login-btn');

        document.body.classList.add('pay-auth-locked');

        Array.from(document.body.children).forEach((child) => {
          if (child !== modal && child.tagName !== 'SCRIPT') {
            child.setAttribute('inert', '');
            child.setAttribute('aria-hidden', 'true');
          }
        });

        if (loginBtn) {
          loginBtn.focus();
        }

        document.addEventListener('keydown', (event) => {
          if (event.key === 'Escape') {
            event.preventDefault();
            event.stopImmediatePropagation();
            return;
          }

          if (event.key === 'Tab' && loginBtn) {
            event.preventDefault();
            loginBtn.focus();
          }
        }, true);
      })();
    </script>
  @endif
@endpush
