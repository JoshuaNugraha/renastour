<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  @if (isset($seoModel))
    {!! seo($seoModel) !!}
  @elseif (isset($seoData))
    {!! seo($seoData) !!}
  @else
    <title>@yield('title', 'Renas Tour — Gateway to Memorable Asia Journeys')</title>
  @endif
  @if (isset($seoImageAlt) && filled($seoImageAlt))
    <meta property="og:image:alt" content="{{ $seoImageAlt }}" />
    <meta name="twitter:image:alt" content="{{ $seoImageAlt }}" />
  @endif
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Sora:wght@600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="{{ asset('css/style.css') }}" />
</head>
<body data-page="@yield('page', 'home')">
  <header id="site-header"></header>

  @yield('content')

  @php
    $footerNav = $footerPayload['navigation'];
    $footerDestinations = $footerPayload['destinations'];
    $footerContact = $footerPayload['contact'];
    $footerPayment = $footerPayload['payment'];
    $footerBottom = $footerPayload['bottom'];
  @endphp

  <footer id="site-footer" class="v5-footer">
    <div class="container">
      <div class="v5-footer-grid">
        <div>
          <img src="{{ asset('assets/logo.jpg') }}" alt="Logo Renas Tour" />
          <p style="font-size: 0.91rem; color: rgba(255,255,255,0.72); max-width: 300px;">
            {{ $siteSettingPayload['about_us'] }}
          </p>
        </div>

        <div>
          @if ($footerNav['items'] !== [])
            <h4>{{ $footerNav['title'] }}</h4>
            <ul>
              @foreach ($footerNav['items'] as $navLink)
                <li>
                  <a
                    href="{{ $navLink['url'] }}"
                    @if ($navLink['is_external']) target="_blank" rel="noopener" @endif
                  >{{ $navLink['label'] }}</a>
                </li>
              @endforeach
            </ul>
          @endif
        </div>

        <div>
          @if ($footerDestinations['items'] !== [])
            <h4>{{ $footerDestinations['title'] }}</h4>
            <ul>
              @foreach ($footerDestinations['items'] as $destinationLink)
                <li>
                  <a
                    href="{{ $destinationLink['url'] }}"
                    @if ($destinationLink['is_external']) target="_blank" rel="noopener" @endif
                  >{{ $destinationLink['label'] }}</a>
                </li>
              @endforeach
            </ul>
          @endif
        </div>

        <div>
          <h4>{{ $footerContact['title'] }}</h4>
          <ul>
            <li>
              @if ($siteSettingPayload['maps'] !== null)
                <a href="{{ $siteSettingPayload['maps'] }}" target="_blank" rel="noopener">{{ $siteSettingPayload['address'] }}</a>
              @else
                {{ $siteSettingPayload['address'] }}
              @endif
            </li>
            <li>{{ $siteSettingPayload['whatsapp'] }} (WhatsApp)</li>
            @if ($siteSettingPayload['phone'] !== null)
              <li>{{ $siteSettingPayload['phone'] }}</li>
            @endif
            <li>{{ $siteSettingPayload['email'] }}</li>
            @if ($footerContact['operating_hours'] !== null)
              <li>{{ $footerContact['operating_hours'] }}</li>
            @endif
          </ul>
        </div>
      </div>

      @if ($footerPayment['methods'] !== [])
        <div class="v5-pay-strip">
          @if ($footerPayment['label'] !== null)
            <span>{{ $footerPayment['label'] }}</span>
          @endif
          <div class="v5-banks">
            @foreach ($footerPayment['methods'] as $paymentMethod)
              <span>{{ $paymentMethod }}</span>
            @endforeach
          </div>
        </div>
      @endif

      <div class="v5-footer-bot">
        <span>{{ $footerBottom['copyright_text'] }}</span>
        @if ($footerBottom['tagline'] !== null)
          <span>{{ $footerBottom['tagline'] }}</span>
        @endif
      </div>
    </div>
  </footer>

  <script>
    window.RENAS_ROUTES = {
      home: @json(route('visitor.home')),
      tours: @json(route('visitor.tours')),
      tourDetail: @json(route('visitor.tour-detail')),
      participants: @json(route('visitor.participants')),
      payment: @json(route('visitor.payment')),
      paymentStore: @json(route('visitor.payment.store')),
      paymentStatusTemplate: @json(route('visitor.payment.show', ['id' => '__ORDER_ID__'])),
      gallery: @json(route('visitor.gallery')),
      companyProfile: @json(route('visitor.company-profile')),
      portalLogin: @json(route('filament.customer.auth.login')),
      logo: @json(asset('assets/logo.jpg'))
    };
    window.RENAS_SETTINGS = @json($siteSettingPayload ?? []);
    window.RENAS_AUTH = @json($visitorAuthPayload ?? ['is_customer_authenticated' => false]);
  </script>
  <script src="{{ asset('js/data.js') }}"></script>
  <script src="{{ asset('js/layout.js') }}?v={{ filemtime(public_path('js/layout.js')) }}"></script>
  @stack('scripts')
</body>
</html>
