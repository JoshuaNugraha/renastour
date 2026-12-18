<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
  <title>Coming Soon — Renas Tour</title>
  <link rel="icon" type="image/jpeg" href="{{ asset('assets/logo.jpg') }}" />
  <link rel="shortcut icon" href="{{ asset('favicon.ico') }}" />
  <link rel="apple-touch-icon" href="{{ asset('assets/logo.jpg') }}" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700&family=Sora:wght@700;800&display=swap" rel="stylesheet" />
  <style>
    :root {
      --royal: #2B4CB3;
      --royal-deep: #17307F;
      --night: #0C1B55;
      --white: #FFFFFF;
      --sun: #FFC94D;
    }

    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    html, body { height: 100%; overflow: hidden; }

    body {
      height: 100vh;
      height: 100dvh;
      font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
      color: var(--white);
      background:
        radial-gradient(900px 600px at 80% -10%, #4B6FE0 0%, transparent 60%),
        radial-gradient(800px 500px at 0% 100%, #1F3A9A 0%, transparent 65%),
        linear-gradient(170deg, var(--royal) 0%, var(--royal-deep) 55%, var(--night) 100%);
      -webkit-font-smoothing: antialiased;
    }

    .sky { position: fixed; inset: 0; pointer-events: none; overflow: hidden; }

    .sky::before {
      content: '';
      position: absolute; inset: 0;
      background-image: radial-gradient(rgba(255,255,255,.15) 1px, transparent 1.4px);
      background-size: 32px 32px;
      -webkit-mask-image: radial-gradient(ellipse at 50% 45%, #000 0%, transparent 70%);
      mask-image: radial-gradient(ellipse at 50% 45%, #000 0%, transparent 70%);
    }

    .sky svg { position: absolute; inset: 0; width: 100%; height: 100%; }

    .route {
      fill: none;
      stroke: rgba(255,255,255,.42);
      stroke-width: 2.2;
      stroke-dasharray: 3 12;
      stroke-linecap: round;
      animation: dash 1.9s linear infinite;
    }
    .route--soft {
      stroke: rgba(255,255,255,.26);
      stroke-width: 1.7;
      stroke-dasharray: 2 14;
      animation-duration: 2.3s;
    }
    .route--faint {
      stroke: rgba(255,201,77,.22);
      stroke-width: 1.5;
      stroke-dasharray: 2 16;
      animation-duration: 1.7s;
    }
    .plane-group {
      filter: drop-shadow(0 6px 10px rgba(6, 14, 60, .42));
    }
    @keyframes dash { to { stroke-dashoffset: -60; } }

    .stage {
      position: relative;
      z-index: 1;
      height: 100%;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: clamp(14px, 3.4dvh, 30px);
      padding: max(16px, env(safe-area-inset-top)) 22px max(16px, env(safe-area-inset-bottom));
      text-align: center;
    }

    .logo {
      width: min(82vw, 44dvh * 1.4, 540px);
      aspect-ratio: 1024 / 731;
      border-radius: clamp(14px, 2.6vw, 26px);
      overflow: hidden;
      background: var(--white);
      box-shadow: 0 24px 60px rgba(6, 14, 60, .55), 0 0 0 6px rgba(255,255,255,.16);
      animation: float 6s ease-in-out infinite;
      flex-shrink: 0;
    }
    .logo img { width: 100%; height: 100%; object-fit: cover; display: block; }
    @keyframes float { 50% { transform: translateY(-8px); } }

    .info {
      display: flex; flex-direction: column; align-items: center;
      gap: clamp(8px, 1.8dvh, 16px);
    }

    .pill {
      display: inline-flex; align-items: center; gap: 8px;
      padding: 6px 14px;
      border-radius: 999px;
      background: rgba(255,255,255,.12);
      border: 1px solid rgba(255,255,255,.28);
      font-size: clamp(.68rem, 1.5dvh, .78rem);
      font-weight: 700; letter-spacing: .16em; text-transform: uppercase;
      color: rgba(255,255,255,.94);
    }
    .pill i {
      width: 8px; height: 8px; border-radius: 50%;
      background: var(--sun);
      animation: pulse 1.8s infinite;
    }
    @keyframes pulse {
      0% { box-shadow: 0 0 0 0 rgba(255,201,77,.75); }
      70%, 100% { box-shadow: 0 0 0 10px rgba(255,201,77,0); }
    }

    h1.coming-soon {
      position: relative;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      max-width: calc(100vw - 36px);
      font-family: 'Sora', system-ui, sans-serif;
      font-weight: 800;
      font-size: clamp(1.45rem, min(7.4vw, 8dvh), 4.8rem);
      line-height: 1;
      letter-spacing: .06em;
      text-transform: uppercase;
      white-space: nowrap;
      color: var(--night);
      padding: clamp(11px, 2dvh, 20px) clamp(16px, 4.5vw, 48px);
      border-radius: clamp(14px, 2.2vw, 22px);
      background: linear-gradient(135deg, #FFE07D 0%, #FFC94D 45%, #FFB01F 100%);
      border: 2px solid rgba(255, 255, 255, .72);
      box-shadow:
        0 0 0 6px rgba(255, 201, 77, .22),
        0 0 46px rgba(255, 201, 77, .48),
        0 18px 40px rgba(6, 14, 60, .52),
        inset 0 2px 0 rgba(255, 255, 255, .65);
      text-shadow: 0 1px 0 rgba(255, 255, 255, .45);
      overflow: hidden;
      transform: rotate(-1.2deg);
      animation: badgeGlow 3.2s ease-in-out infinite;
      margin: clamp(2px, .6dvh, 6px) 0;
    }

    h1.coming-soon::after {
      content: '';
      position: absolute;
      inset: -40% auto -40% -65%;
      width: 48%;
      background: linear-gradient(90deg, transparent, rgba(255, 255, 255, .62), transparent);
      transform: skewX(-22deg);
      animation: shine 3.4s ease-in-out infinite;
      pointer-events: none;
    }

    @keyframes badgeGlow {
      0%, 100% {
        box-shadow:
          0 0 0 6px rgba(255, 201, 77, .20),
          0 0 38px rgba(255, 201, 77, .40),
          0 18px 40px rgba(6, 14, 60, .52),
          inset 0 2px 0 rgba(255, 255, 255, .65);
      }
      50% {
        box-shadow:
          0 0 0 10px rgba(255, 201, 77, .30),
          0 0 64px rgba(255, 201, 77, .68),
          0 22px 46px rgba(6, 14, 60, .58),
          inset 0 2px 0 rgba(255, 255, 255, .75);
      }
    }

    @keyframes shine {
      0%, 20% { left: -65%; }
      55%, 100% { left: 130%; }
    }

    p.sub {
      font-size: clamp(.9rem, 2.1dvh, 1.05rem);
      line-height: 1.55;
      color: rgba(255,255,255,.8);
      max-width: 440px;
    }

    .copy { font-size: .74rem; color: rgba(255,255,255,.58); margin-top: clamp(4px, 1.2dvh, 10px); }

    @media (max-height: 520px) and (orientation: landscape) {
      .stage { flex-direction: row; gap: 28px; text-align: left; }
      .logo { width: min(38vw, 66dvh * 1.4); }
      .info { align-items: flex-start; gap: 12px; }
      h1.coming-soon { font-size: clamp(1.35rem, min(4.2vw, 10.5dvh), 2.8rem); padding: 10px 22px; }
      p.sub { display: none; }
      .copy { display: none; }
    }

    @media (prefers-reduced-motion: reduce) {
      *, *::before, *::after { animation: none !important; transition: none !important; }
      .plane-group { display: none; }
    }
  </style>
</head>
<body>
  <div class="sky" aria-hidden="true">
    <svg viewBox="0 0 1440 900" preserveAspectRatio="xMidYMid slice">
      <defs>
        <linearGradient id="trailWhite" gradientUnits="userSpaceOnUse" x1="-68" y1="0" x2="-19" y2="0">
          <stop offset="0%" stop-color="#FFFFFF" stop-opacity="0" />
          <stop offset="100%" stop-color="#FFFFFF" stop-opacity=".75" />
        </linearGradient>
        <linearGradient id="trailGold" gradientUnits="userSpaceOnUse" x1="-64" y1="0" x2="-19" y2="0">
          <stop offset="0%" stop-color="#FFE07D" stop-opacity="0" />
          <stop offset="100%" stop-color="#FFE07D" stop-opacity=".85" />
        </linearGradient>
        <g id="planeWhite">
          <line x1="-68" y1="0" x2="-19" y2="0" stroke="url(#trailWhite)" stroke-width="2.4" stroke-linecap="round" />
          <path fill="#FFFFFF" d="M22 0 C22 -2 19 -3.2 14 -3.2 L4 -3.2 L-5 -18 L-9 -18 L-4.5 -3.2 L-14 -3.2 L-18 -9 L-21 -9 L-18.8 0 L-21 9 L-18 9 L-14 3.2 L-4.5 3.2 L-9 18 L-5 18 L4 3.2 L14 3.2 C19 3.2 22 2 22 0 Z" />
        </g>
        <g id="planeGold">
          <line x1="-64" y1="0" x2="-19" y2="0" stroke="url(#trailGold)" stroke-width="2.4" stroke-linecap="round" />
          <path fill="#FFE07D" d="M22 0 C22 -2 19 -3.2 14 -3.2 L4 -3.2 L-5 -18 L-9 -18 L-4.5 -3.2 L-14 -3.2 L-18 -9 L-21 -9 L-18.8 0 L-21 9 L-18 9 L-14 3.2 L-4.5 3.2 L-9 18 L-5 18 L4 3.2 L14 3.2 C19 3.2 22 2 22 0 Z" />
        </g>
      </defs>

      <path id="flightPath1" class="route" d="M -80 780 C 260 660, 520 800, 760 560 S 1180 120, 1520 190" />
      <path id="flightPath2" class="route" d="M -80 220 C 320 40, 680 190, 1020 90 S 1340 160, 1520 80" />
      <path id="flightPath3" class="route route--soft" d="M 1520 260 C 1180 340, 960 100, 680 200 S 260 620, -80 560" />
      <path id="flightPath4" class="route route--soft" d="M 1520 740 C 1140 870, 820 710, 500 810 S 180 700, -80 820" />
      <path id="flightPath5" class="route route--faint" d="M -80 460 C 340 310, 620 490, 980 310 S 1300 40, 1520 120" />

      <g class="plane-group">
        <use href="#planeWhite" transform="scale(1.08)" />
        <animateMotion dur="6.8s" begin="0s" repeatCount="indefinite" rotate="auto"><mpath href="#flightPath1" /></animateMotion>
      </g>
      <g class="plane-group">
        <use href="#planeGold" transform="scale(.78)" />
        <animateMotion dur="6.8s" begin="-3.4s" repeatCount="indefinite" rotate="auto"><mpath href="#flightPath1" /></animateMotion>
      </g>

      <g class="plane-group">
        <use href="#planeWhite" transform="scale(.86)" />
        <animateMotion dur="5.6s" begin="-1.1s" repeatCount="indefinite" rotate="auto"><mpath href="#flightPath2" /></animateMotion>
      </g>
      <g class="plane-group" opacity=".82">
        <use href="#planeWhite" transform="scale(.62)" />
        <animateMotion dur="5.6s" begin="-3.9s" repeatCount="indefinite" rotate="auto"><mpath href="#flightPath2" /></animateMotion>
      </g>

      <g class="plane-group">
        <use href="#planeGold" transform="scale(.95)" />
        <animateMotion dur="7.2s" begin="-2.2s" repeatCount="indefinite" rotate="auto"><mpath href="#flightPath3" /></animateMotion>
      </g>
      <g class="plane-group">
        <use href="#planeWhite" transform="scale(.68)" />
        <animateMotion dur="7.2s" begin="-5.8s" repeatCount="indefinite" rotate="auto"><mpath href="#flightPath3" /></animateMotion>
      </g>

      <g class="plane-group">
        <use href="#planeWhite" transform="scale(.92)" />
        <animateMotion dur="6.2s" begin="-0.6s" repeatCount="indefinite" rotate="auto"><mpath href="#flightPath4" /></animateMotion>
      </g>
      <g class="plane-group" opacity=".85">
        <use href="#planeGold" transform="scale(.66)" />
        <animateMotion dur="6.2s" begin="-3.7s" repeatCount="indefinite" rotate="auto"><mpath href="#flightPath4" /></animateMotion>
      </g>

      <g class="plane-group" opacity=".76">
        <use href="#planeWhite" transform="scale(.72)" />
        <animateMotion dur="5.0s" begin="-2.7s" repeatCount="indefinite" rotate="auto"><mpath href="#flightPath5" /></animateMotion>
      </g>
    </svg>
  </div>

  <main class="stage">
    <div class="logo">
      <img src="{{ asset('assets/logo.jpg') }}" alt="Logo Renas Tour" />
    </div>

    <div class="info">
      <div class="pill"><i aria-hidden="true"></i>Segera Lepas Landas</div>
      <h1 class="coming-soon">Coming Soon</h1>
      <p class="sub">Website Renas Tour sedang disiapkan. Beragam destinasi impian menanti perjalanan Anda.</p>

      <div class="copy">&copy; 2026 Renas Tour</div>
    </div>
  </main>
</body>
</html>
