@php
  $seo = $seo ?? \App\Support\Seo::page(request()->route()?->getName() ?? 'home');
  $jsonLd = json_encode(
      $seo['json_ld'],
      JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
  );
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>{{ $seo['title'] }}</title>
  <meta name="description" content="{{ $seo['description'] }}">
  <meta name="robots" content="{{ $seo['robots'] }}">
  <link rel="canonical" href="{{ $seo['canonical'] }}">

  <meta property="og:locale" content="{{ $seo['locale'] }}">
  <meta property="og:type" content="{{ $seo['type'] }}">
  <meta property="og:site_name" content="{{ $seo['site_name'] }}">
  <meta property="og:title" content="{{ $seo['title'] }}">
  <meta property="og:description" content="{{ $seo['description'] }}">
  <meta property="og:url" content="{{ $seo['canonical'] }}">
  <meta property="og:image" content="{{ $seo['image'] }}">
  <meta property="og:image:type" content="image/png">
  <meta property="og:image:width" content="{{ $seo['image_width'] }}">
  <meta property="og:image:height" content="{{ $seo['image_height'] }}">
  <meta property="og:image:alt" content="{{ $seo['image_alt'] }}">

  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="{{ $seo['title'] }}">
  <meta name="twitter:description" content="{{ $seo['description'] }}">
  <meta name="twitter:image" content="{{ $seo['image'] }}">
  <meta name="twitter:image:alt" content="{{ $seo['image_alt'] }}">

  <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
  <link rel="icon" href="{{ asset('images/hipmi.webp') }}" type="image/webp">
  <link rel="preload" href="{{ asset('fonts/plus-jakarta-sans-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
  <link rel="preload" href="{{ asset('images/hipmi.webp') }}" as="image" type="image/webp">

  <link rel="stylesheet" href="{{ asset('css/hipmi.css') }}?v={{ filemtime(public_path('css/hipmi.css')) }}">
  <script type="application/ld+json">{!! $jsonLd !!}</script>

  @livewireStyles
  @stack('styles')
</head>

<body>

  <x-site-header />

  <main>
    {{ $slot }}
  </main>

  <x-site-footer />

  {{-- Dialog global: dipakai lightbox galeri, detail informasi, dan profil --}}
  <dialog id="dlg"></dialog>
  <dialog id="adlg"></dialog>

  <livewire:chat-widget />

  @livewireScripts
  <script src="{{ asset('js/hipmi.js') }}?v={{ filemtime(public_path('js/hipmi.js')) }}" defer></script>
  @stack('scripts')
</body>

</html>
