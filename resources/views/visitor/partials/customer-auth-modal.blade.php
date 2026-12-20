<div
  class="modal-bg open pay-auth-modal"
  id="v5-pay-auth-modal"
  role="alertdialog"
  aria-modal="true"
  aria-labelledby="v5-pay-auth-title"
  aria-describedby="v5-pay-auth-desc"
  data-closable="false"
>
  <div class="modal-card pay-auth-card">
    <div class="pay-auth-accent" aria-hidden="true"></div>
    <div class="modal-body pay-auth-body">
      <div class="pay-auth-icon" aria-hidden="true">
        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <rect x="4" y="11" width="16" height="10" rx="2"></rect>
          <path d="M8 11V7a4 4 0 0 1 8 0v4"></path>
        </svg>
      </div>
      <h2 id="v5-pay-auth-title" class="pay-auth-title">Anda harus login dulu</h2>
      <p id="v5-pay-auth-desc" class="pay-auth-desc">
        {{ $modalDescription }}
      </p>
      <a href="{{ $portalLoginUrl }}" id="v5-pay-auth-login-btn" class="btn btn-gold pay-auth-btn">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
          <polyline points="10 17 15 12 10 7"></polyline>
          <line x1="15" y1="12" x2="3" y2="12"></line>
        </svg>
        Login ke Customer Portal
      </a>
    </div>
  </div>
</div>
