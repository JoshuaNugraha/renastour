@extends('layouts.visitor')

@section('title', 'Lengkapi Info Peserta - Renas Tour')
@section('page', 'tours')

@section('content')
  @if ($canAccessPayment)
    <main>
      <section class="daylight-banner pay-participants-banner">
        <div class="container">
          <div class="pay-banner-grid">
            <div class="pay-banner-copy">
              <h1>Lengkapi Info Peserta</h1>
              <p>Isi data pemesan dan seluruh peserta sesuai pesanan Anda sebelum melanjutkan ke halaman pembayaran.</p>
              <ol class="pay-steps" aria-label="Tahapan pemesanan">
                <li class="pay-step is-active" aria-current="step">
                  <span class="pay-step-num">1</span>
                  <span>Info Peserta</span>
                </li>
                <li class="pay-step">
                  <span class="pay-step-num">2</span>
                  <span>Pembayaran</span>
                </li>
              </ol>
            </div>

            <aside class="pay-banner-summary" aria-label="Ringkasan Pesanan">
              <div class="pay-banner-summary-top">
                <img
                  id="v5-s-image"
                  class="pay-banner-summary-thumb"
                  src="{{ asset('assets/images/singapore-hero.jpg') }}"
                  alt="Singapore Iconic Discovery"
                />
                <div class="pay-banner-summary-head">
                  <span class="pay-banner-summary-kicker">Ringkasan Pesanan</span>
                  <div class="pay-banner-summary-title" id="v5-s-title">
                    Singapore Iconic Discovery 4H3M
                  </div>
                </div>
              </div>

              <dl class="pay-banner-summary-meta">
                <div class="pay-banner-meta-item">
                  <dt>Tanggal</dt>
                  <dd id="v5-s-date">18 - 21 Desember 2026</dd>
                </div>
                <div class="pay-banner-meta-item">
                  <dt>Airlines</dt>
                  <dd id="v5-s-air">Singapore Airlines</dd>
                </div>
                <div class="pay-banner-meta-item">
                  <dt>Durasi</dt>
                  <dd id="v5-s-dur">4 Hari 3 Malam</dd>
                </div>
                <div class="pay-banner-meta-item">
                  <dt>Peserta</dt>
                  <dd id="v5-s-pax">2 Dewasa, 0 Anak</dd>
                </div>
              </dl>

              <div class="pay-banner-summary-foot">
                <span>Total Tagihan</span>
                <strong id="v5-s-total">Rp 17.800.000</strong>
              </div>
            </aside>
          </div>
        </div>
      </section>

      <section class="section" style="padding-top: 38px;">
        <div class="container">
          <!-- Full-Width Booker & Participant Info Form -->
          <form id="v5-participants-form" class="pay-card pay-card--full">
              <h2 class="pay-section-title">Data Pemesan</h2>
              <p class="pay-section-sub">
                E-voucher dan panduan perjalanan akan dikirim ke email dan WhatsApp Anda.
              </p>

              <div class="pay-form-grid">
                <div class="pay-field full">
                  <label for="v5-name">Nama Lengkap</label>
                  <input type="text" id="v5-name" class="v5-input" value="{{ $customerProfile['name'] ?? ($customerUser?->name ?? '') }}" placeholder="Nama lengkap" required />
                </div>
                <div class="pay-field">
                  <label for="v5-email">Alamat Email</label>
                  <input type="email" id="v5-email" class="v5-input" value="{{ $customerProfile['email'] ?? ($customerUser?->email ?? '') }}" placeholder="email@contoh.com" required />
                </div>
                <div class="pay-field">
                  <label for="v5-phone">Nomor WhatsApp</label>
                  <input type="tel" id="v5-phone" class="v5-input" value="{{ $customerProfile['phone'] ?? '' }}" placeholder="08xx-xxxx-xxxx" required />
                </div>
                <div class="pay-field full">
                  <label for="v5-note">Catatan Khusus (Opsional)</label>
                  <input type="text" id="v5-note" class="v5-input" placeholder="Permintaan kamar berdampingan atau preferensi menu" />
                </div>
              </div>

              <hr style="border: none; border-top: 1px solid var(--border); margin: 28px 0;" />

              <section id="v5-participants-section" class="pay-participants-section" aria-labelledby="v5-participants-heading">
                <h2 id="v5-participants-heading" class="pay-section-title">Data Peserta</h2>
                <p id="v5-participants-sub" class="pay-section-sub">
                  Lengkapi data untuk 2 Dewasa sesuai pesanan Anda.
                </p>

                <div id="v5-participants-list" class="pay-participants-list">
                  @for ($participantIndex = 0; $participantIndex < 2; $participantIndex++)
                    <article
                      class="pay-participant-card"
                      data-participant-card
                      data-participant-index="{{ $participantIndex }}"
                      data-participant-type="adult"
                    >
                      <div class="pay-participant-head">
                        <div class="pay-participant-heading">
                          <div class="pay-participant-meta">
                            <h3 class="pay-participant-title">Peserta {{ $participantIndex + 1 }}</h3>
                            <span class="pay-participant-type pay-participant-type--adult">Dewasa {{ $participantIndex + 1 }}</span>
                          </div>
                          <p class="pay-participant-hint">Isi data sesuai KTP</p>
                        </div>
                        <div class="pay-participant-action" data-participant-action>
                          <button type="button" class="pay-use-my-data-btn" data-action="use-my-data">
                            Gunakan data saya
                          </button>
                        </div>
                      </div>

                      <input type="hidden" name="participants[{{ $participantIndex }}][type]" value="adult" />

                      <div class="pay-form-grid">
                        <div class="pay-field full">
                          <label for="v5-participant-{{ $participantIndex }}-name">Nama Lengkap</label>
                          <input
                            type="text"
                            id="v5-participant-{{ $participantIndex }}-name"
                            name="participants[{{ $participantIndex }}][name]"
                            class="v5-input"
                            data-participant-field="name"
                            value=""
                            placeholder="Nama lengkap"
                            required
                          />
                        </div>
                        <div class="pay-field">
                          <label for="v5-participant-{{ $participantIndex }}-email">Alamat Email</label>
                          <input
                            type="email"
                            id="v5-participant-{{ $participantIndex }}-email"
                            name="participants[{{ $participantIndex }}][email]"
                            class="v5-input"
                            data-participant-field="email"
                            value=""
                            placeholder="email@contoh.com"
                            required
                          />
                        </div>
                        <div class="pay-field">
                          <label for="v5-participant-{{ $participantIndex }}-phone">Nomor WhatsApp</label>
                          <input
                            type="tel"
                            id="v5-participant-{{ $participantIndex }}-phone"
                            name="participants[{{ $participantIndex }}][phone]"
                            class="v5-input"
                            data-participant-field="phone"
                            value=""
                            placeholder="08xx-xxxx-xxxx"
                            required
                          />
                        </div>
                        <div class="pay-field">
                          <label for="v5-participant-{{ $participantIndex }}-gender">Jenis Kelamin</label>
                          <select
                            id="v5-participant-{{ $participantIndex }}-gender"
                            name="participants[{{ $participantIndex }}][gender]"
                            class="v5-select"
                            data-participant-field="gender"
                            required
                          >
                            <option value="" selected>Pilih jenis kelamin</option>
                            @foreach ($genderOptions as $genderOption)
                              <option value="{{ $genderOption['value'] }}">{{ $genderOption['label'] }}</option>
                            @endforeach
                          </select>
                        </div>
                        <div class="pay-field">
                          <label for="v5-participant-{{ $participantIndex }}-birth-date">Tanggal Lahir</label>
                          <input
                            type="date"
                            id="v5-participant-{{ $participantIndex }}-birth-date"
                            name="participants[{{ $participantIndex }}][birth_date]"
                            class="v5-input"
                            data-participant-field="birth_date"
                            value=""
                            required
                          />
                        </div>
                      </div>
                    </article>
                  @endfor
                </div>
              </section>

              <div class="pay-actions pay-actions--participants">
                <a href="{{ route('visitor.tour-detail') }}" id="v5-back-detail-link" class="btn btn-outline">Kembali ke Detail Tour</a>
                <button type="submit" class="btn btn-gold pay-actions-primary">Lanjut ke Pembayaran</button>
              </div>
            </form>
        </div>
      </section>
    </main>
  @else
    <main class="pay-locked-main" inert aria-hidden="true">
      <section class="daylight-banner" style="padding: 44px 0 38px;">
        <div class="container">
          <h1>Lengkapi Info Peserta</h1>
          <p>Masuk ke akun customer Anda terlebih dahulu untuk melengkapi info peserta paket tour.</p>
        </div>
      </section>

      <section class="section" style="padding-top: 38px;">
        <div class="container">
          <div class="pay-locked-card">
            <p class="pay-locked-message">Halaman info peserta hanya dapat diakses setelah login sebagai customer.</p>
          </div>
        </div>
      </section>
    </main>

    @include('visitor.partials.customer-auth-modal', [
      'portalLoginUrl' => $portalLoginUrl,
      'modalDescription' => 'Silakan login melalui Customer Portal untuk melengkapi info peserta dan melanjutkan pemesanan paket tour Anda.',
    ])
  @endif
