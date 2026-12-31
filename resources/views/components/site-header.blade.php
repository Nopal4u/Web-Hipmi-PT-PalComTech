@php
  $menu = [
      'home'        => 'Beranda',
      'about'       => 'Tentang',
      'divisions'   => 'Bidang',
      'team'        => 'Struktur',
      'programs'    => 'Program Kerja',
      'information' => 'Informasi',
      'gallery'     => 'Galeri',
      'businesses'  => 'Bisnis & UMKM',
      'join'        => 'Bergabung',
  ];
@endphp

<header>
  <div class="w nav">
    <a class="logo" href="{{ route('home') }}" wire:navigate>
      <img src="{{ asset('images/hipmi.webp') }}" alt="Logo HIPMI PT" width="399" height="400">HIPMI PT
    </a>

    <nav class="links" id="nv" aria-label="Navigasi utama">
      <span id="pill"></span>
      @foreach ($menu as $route => $label)
        <a href="{{ route($route) }}"
           data-k="{{ $route }}"
           class="{{ request()->routeIs($route) ? 'on' : '' }}"
           wire:navigate>{{ $label }}</a>
      @endforeach
    </nav>

    <button id="menu" aria-label="Buka menu" aria-controls="dr" aria-expanded="false">
      <span></span><span></span><span></span>
    </button>
  </div>
</header>

<div class="drawer-ovl" id="dr-ovl" aria-hidden="true"></div>

<div class="drawer" id="dr" aria-label="Menu navigasi mobile">
  <div class="dr-head">
    <span>Menu</span>
    <button class="dr-close" id="dr-close" type="button" aria-label="Tutup menu">&times;</button>
  </div>
  @foreach ($menu as $route => $label)
    <a href="{{ route($route) }}"
       data-k="{{ $route }}"
       class="{{ request()->routeIs($route) ? 'on' : '' }}"
       style="--i:{{ $loop->index }}"
       wire:navigate>{{ $label }}</a>
  @endforeach
</div>
