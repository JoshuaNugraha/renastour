@extends('layouts.visitor')

@section('title', 'Pembayaran Pesanan '.$invoice['no_form'].' — Renas Tour')
@section('page', 'tours')

@section('content')
  <main id="v5-mp-page" class="mp-page">
    <!-- Initial Loading Screen -->
    <section id="v5-mp-loading" class="mp-loading-screen" aria-live="polite" @if ($payment['is_final']) hidden @endif>
      <div class="container">
        <div class="mp-loading-card">
          <div class="mp-spinner" aria-hidden="true"></div>
          <h1 class="mp-loading-title" id="v5-mp-loading-title">Memuat Halaman Pembayaran</h1>
          <p class="mp-loading-desc" id="v5-mp-loading-desc">
            Mohon tunggu sebentar, jendela pembayaran sedang disiapkan untuk pesanan Anda.
          </p>
        </div>
      </div>
    </section>

    <!-- Status Result View -->
    <section id="v5-mp-result" class="section mp-result-section" @if (! $payment['is_final']) hidden @endif>
      <div class="container">
        <div class="mp-result-card">
          <div id="v5-mp-status-icon" class="mp-status-icon mp-status-icon--pending" aria-hidden="true">&#8987;</div>
          <span id="v5-mp-status-badge" class="mp-status-badge mp-status-badge--pending">{{ $payment['status_label'] }}</span>
          <h1 id="v5-mp-status-title" class="mp-status-title">
            {{ $payment['is_paid'] ? 'Pembayaran Berhasil' : $payment['status_label'] }}
          </h1>
          <p id="v5-mp-status-desc" class="mp-status-desc">
            @if ($payment['is_paid'])
              Terima kasih! Pembayaran Anda telah berhasil diverifikasi dan pesanan paket tour Anda sudah tercatat lunas.
            @else
              Pesanan Anda sudah tercatat. Selesaikan pembayaran sebelum batas waktu berakhir lalu klik tombol Cek Pembayaran untuk memperbarui status.
            @endif
          </p>

          <!-- Virtual Account / Payment Instruction Box (shown for pending payments) -->
          <div id="v5-mp-va-box" class="mp-va-box" hidden>
            <div class="mp-va-head">
              <div>
                <span class="mp-va-kicker">Informasi Pembayaran</span>
                <strong id="v5-mp-va-method" class="mp-va-method">-</strong>
              </div>
              <span id="v5-mp-va-expiry" class="mp-va-expiry" hidden></span>
            </div>

            <div id="v5-mp-va-fields" class="mp-va-fields"></div>
          </div>

          <!-- Prompt when pending and customer has not selected a method yet -->
          <div id="v5-mp-va-empty" class="mp-va-empty" hidden>
            Anda belum memilih metode pembayaran. Klik <strong>Lanjutkan Pembayaran</strong> untuk memilih Virtual Account, QRIS, E-Wallet, atau Kartu Kredit, lalu cek status setelah membayar.
          </div>

          <!-- Order Summary Details -->
          <dl class="mp-summary-grid">
            <div class="mp-summary-item">
              <dt>Kode Invoice / Booking</dt>
              <dd id="v5-mp-invoice-no">{{ $invoice['no_form'] }}</dd>
            </div>
            <div class="mp-summary-item">
              <dt>ID Transaksi</dt>
              <dd id="v5-mp-order-id">{{ $payment['order_id'] }}</dd>
            </div>
            <div class="mp-summary-item">
              <dt>Paket Tour</dt>
              <dd>{{ $invoice['tour_name'] }}</dd>
            </div>
            <div class="mp-summary-item">
              <dt>Total Tagihan</dt>
              <dd id="v5-mp-gross-amount" class="mp-amount-highlight">Rp {{ number_format($payment['gross_amount'], 0, ',', '.') }}</dd>
            </div>
            <div class="mp-summary-item" id="v5-mp-method-row" hidden>
              <dt>Metode Pembayaran</dt>
              <dd id="v5-mp-payment-method">-</dd>
            </div>
            <div class="mp-summary-item" id="v5-mp-paid-at-row" hidden>
              <dt>Waktu Pembayaran</dt>
              <dd id="v5-mp-paid-at">-</dd>
            </div>
          </dl>

          <div id="v5-mp-check-feedback" class="pay-feedback pay-feedback--info mp-check-feedback" role="status" hidden></div>

          <div class="mp-actions">
            <button type="button" id="v5-mp-check-btn" class="btn btn-gold" hidden>
              Cek Pembayaran
            </button>
            <button type="button" id="v5-mp-reopen-snap-btn" class="btn btn-outline" hidden>
              Lanjutkan Pembayaran
            </button>
            <a id="v5-mp-home-btn" href="{{ route('visitor.home') }}" class="btn btn-azure">
              Kembali ke Home
            </a>
          </div>
        </div>
      </div>
    </section>
  </main>

  <!-- Blocking backdrop underneath payment modal -->
  <div id="v5-snap-backdrop" class="mp-snap-backdrop" aria-hidden="true" hidden></div>
