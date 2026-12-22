<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Sora:wght@600;700;800&display=swap" rel="stylesheet" />

<style>
    :root {
        --rt-pearl: #F4F1EA;
        --rt-sky-mist: #E9F0F6;
        --rt-sand-glow: #F7ECDA;
        --rt-surface: #FDFCFA;
        --rt-white: #FFFFFF;
        --rt-azure: #1E64A8;
        --rt-azure-light: #2D7CC7;
        --rt-twilight: #173558;
        --rt-gold: #E59B23;
        --rt-gold-hover: #D08814;
        --rt-gold-soft: #FDF3DF;
        --rt-ink: #1A2B42;
        --rt-ink-muted: #5A6B82;
        --rt-border: rgba(23, 53, 88, 0.11);
        --rt-shadow-sm: 0 6px 20px rgba(23, 53, 88, 0.06);
        --rt-shadow-lg: 0 22px 54px rgba(23, 53, 88, 0.14);
        --rt-font-display: 'Sora', -apple-system, BlinkMacSystemFont, sans-serif;
        --rt-font-sans: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
    }

    body.fi-body {
        font-family: var(--rt-font-sans);
        background-color: var(--rt-pearl) !important;
        color: var(--rt-ink);
    }

    /* Brand lockup matching visitor navbar */
    .rt-portal-brand {
        display: inline-flex;
        align-items: center;
        gap: 12px;
        text-align: left;
    }

    .rt-portal-brand-logo {
        height: 44px;
        width: auto;
        border-radius: 10px;
        box-shadow: 0 4px 12px rgba(23, 53, 88, 0.10);
    }

    .rt-portal-brand-text {
        display: flex;
        flex-direction: column;
        line-height: 1.15;
    }

    .rt-portal-brand-name {
        font-family: var(--rt-font-display);
        font-weight: 700;
        font-size: 1.18rem;
        color: var(--rt-twilight);
        letter-spacing: -0.01em;
    }

    .rt-portal-brand-sub {
        font-family: var(--rt-font-sans);
        font-size: 0.72rem;
        font-weight: 600;
        color: var(--rt-gold-hover);
        letter-spacing: 0.06em;
        text-transform: uppercase;
        margin-top: 2px;
    }

    /* Top accent bar matching .v5-accent-line */
    .rt-portal-accent-line {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        z-index: 60;
        background: linear-gradient(90deg, var(--rt-azure) 0%, var(--rt-gold) 55%, var(--rt-azure-light) 100%);
    }

    /* Sunlit login canvas matching visitor home & hero */
    .fi-simple-layout {
        min-height: 100vh;
        background:
            radial-gradient(circle at 12% 16%, rgba(45, 124, 199, 0.14) 0%, transparent 44%),
            radial-gradient(circle at 88% 82%, rgba(229, 155, 35, 0.18) 0%, transparent 46%),
            linear-gradient(155deg, var(--rt-sky-mist) 0%, var(--rt-pearl) 52%, var(--rt-sand-glow) 100%) !important;
    }

    .fi-simple-main-ctn {
        padding-top: 2.5rem;
        padding-bottom: 2.5rem;
    }

    /* Card container matching visitor cards */
    .fi-simple-main {
        background: var(--rt-surface) !important;
        border: 1px solid var(--rt-border) !important;
        border-radius: 26px !important;
        box-shadow: var(--rt-shadow-lg) !important;
        padding: 2.5rem 2.25rem !important;
        position: relative;
        overflow: hidden;
    }

    .fi-simple-main::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, var(--rt-azure) 0%, var(--rt-gold) 55%, var(--rt-azure-light) 100%);
    }

    .fi-simple-header {
        align-items: center;
    }

    .fi-simple-header-heading {
        font-family: var(--rt-font-display) !important;
        font-weight: 700 !important;
        color: var(--rt-twilight) !important;
        letter-spacing: -0.02em;
    }

    .fi-simple-header-subheading {
        color: var(--rt-ink-muted) !important;
    }

    /* Form labels and inputs */
    .fi-simple-main .fi-fo-field-label-content {
        color: var(--rt-twilight);
        font-weight: 600;
    }

    .fi-simple-main .fi-input-wrp {
        background-color: var(--rt-white) !important;
        border-radius: 14px !important;
        box-shadow: 0 1px 2px rgba(23, 53, 88, 0.04) !important;
        border: 1px solid rgba(23, 53, 88, 0.14) !important;
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }

    .fi-simple-main .fi-input-wrp:focus-within {
        border-color: var(--rt-azure) !important;
        box-shadow: 0 0 0 3px rgba(30, 100, 168, 0.14) !important;
    }

    /* Primary submit button matching .btn-gold */
    .fi-simple-main .fi-btn.fi-color-primary,
    .fi-simple-main button[type="submit"].fi-btn {
        background: linear-gradient(135deg, var(--rt-gold) 0%, #F1B23E 100%) !important;
        color: var(--rt-twilight) !important;
        font-family: var(--rt-font-display) !important;
        font-weight: 700 !important;
        border-radius: 999px !important;
        padding-top: 0.78rem !important;
        padding-bottom: 0.78rem !important;
        border: none !important;
        box-shadow: 0 8px 20px rgba(229, 155, 35, 0.30) !important;
        transition: transform 0.22s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.22s ease !important;
    }

    .fi-simple-main .fi-btn.fi-color-primary:hover,
    .fi-simple-main button[type="submit"].fi-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 26px rgba(229, 155, 35, 0.42) !important;
    }

    /* Footer back-to-home link inside login card */
    .rt-portal-login-footer {
        margin-top: 1.5rem;
        padding-top: 1.25rem;
        border-top: 1px solid var(--rt-border);
        text-align: center;
    }

    .rt-portal-back-link {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.875rem;
        font-weight: 600;
        color: var(--rt-azure);
        transition: color 0.2s ease;
    }

    .rt-portal-back-link:hover {
        color: var(--rt-twilight);
    }

    /* Authenticated customer topbar and sidebar polish */
    .fi-topbar {
        background: rgba(253, 252, 250, 0.94) !important;
        backdrop-filter: blur(16px);
        border-bottom: 1px solid var(--rt-border) !important;
        box-shadow: var(--rt-shadow-sm) !important;
    }

    .fi-panel-customer .fi-sidebar {
        background: var(--rt-surface) !important;
        border-inline-end: 1px solid var(--rt-border);
    }

@include('filament.partials.change-password-widget-styles')
</style>
