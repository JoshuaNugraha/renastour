<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>@yield('title', 'Renas Tour — Gateway to Memorable Asia Journeys')</title>
  <link rel="icon" type="image/jpeg" href="{{ asset('assets/logo.jpg') }}" />
  <link rel="shortcut icon" href="{{ asset('favicon.ico') }}" />
  <link rel="apple-touch-icon" href="{{ asset('assets/logo.jpg') }}" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Sora:wght@600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="{{ asset('css/style.css') }}" />
</head>
<body data-page="@yield('page', 'home')">
  <header id="site-header"></header>

  @yield('content')

  <footer id="site-footer"></footer>

  <script>
    window.RENAS_ROUTES = {
      home: @json(route('visitor.home')),
      tours: @json(route('visitor.tours')),
      tourDetail: @json(route('visitor.tour-detail')),
      payment: @json(route('visitor.payment')),
      gallery: @json(route('visitor.gallery')),
      companyProfile: @json(route('visitor.company-profile')),
      logo: @json(asset('assets/logo.jpg'))
    };
  </script>
  <script src="{{ asset('js/data.js') }}"></script>
  <script src="{{ asset('js/layout.js') }}"></script>
  @stack('scripts')
</body>
</html>
