@php
  $crumbs = [
      'admin.overview'      => 'Ringkasan',
      'admin.businesses'    => 'Katalog Bisnis UMKM',
      'admin.submissions'   => 'Inbox Pengajuan UMKM',
      'admin.gallery'       => 'Galeri Kegiatan',
      'admin.programs'      => 'Program Kerja',
      'admin.info'          => 'Informasi & Oprec',
      'admin.team'          => 'Struktur Pengurus',
      'admin.registrations' => 'Inbox Pendaftaran',
      'admin.tickets'       => 'Tiket Bug',
      'admin.settings'      => 'Cadangan Data',
      'admin.accounts'      => 'Manajemen Akun Admin',
      'admin.audit'         => 'Audit Activity Log',
      'admin.password'      => 'Ganti Kata Sandi',
  ];
  $crumb = $crumb ?? ($crumbs[request()->route()?->getName()] ?? 'Ringkasan');
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>{{ $title ?? 'Panel Admin — HIPMI PT PalComTech' }}</title>

  {{-- Pastikan tab admin masih bagian dari sesi yang sama; tab baru setelah tab terakhir ditutup wajib login ulang. --}}
  <script>
    (function () {
      var TAB_KEY = 'hipmi_admin_tab';
      var REGISTRY_KEY = 'hipmi_admin_tabs';
      var STALE_MS = 120000;
      var HEARTBEAT_MS = 20000;

      function newId() {
        return (window.crypto && crypto.randomUUID)
          ? crypto.randomUUID()
          : String(Date.now()) + '-' + Math.random().toString(36).slice(2);
      }

      function readRegistry() {
        try {
          var raw = localStorage.getItem(REGISTRY_KEY);
          var data = raw ? JSON.parse(raw) : {};
          var now = Date.now();
          var clean = {};
          Object.keys(data).forEach(function (id) {
            if (typeof data[id] === 'number' && now - data[id] < STALE_MS) {
              clean[id] = data[id];
            }
          });
          return clean;
        } catch (e) {
          return null;
        }
      }

      function writeRegistry(reg) {
        try { localStorage.setItem(REGISTRY_KEY, JSON.stringify(reg)); } catch (e) {}
      }

      var reg = readRegistry();
      var tabId = null;
      try { tabId = sessionStorage.getItem(TAB_KEY); } catch (e) { return; }
      if (reg === null) { return; }

      if (tabId && Object.prototype.hasOwnProperty.call(reg, tabId)) {
        tabId = newId();
      }

      if (!tabId && Object.keys(reg).length === 0) {
        try { document.documentElement.style.visibility = 'hidden'; } catch (e) {}
        var form = document.createElement('form');
        form.method = 'POST';
        form.action = @json(route('admin.logout'));
        form.style.display = 'none';
        var input = document.createElement('input');
        input.type = 'hidden';
        input.name = '_token';
        input.value = document.querySelector('meta[name="csrf-token"]').content;
        form.appendChild(input);
        (document.body || document.documentElement).appendChild(form);
        form.submit();
        return;
      }

      if (!tabId) { tabId = newId(); }
      try { sessionStorage.setItem(TAB_KEY, tabId); } catch (e) {}
      reg[tabId] = Date.now();
      writeRegistry(reg);

      function touch() {
        var current = readRegistry();
        if (current === null) { return; }
        current[tabId] = Date.now();
        writeRegistry(current);
      }

      setInterval(touch, HEARTBEAT_MS);

      window.addEventListener('pageshow', function (event) {
        if (event.persisted) { touch(); }
      });

      window.addEventListener('pagehide', function () {
        var current = readRegistry();
        if (current === null) { return; }
        delete current[tabId];
        writeRegistry(current);
      });
    })();
  </script>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="{{ asset('css/hipmi.css') }}?v={{ filemtime(public_path('css/hipmi.css')) }}">

  {{-- Terapkan status sidebar ringkas sebelum paint agar tidak berkedip (flash) antar halaman. --}}
  <script>try{if(localStorage.getItem('adm_sidebar_collapsed')==='1')document.documentElement.classList.add('adm-collapsed');}catch(e){}</script>

  @livewireStyles
  @stack('styles')
</head>

<body class="is-admin">

  <section class="pg on authed" id="p-admin">
    <div class="adm-shell">

      <x-admin-sidebar />

      <div class="adm-ovl" onclick="document.getElementById('p-admin').classList.remove('nav-open')"></div>

      <div class="adm-main">
        <div class="adm-top">
          <button class="adm-burger" type="button" aria-label="Buka menu admin"
                  onclick="document.getElementById('p-admin').classList.add('nav-open')">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
          </button>
          <button id="adm-sidebar-toggle" class="sbtn adm-collapse-btn" type="button"
                  aria-controls="anv" aria-expanded="true" aria-label="Sembunyikan atau tampilkan sidebar"
                  title="Sembunyikan / Tampilkan Sidebar">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M9 3v18"/></svg>
          </button>
          <div class="adm-crumb">
            <span class="dim">Dashboard</span><span class="dim">/</span>
            <b>{{ $crumb ?? 'Ringkasan' }}</b>
          </div>
          <span class="sp"></span>
          <span class="adm-livepill">Live</span>
          <a class="sbtn" href="{{ route('home') }}" target="_blank" rel="noopener">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17L17 7"/><path d="M8 7h9v9"/></svg>
            <span>Buka Web</span>
          </a>
          <div class="adm-id">
            <span class="adm-av" aria-hidden="true">{{ auth()->user()?->initial() ?? 'A' }}</span>
            <span>Selamat bertugas, <b>{{ auth()->user()->name ?? 'Admin' }}</b></span>
            <span class="rb" style="--c:{{ auth()->user()?->roleColor() ?? '#2563EB' }}">{{ auth()->user()?->roleLabel() ?? 'Admin' }}</span>
          </div>
        </div>

        <div class="adm-work">
          @if (session('status'))
            <div class="adm-bar" style="border-color:#A7F3D0;background:#ECFDF5;color:#047857;font-weight:600;font-size:13px">
              {{ session('status') }}
            </div>
          @endif

          {{ $slot }}
        </div>
      </div>
    </div>
  </section>

  {{-- Dialog lightbox untuk pratinjau foto pengajuan --}}
  <dialog id="dlg"></dialog>
  <dialog id="adlg"></dialog>

  @livewireScripts
  <script src="{{ asset('js/hipmi.js') }}?v={{ filemtime(public_path('js/hipmi.js')) }}" defer></script>
  @stack('scripts')
</body>

</html>