@endsection

@push('scripts')
  @if ($midtrans['is_configured'])
    <script
      src="{{ $midtrans['snap_js_url'] }}"
      data-client-key="{{ $midtrans['client_key'] }}">
    </script>
  @endif

  <script>
    (function initMakePaymentPage() {
      const initialPayment = {{ Js::from($payment) }};
      const midtransConfig = {{ Js::from([
        'isConfigured' => $midtrans['is_configured'],
      ]) }};

      const pageMain = document.getElementById('v5-mp-page');
      const loadingSection = document.getElementById('v5-mp-loading');
      const loadingTitle = document.getElementById('v5-mp-loading-title');
      const loadingDesc = document.getElementById('v5-mp-loading-desc');
      const resultSection = document.getElementById('v5-mp-result');
      const snapBackdrop = document.getElementById('v5-snap-backdrop');

      const statusIconEl = document.getElementById('v5-mp-status-icon');
      const statusBadgeEl = document.getElementById('v5-mp-status-badge');
      const statusTitleEl = document.getElementById('v5-mp-status-title');
      const statusDescEl = document.getElementById('v5-mp-status-desc');
      const vaBoxEl = document.getElementById('v5-mp-va-box');
      const vaMethodEl = document.getElementById('v5-mp-va-method');
      const vaExpiryEl = document.getElementById('v5-mp-va-expiry');
      const vaFieldsEl = document.getElementById('v5-mp-va-fields');
      const vaEmptyEl = document.getElementById('v5-mp-va-empty');
      const methodRowEl = document.getElementById('v5-mp-method-row');
      const methodValueEl = document.getElementById('v5-mp-payment-method');
      const paidAtRowEl = document.getElementById('v5-mp-paid-at-row');
      const paidAtValueEl = document.getElementById('v5-mp-paid-at');
      const checkFeedbackEl = document.getElementById('v5-mp-check-feedback');
      const checkBtn = document.getElementById('v5-mp-check-btn');
      const reopenSnapBtn = document.getElementById('v5-mp-reopen-snap-btn');

      let currentPayment = Object.assign({}, initialPayment);
      let isSnapOpen = false;
      let isCheckingStatus = false;

      function escapeHtml(value) {
        return String(value ?? '')
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;')
          .replace(/'/g, '&#39;');
      }

      function buildStatusUrl(orderId) {
        return String(window.RENAS_ROUTES.paymentStatusTemplate || '').replace(
          '__ORDER_ID__',
          encodeURIComponent(orderId)
        );
      }

      function lockBackgroundForSnap(locked) {
        isSnapOpen = locked;
        document.body.classList.toggle('mp-snap-open', locked);

        if (snapBackdrop) {
          snapBackdrop.hidden = !locked;
        }

        const hostElements = [
          document.getElementById('site-header'),
          pageMain,
          document.getElementById('site-footer'),
        ];

        hostElements.forEach((element) => {
          if (!element) {
            return;
          }

          if (locked) {
            element.setAttribute('inert', '');
            element.setAttribute('aria-hidden', 'true');
          } else {
            element.removeAttribute('inert');
            element.removeAttribute('aria-hidden');
          }
        });
      }

      function showLoadingScreen(title, description) {
        if (loadingTitle && title) {
          loadingTitle.textContent = title;
        }
        if (loadingDesc && description) {
          loadingDesc.textContent = description;
        }
        if (loadingSection) {
          loadingSection.hidden = false;
        }
        if (resultSection) {
          resultSection.hidden = true;
        }
      }

      function showCheckFeedback(message, isError) {
        if (!checkFeedbackEl) {
          return;
        }
        checkFeedbackEl.textContent = message;
        checkFeedbackEl.classList.toggle('pay-feedback--error', Boolean(isError));
        checkFeedbackEl.classList.toggle('pay-feedback--info', !isError);
        checkFeedbackEl.hidden = !message;
      }

      function formatMethodLabel(payment) {
        if (payment.payment_instruction && payment.payment_instruction.method_label) {
          return payment.payment_instruction.method_label;
        }

        const raw = String(payment.payment_method || '').toLowerCase();
        if (!raw) {
          return '';
        }

        const map = {
          bank_transfer: 'Transfer Bank (Virtual Account)',
          echannel: 'Mandiri Bill Payment',
          qris: 'QRIS',
          gopay: 'GoPay / QRIS',
          shopeepay: 'ShopeePay',
          credit_card: 'Kartu Kredit / Debit',
          cstore: 'Gerai Retail',
        };

        return map[raw] || raw.replace(/_/g, ' ').toUpperCase();
      }

      function formatDateTimeId(isoValue) {
        if (!isoValue) {
          return '';
        }

        try {
          const parsed = new Date(isoValue);
          if (Number.isNaN(parsed.getTime())) {
            return String(isoValue);
          }

          return new Intl.DateTimeFormat('id-ID', {
            dateStyle: 'medium',
            timeStyle: 'short',
          }).format(parsed);
        } catch (e) {
          return String(isoValue);
        }
      }

      function renderCopyField(label, value) {
        return `
          <div class="mp-va-field">
            <div class="mp-va-field-text">
              <span class="mp-va-field-label">${escapeHtml(label)}</span>
              <code class="mp-va-number">${escapeHtml(value)}</code>
            </div>
            <button type="button" class="mp-copy-btn" data-copy-value="${escapeHtml(value)}">
              Salin
            </button>
          </div>
        `;
      }

      function renderVaSection(payment) {
        if (!vaBoxEl || !vaFieldsEl || !vaEmptyEl) {
          return;
        }

        if (payment.is_paid || payment.is_final) {
          vaBoxEl.hidden = true;
          vaEmptyEl.hidden = true;
          return;
        }

        const instruction = payment.payment_instruction;
        const fields = [];

        if (instruction) {
          if (instruction.type === 'echannel') {
            if (instruction.biller_code) {
              fields.push(renderCopyField('Kode Perusahaan (Biller Code)', instruction.biller_code));
            }
            if (instruction.bill_key) {
              fields.push(renderCopyField('Kode Bayar (Bill Key / VA)', instruction.bill_key));
            }
          } else if (instruction.va_number) {
            fields.push(renderCopyField('Nomor Virtual Account', instruction.va_number));
          } else if (instruction.payment_code) {
            fields.push(renderCopyField('Kode Pembayaran', instruction.payment_code));
          }
        }

        if (instruction && (fields.length > 0 || instruction.method_label)) {
          if (vaMethodEl) {
            vaMethodEl.textContent = instruction.method_label || 'Pembayaran Online';
          }

          if (vaExpiryEl) {
            if (instruction.expiry_time) {
              vaExpiryEl.textContent = `Bayar sebelum: ${instruction.expiry_time}`;
              vaExpiryEl.hidden = false;
            } else {
              vaExpiryEl.textContent = '';
              vaExpiryEl.hidden = true;
            }
          }

          vaFieldsEl.innerHTML = fields.length > 0
            ? fields.join('')
            : '<p class="mp-va-note">Selesaikan pembayaran sesuai metode yang Anda pilih, lalu klik <strong>Cek Pembayaran</strong>.</p>';

          vaBoxEl.hidden = false;
          vaEmptyEl.hidden = true;
          return;
        }

        vaBoxEl.hidden = true;
        vaEmptyEl.hidden = false;
      }

      function renderResultView(payment, feedbackMessage) {
        if (loadingSection) {
          loadingSection.hidden = true;
        }
        if (resultSection) {
          resultSection.hidden = false;
        }

        const isPaid = Boolean(payment.is_paid || payment.status === 'paid');
        const isFinal = Boolean(payment.is_final || isPaid);
        const isFailedState = isFinal && !isPaid;

        if (statusIconEl) {
          statusIconEl.className = 'mp-status-icon ' + (
            isPaid ? 'mp-status-icon--paid' : (isFailedState ? 'mp-status-icon--failed' : 'mp-status-icon--pending')
          );
          statusIconEl.innerHTML = isPaid ? '&#10003;' : (isFailedState ? '&#10005;' : '&#8987;');
        }

        if (statusBadgeEl) {
          statusBadgeEl.className = 'mp-status-badge ' + (
            isPaid ? 'mp-status-badge--paid' : (isFailedState ? 'mp-status-badge--failed' : 'mp-status-badge--pending')
          );
          statusBadgeEl.textContent = isPaid
            ? 'Pembayaran Berhasil'
            : (isFailedState ? (payment.status_label || 'Pembayaran Tidak Berhasil') : 'Menunggu Pembayaran');
        }

        if (statusTitleEl) {
          statusTitleEl.textContent = isPaid
            ? 'Pembayaran Berhasil'
            : (isFailedState ? (payment.status_label || 'Pembayaran Tidak Berhasil') : 'Menunggu Pembayaran');
        }

        if (statusDescEl) {
          if (isPaid) {
            statusDescEl.textContent = 'Terima kasih! Pembayaran Anda telah berhasil diverifikasi dan pesanan paket tour Anda sudah tercatat lunas.';
          } else if (isFailedState) {
            statusDescEl.textContent = 'Transaksi pembayaran ini sudah berakhir atau dibatalkan. Silakan buat pesanan baru jika Anda masih ingin melanjutkan perjalanan.';
          } else {
            statusDescEl.textContent = 'Pesanan Anda sudah tercatat dan menunggu pembayaran. Gunakan detail pembayaran di bawah ini lalu klik Cek Pembayaran untuk memeriksa status terbaru.';
          }
        }

        renderVaSection(payment);

        const methodLabel = formatMethodLabel(payment);
        if (methodRowEl && methodValueEl) {
          if (methodLabel) {
            methodValueEl.textContent = methodLabel;
            methodRowEl.hidden = false;
          } else {
            methodRowEl.hidden = true;
          }
        }

        if (paidAtRowEl && paidAtValueEl) {
          if (isPaid && payment.payment_date) {
            paidAtValueEl.textContent = formatDateTimeId(payment.payment_date);
            paidAtRowEl.hidden = false;
          } else {
            paidAtRowEl.hidden = true;
          }
        }

        if (checkBtn) {
          checkBtn.hidden = isFinal;
        }

        if (reopenSnapBtn) {
          const canReopen = !isFinal && Boolean(payment.snap_token || payment.redirect_url);
          reopenSnapBtn.hidden = !canReopen;
        }

        showCheckFeedback(feedbackMessage || '', false);
      }

      function extractInstructionFromSnapResult(result) {
        if (!result || typeof result !== 'object') {
          return null;
        }

        if (Array.isArray(result.va_numbers) && result.va_numbers.length > 0 && result.va_numbers[0].va_number) {
          const bank = String(result.va_numbers[0].bank || '').toUpperCase();
          return {
            type: 'virtual_account',
            method_label: bank ? `${bank} Virtual Account` : 'Virtual Account',
            bank: bank || null,
            va_number: String(result.va_numbers[0].va_number),
            biller_code: null,
            bill_key: null,
            payment_code: null,
            store: null,
            expiry_time: result.expiry_time ? String(result.expiry_time) : null,
          };
        }

        if (result.permata_va_number) {
          return {
            type: 'virtual_account',
            method_label: 'Permata Virtual Account',
            bank: 'PERMATA',
            va_number: String(result.permata_va_number),
            biller_code: null,
            bill_key: null,
            payment_code: null,
            store: null,
            expiry_time: result.expiry_time ? String(result.expiry_time) : null,
          };
        }

        if (result.bill_key) {
          return {
            type: 'echannel',
            method_label: 'Mandiri Bill Payment',
            bank: 'MANDIRI',
            va_number: String(result.bill_key),
            biller_code: result.biller_code ? String(result.biller_code) : null,
            bill_key: String(result.bill_key),
            payment_code: null,
            store: null,
            expiry_time: result.expiry_time ? String(result.expiry_time) : null,
          };
        }

        if (result.payment_code) {
          return {
            type: 'cstore',
            method_label: result.store ? String(result.store) : 'Gerai Retail',
            bank: null,
            va_number: null,
            biller_code: null,
            bill_key: null,
            payment_code: String(result.payment_code),
            store: result.store ? String(result.store) : null,
            expiry_time: result.expiry_time ? String(result.expiry_time) : null,
          };
        }

        return null;
      }

      async function checkPaymentStatus(options) {
        const opts = options || {};

        if (isCheckingStatus || !currentPayment.order_id) {
          return currentPayment;
        }

        isCheckingStatus = true;

        if (opts.showLoading) {
          showLoadingScreen(
            'Memeriksa Status Pembayaran',
            'Sedang memeriksa status pembayaran terbaru untuk pesanan Anda...'
          );
        }

        if (checkBtn) {
          checkBtn.disabled = true;
          checkBtn.textContent = 'Memeriksa Pembayaran...';
        }

        try {
          const response = await fetch(buildStatusUrl(currentPayment.order_id), {
            method: 'GET',
            headers: {
              Accept: 'application/json',
            },
            credentials: 'same-origin',
          });

          const json = await response.json().catch(() => null);

          if (response.ok && json && json.data) {
            currentPayment = Object.assign({}, currentPayment, json.data);

            if (!currentPayment.payment_instruction && opts.fallbackInstruction) {
              currentPayment.payment_instruction = opts.fallbackInstruction;
            }

            const feedbackText = opts.manualCheck
              ? (currentPayment.is_paid
                ? 'Pembayaran Anda telah terkonfirmasi lunas.'
                : (currentPayment.synced
                  ? `Status pembayaran terbaru: ${currentPayment.status_label}.`
                  : 'Pembayaran belum terkonfirmasi. Silakan selesaikan pembayaran lalu cek kembali.'))
              : '';

            renderResultView(currentPayment, feedbackText);
            return currentPayment;
          }

          if (!currentPayment.payment_instruction && opts.fallbackInstruction) {
            currentPayment.payment_instruction = opts.fallbackInstruction;
          }
          renderResultView(currentPayment);
          if (opts.manualCheck) {
            showCheckFeedback('Gagal memeriksa status pembayaran. Silakan coba beberapa saat lagi.', true);
          }
        } catch (e) {
          if (!currentPayment.payment_instruction && opts.fallbackInstruction) {
            currentPayment.payment_instruction = opts.fallbackInstruction;
          }
          renderResultView(currentPayment);
          if (opts.manualCheck) {
            showCheckFeedback('Terjadi gangguan jaringan saat memeriksa status pembayaran.', true);
          }
        } finally {
          isCheckingStatus = false;
          if (checkBtn) {
            checkBtn.disabled = false;
            checkBtn.textContent = 'Cek Pembayaran';
          }
        }

        return currentPayment;
      }

      function waitForSnapAndOpen() {
        if (!currentPayment.snap_token) {
          if (currentPayment.redirect_url) {
            window.location.href = currentPayment.redirect_url;
            return;
          }
          renderResultView(currentPayment);
          return;
        }

        let attempts = 0;
        const maxAttempts = 40;

        function attemptOpen() {
          if (window.snap && typeof window.snap.pay === 'function') {
            openSnapPopup();
            return;
          }

          attempts += 1;
          if (attempts >= maxAttempts) {
            renderResultView(
              currentPayment,
              'Jendela pembayaran tidak dapat dimuat di browser ini. Klik Lanjutkan Pembayaran untuk membuka halaman pembayaran.'
            );
            return;
          }

          window.setTimeout(attemptOpen, 150);
        }

        attemptOpen();
      }

      function openSnapPopup() {
        if (!window.snap || typeof window.snap.pay !== 'function' || !currentPayment.snap_token) {
          if (currentPayment.redirect_url) {
            window.location.href = currentPayment.redirect_url;
            return;
          }
          renderResultView(currentPayment);
          return;
        }

        showLoadingScreen(
          'Menampilkan Halaman Pembayaran',
          'Silakan pilih metode pembayaran dan selesaikan transaksi pada jendela pembayaran.'
        );
        lockBackgroundForSnap(true);

        window.snap.pay(currentPayment.snap_token, {
          onSuccess: function () {
            lockBackgroundForSnap(false);
            checkPaymentStatus({ showLoading: true });
          },
          onPending: function (result) {
            lockBackgroundForSnap(false);
            checkPaymentStatus({
              showLoading: true,
              fallbackInstruction: extractInstructionFromSnapResult(result),
            });
          },
          onError: function () {
            lockBackgroundForSnap(false);
            checkPaymentStatus({ showLoading: true });
          },
          onClose: function () {
            lockBackgroundForSnap(false);
            checkPaymentStatus({ showLoading: true });
          },
        });
      }

      // Prevent clicks or Escape key outside Snap from interacting with the background page
      if (snapBackdrop) {
        snapBackdrop.addEventListener('click', (event) => {
          event.preventDefault();
          event.stopPropagation();
        });
      }

      document.addEventListener('keydown', (event) => {
        if (isSnapOpen && event.key === 'Escape') {
          event.preventDefault();
          event.stopImmediatePropagation();
        }
      }, true);

      // Copy VA / Biller Code / Payment Code handler
      if (vaFieldsEl) {
        vaFieldsEl.addEventListener('click', async (event) => {
          const copyBtn = event.target.closest('[data-copy-value]');
          if (!copyBtn) {
            return;
          }

          const textToCopy = copyBtn.getAttribute('data-copy-value') || '';
          if (!textToCopy) {
            return;
          }

          try {
            if (navigator.clipboard && navigator.clipboard.writeText) {
              await navigator.clipboard.writeText(textToCopy);
            } else {
              const tempInput = document.createElement('textarea');
              tempInput.value = textToCopy;
              tempInput.setAttribute('readonly', '');
              tempInput.style.position = 'absolute';
              tempInput.style.left = '-9999px';
              document.body.appendChild(tempInput);
              tempInput.select();
              document.execCommand('copy');
              document.body.removeChild(tempInput);
            }

            const originalLabel = copyBtn.textContent;
            copyBtn.textContent = 'Tersalin';
            window.setTimeout(() => {
              copyBtn.textContent = originalLabel || 'Salin';
            }, 1800);
          } catch (e) {}
        });
      }

      if (checkBtn) {
        checkBtn.addEventListener('click', () => {
          checkPaymentStatus({ manualCheck: true });
        });
      }

      if (reopenSnapBtn) {
        reopenSnapBtn.addEventListener('click', () => {
          if (window.snap && typeof window.snap.pay === 'function' && currentPayment.snap_token) {
            openSnapPopup();
          } else if (currentPayment.redirect_url) {
            window.location.href = currentPayment.redirect_url;
          }
        });
      }

      // Initial boot sequence
      const urlParams = new URLSearchParams(window.location.search);
      const isReturningFromRedirect = urlParams.has('order_id') || urlParams.has('transaction_status');

      if (currentPayment.is_final) {
        renderResultView(currentPayment);
      } else if (isReturningFromRedirect || !midtransConfig.isConfigured) {
        checkPaymentStatus({ showLoading: true });
      } else {
        waitForSnapAndOpen();
      }
    })();
  </script>
@endpush