@endsection

@push('scripts')
  @if ($canAccessPayment)
    <script>
      (function initV5Participants() {
        const customerProfile = {{ Js::from($customerProfile ?? ['name' => '', 'email' => '', 'phone' => '', 'gender' => '', 'birth_date' => '']) }};
        const genderOptions = {{ Js::from($genderOptions ?? []) }};

        const form = document.getElementById('v5-participants-form');
        const participantsList = document.getElementById('v5-participants-list');
        const participantsSub = document.getElementById('v5-participants-sub');
        const bookerNameInput = document.getElementById('v5-name');
        const bookerEmailInput = document.getElementById('v5-email');
        const bookerPhoneInput = document.getElementById('v5-phone');
        const bookerNoteInput = document.getElementById('v5-note');
        const backDetailLink = document.getElementById('v5-back-detail-link');

        const isEditMode = new URLSearchParams(window.location.search).get('edit') === '1';

        function escapePayHtml(value) {
          return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
        }

        function normalizeEmail(value) {
          return String(value ?? '').trim().toLowerCase();
        }

        function getMyData() {
          const bookerName = bookerNameInput ? bookerNameInput.value.trim() : '';
          const bookerEmail = bookerEmailInput ? bookerEmailInput.value.trim() : '';
          const bookerPhone = bookerPhoneInput ? bookerPhoneInput.value.trim() : '';

          return {
            name: bookerName || String(customerProfile.name || '').trim(),
            email: bookerEmail || String(customerProfile.email || '').trim(),
            phone: bookerPhone || String(customerProfile.phone || '').trim(),
            gender: String(customerProfile.gender || '').trim(),
            birth_date: String(customerProfile.birth_date || '').trim(),
          };
        }

        function buildGenderSelectOptions() {
          const defaultOption = '<option value="" selected>Pilih jenis kelamin</option>';
          const optionItems = Array.isArray(genderOptions)
            ? genderOptions.map(
                (opt) => `<option value="${escapePayHtml(opt.value)}">${escapePayHtml(opt.label)}</option>`
              ).join('')
            : '';

          return defaultOption + optionItems;
        }

        function buildParticipantSubtitle(adults, children) {
          if (adults > 0 && children > 0) {
            return `Lengkapi data untuk ${adults} Dewasa dan ${children} Anak sesuai pesanan Anda.`;
          }
          if (adults > 0) {
            return `Lengkapi data untuk ${adults} Dewasa sesuai pesanan Anda.`;
          }
          return `Lengkapi data untuk ${children} Anak sesuai pesanan Anda.`;
        }

        function createParticipantCardMarkup(slot, index) {
          const isChild = slot.type === 'child';
          const badgeClass = isChild ? 'pay-participant-type--child' : 'pay-participant-type--adult';
          const emailLabel = isChild ? 'Alamat Email (Opsional)' : 'Alamat Email';
          const phoneLabel = isChild ? 'Nomor WhatsApp (Opsional)' : 'Nomor WhatsApp';
          const contactRequiredAttr = isChild ? '' : ' required';

          return `
            <article
              class="pay-participant-card"
              data-participant-card
              data-participant-index="${index}"
              data-participant-type="${slot.type}"
            >
              <div class="pay-participant-head">
                <div class="pay-participant-heading">
                  <div class="pay-participant-meta">
                    <h3 class="pay-participant-title">Peserta ${index + 1}</h3>
                    <span class="pay-participant-type ${badgeClass}">${escapePayHtml(slot.badge)}</span>
                  </div>
                  <p class="pay-participant-hint">Isi data sesuai KTP</p>
                </div>
                <div class="pay-participant-action" data-participant-action>
                  <button type="button" class="pay-use-my-data-btn" data-action="use-my-data">
                    Gunakan data saya
                  </button>
                </div>
              </div>

              <input type="hidden" name="participants[${index}][type]" value="${slot.type}" />

              <div class="pay-form-grid">
                <div class="pay-field full">
                  <label for="v5-participant-${index}-name">Nama Lengkap</label>
                  <input
                    type="text"
                    id="v5-participant-${index}-name"
                    name="participants[${index}][name]"
                    class="v5-input"
                    data-participant-field="name"
                    value=""
                    placeholder="Nama lengkap"
                    required
                  />
                </div>
                <div class="pay-field">
                  <label for="v5-participant-${index}-email">${emailLabel}</label>
                  <input
                    type="email"
                    id="v5-participant-${index}-email"
                    name="participants[${index}][email]"
                    class="v5-input"
                    data-participant-field="email"
                    value=""
                    placeholder="email@contoh.com"${contactRequiredAttr}
                  />
                </div>
                <div class="pay-field">
                  <label for="v5-participant-${index}-phone">${phoneLabel}</label>
                  <input
                    type="tel"
                    id="v5-participant-${index}-phone"
                    name="participants[${index}][phone]"
                    class="v5-input"
                    data-participant-field="phone"
                    value=""
                    placeholder="08xx-xxxx-xxxx"${contactRequiredAttr}
                  />
                </div>
                <div class="pay-field">
                  <label for="v5-participant-${index}-gender">Jenis Kelamin</label>
                  <select
                    id="v5-participant-${index}-gender"
                    name="participants[${index}][gender]"
                    class="v5-select"
                    data-participant-field="gender"
                    required
                  >
                    ${buildGenderSelectOptions()}
                  </select>
                </div>
                <div class="pay-field">
                  <label for="v5-participant-${index}-birth-date">Tanggal Lahir</label>
                  <input
                    type="date"
                    id="v5-participant-${index}-birth-date"
                    name="participants[${index}][birth_date]"
                    class="v5-input"
                    data-participant-field="birth_date"
                    value=""
                    required
                  />
                </div>
              </div>
            </article>
          `;
        }

        function renderParticipants(adults, children) {
          if (!participantsList) {
            return;
          }

          const safeAdults = Math.max(0, Math.min(25, Number.parseInt(adults, 10) || 0));
          const safeChildren = Math.max(0, Math.min(25, Number.parseInt(children, 10) || 0));
          const finalAdults = safeAdults + safeChildren > 0 ? safeAdults : 2;
          const finalChildren = safeAdults + safeChildren > 0 ? safeChildren : 0;

          if (participantsSub) {
            participantsSub.textContent = buildParticipantSubtitle(finalAdults, finalChildren);
          }

          if (finalAdults === 2 && finalChildren === 0) {
            syncUseMyDataButtons();
            return;
          }

          const slots = [];
          for (let i = 1; i <= finalAdults; i += 1) {
            slots.push({ type: 'adult', badge: `Dewasa ${i}` });
          }
          for (let j = 1; j <= finalChildren; j += 1) {
            slots.push({ type: 'child', badge: `Anak ${j}` });
          }

          participantsList.innerHTML = slots
            .map((slot, index) => createParticipantCardMarkup(slot, index))
            .join('');

          syncUseMyDataButtons();
        }

        function syncUseMyDataButtons() {
          if (!participantsList) {
            return;
          }

          const myEmail = normalizeEmail(getMyData().email);
          const myEmails = new Set([myEmail, normalizeEmail(customerProfile.email)].filter(Boolean));
          const cards = Array.from(participantsList.querySelectorAll('[data-participant-card]'));
          let matchedCard = null;

          if (myEmails.size > 0) {
            matchedCard = cards.find((card) => {
              const emailInput = card.querySelector('[data-participant-field="email"]');
              return emailInput && myEmails.has(normalizeEmail(emailInput.value));
            }) || null;
          }

          cards.forEach((card) => {
            const actionSlot = card.querySelector('[data-participant-action]');
            if (!actionSlot) {
              return;
            }

            if (matchedCard === null) {
              if (myEmail === '') {
                actionSlot.innerHTML = '';
                return;
              }

              if (!actionSlot.querySelector('[data-action="use-my-data"]')) {
                actionSlot.innerHTML = '<button type="button" class="pay-use-my-data-btn" data-action="use-my-data">Gunakan data saya</button>';
              }
              return;
            }

            if (card === matchedCard) {
              if (!actionSlot.querySelector('[data-using-my-data-note]')) {
                actionSlot.innerHTML = '<span class="pay-using-my-data-note" data-using-my-data-note>Menggunakan data Anda</span>';
              }
              return;
            }

            actionSlot.innerHTML = '';
          });
        }

        function applyValuesToCard(card, values) {
          const nameInput = card.querySelector('[data-participant-field="name"]');
          const emailInput = card.querySelector('[data-participant-field="email"]');
          const phoneInput = card.querySelector('[data-participant-field="phone"]');
          const genderSelect = card.querySelector('[data-participant-field="gender"]');
          const birthDateInput = card.querySelector('[data-participant-field="birth_date"]');

          if (nameInput) {
            nameInput.value = String(values.name || '');
          }
          if (emailInput) {
            emailInput.value = String(values.email || '');
          }
          if (phoneInput) {
            phoneInput.value = String(values.phone || '');
          }
          if (genderSelect && values.gender) {
            const hasOption = Array.from(genderSelect.options).some((opt) => opt.value === values.gender);
            if (hasOption) {
              genderSelect.value = values.gender;
            }
          }
          if (birthDateInput) {
            birthDateInput.value = String(values.birth_date || '');
          }
        }

        function applyMyDataToCard(card) {
          applyValuesToCard(card, getMyData());
          syncUseMyDataButtons();

          const phoneInput = card.querySelector('[data-participant-field="phone"]');
          const genderSelect = card.querySelector('[data-participant-field="gender"]');
          const birthDateInput = card.querySelector('[data-participant-field="birth_date"]');
          const nameInput = card.querySelector('[data-participant-field="name"]');

          const nextEmptyInput = [phoneInput, genderSelect, birthDateInput, nameInput].find(
            (input) => input && String(input.value || '').trim() === ''
          ) || nameInput;

          if (nextEmptyInput) {
            nextEmptyInput.focus();
          }
        }

        function collectParticipants() {
          if (!participantsList) {
            return [];
          }

          return Array.from(participantsList.querySelectorAll('[data-participant-card]')).map((card, index) => {
            const type = card.dataset.participantType === 'child' ? 'child' : 'adult';
            const badgeEl = card.querySelector('.pay-participant-type');
            const genderSelect = card.querySelector('[data-participant-field="gender"]');
            const selectedGenderOption = genderSelect && genderSelect.selectedIndex >= 0
              ? genderSelect.options[genderSelect.selectedIndex]
              : null;

            return {
              index: index + 1,
              type,
              badge: badgeEl ? badgeEl.textContent.trim() : (type === 'child' ? 'Anak' : 'Dewasa'),
              name: card.querySelector('[data-participant-field="name"]')?.value.trim() || '',
              email: card.querySelector('[data-participant-field="email"]')?.value.trim() || '',
              phone: card.querySelector('[data-participant-field="phone"]')?.value.trim() || '',
              gender: genderSelect ? genderSelect.value : '',
              genderLabel: selectedGenderOption && genderSelect.value !== '' ? selectedGenderOption.textContent.trim() : '',
              birth_date: card.querySelector('[data-participant-field="birth_date"]')?.value || '',
            };
          });
        }

        let savedBooking = null;
        let orderAdults = 2;
        let orderChildren = 0;

        try {
          savedBooking = JSON.parse(sessionStorage.getItem('renasV5Booking') || 'null');
          if (savedBooking) {
            document.getElementById('v5-s-title').textContent = savedBooking.title;
            document.getElementById('v5-s-date').textContent = savedBooking.date;
            document.getElementById('v5-s-air').textContent = savedBooking.airline;
            document.getElementById('v5-s-dur').textContent = savedBooking.duration;
            document.getElementById('v5-s-pax').textContent = `${savedBooking.adults} Dewasa, ${savedBooking.children} Anak`;
            document.getElementById('v5-s-total').textContent = formatIDR(savedBooking.total);
            orderAdults = savedBooking.adults;
            orderChildren = savedBooking.children;

            const summaryImage = document.getElementById('v5-s-image');
            if (summaryImage && savedBooking.imageUrl) {
              summaryImage.src = savedBooking.imageUrl;
              summaryImage.alt = savedBooking.title || 'Paket Tour';
            }

            if (backDetailLink && savedBooking.detailUrl) {
              backDetailLink.href = savedBooking.detailUrl;
            }
          }
        } catch (e) {}

        renderParticipants(orderAdults, orderChildren);

        if (isEditMode && savedBooking) {
          if (savedBooking.booker) {
            if (bookerNameInput && savedBooking.booker.name) {
              bookerNameInput.value = savedBooking.booker.name;
            }
            if (bookerEmailInput && savedBooking.booker.email) {
              bookerEmailInput.value = savedBooking.booker.email;
            }
            if (bookerPhoneInput && savedBooking.booker.phone) {
              bookerPhoneInput.value = savedBooking.booker.phone;
            }
            if (bookerNoteInput && savedBooking.booker.note) {
              bookerNoteInput.value = savedBooking.booker.note;
            }
          }

          if (Array.isArray(savedBooking.participants) && participantsList) {
            const cards = Array.from(participantsList.querySelectorAll('[data-participant-card]'));
            savedBooking.participants.forEach((participantData, index) => {
              if (cards[index]) {
                applyValuesToCard(cards[index], participantData);
              }
            });
          }

          syncUseMyDataButtons();
        }

        if (participantsList) {
          participantsList.addEventListener('click', (event) => {
            const useMyDataBtn = event.target.closest('[data-action="use-my-data"]');
            if (!useMyDataBtn) {
              return;
            }

            const card = useMyDataBtn.closest('[data-participant-card]');
            if (card) {
              applyMyDataToCard(card);
            }
          });

          participantsList.addEventListener('input', (event) => {
            if (event.target.matches('[data-participant-field="email"]')) {
              syncUseMyDataButtons();
            }
          });

          participantsList.addEventListener('change', (event) => {
            if (event.target.matches('[data-participant-field="email"]')) {
              syncUseMyDataButtons();
            }
          });
        }

        if (bookerEmailInput) {
          bookerEmailInput.addEventListener('input', syncUseMyDataButtons);
          bookerEmailInput.addEventListener('change', syncUseMyDataButtons);
        }

        if (form) {
          form.addEventListener('submit', (event) => {
            event.preventDefault();

            const baseBooking = savedBooking && typeof savedBooking === 'object'
              ? savedBooking
              : {
                  title: document.getElementById('v5-s-title')?.textContent.trim() || 'Singapore Iconic Discovery 4H3M',
                  date: document.getElementById('v5-s-date')?.textContent.trim() || '18 - 21 Desember 2026',
                  airline: document.getElementById('v5-s-air')?.textContent.trim() || 'Singapore Airlines',
                  duration: document.getElementById('v5-s-dur')?.textContent.trim() || '4 Hari 3 Malam',
                  adults: orderAdults,
                  children: orderChildren,
                  total: 17800000,
                };

            const nextBooking = Object.assign({}, baseBooking, {
              booker: {
                name: bookerNameInput ? bookerNameInput.value.trim() : '',
                email: bookerEmailInput ? bookerEmailInput.value.trim() : '',
                phone: bookerPhoneInput ? bookerPhoneInput.value.trim() : '',
                note: bookerNoteInput ? bookerNoteInput.value.trim() : '',
              },
              participants: collectParticipants(),
            });

            try {
              sessionStorage.setItem('renasV5Booking', JSON.stringify(nextBooking));
            } catch (e) {}

            window.location.href = window.RENAS_ROUTES.payment;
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
