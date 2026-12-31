<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>{{ $title ?? 'Masuk Panel Admin — HIPMI PT PalComTech' }}</title>

  {{-- Tandai tab ini agar sesi login yang baru dibuat dikenali sebagai tab yang sah. --}}
  <script>
    try {
      if (!sessionStorage.getItem('hipmi_admin_tab')) {
        sessionStorage.setItem('hipmi_admin_tab', (window.crypto && crypto.randomUUID)
          ? crypto.randomUUID()
          : String(Date.now()) + '-' + Math.random().toString(36).slice(2));
      }
    } catch (e) {}
  </script>

  <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
  <link rel="icon" href="{{ asset('images/hipmi.webp') }}" type="image/webp">
  <link rel="preload" href="{{ asset('fonts/plus-jakarta-sans-latin.woff2') }}" as="font" type="font/woff2" crossorigin>

  <link rel="stylesheet" href="{{ asset('css/hipmi.css') }}?v={{ filemtime(public_path('css/hipmi.css')) }}">

  @livewireStyles
  @stack('styles')
</head>

<body class="is-admin">

  <section class="pg on" id="p-admin">
    <div class="adm-shell">
      <div class="adm-main">
        <div class="adm-work">
          {{ $slot }}
        </div>
      </div>
    </div>
  </section>

  @livewireScripts
  <script src="{{ asset('js/hipmi.js') }}?v={{ filemtime(public_path('js/hipmi.js')) }}" defer></script>
  @stack('scripts')
</body>

</html>
