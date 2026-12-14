<div class="adm-page">
<x-admin-page-header
  title="Ringkasan"
  desc="Ikhtisar konten yang tampil di web HIPMI. Pilih modul untuk mulai mengelola."
  :link="route('home')"
/>

<x-admin-metrics />

@php
  $ovMeta = [
      'businesses'    => ['color' => '#10B981', 'icon' => '<path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>'],
      'submissions'   => ['color' => '#F59E0B', 'icon' => '<path d="M12 3v12"/><path d="M7 10l5 5 5-5"/><path d="M5 21h14"/>'],
      'gallery'       => ['color' => '#2563EB', 'icon' => '<path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/>'],
      'programs'      => ['color' => '#8B5CF6', 'icon' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>'],
      'info'          => ['color' => '#2563EB', 'icon' => '<path d="M3 11v2a1 1 0 0 0 1 1h2l5 4V6L6 10H4a1 1 0 0 0-1 1z"/><path d="M15.5 8.5a5 5 0 0 1 0 7"/><path d="M18.5 5.5a9 9 0 0 1 0 13"/>'],
      'team'          => ['color' => '#8B5CF6', 'icon' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>'],
      'registrations' => ['color' => '#F59E0B', 'icon' => '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11L2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>'],
      'settings'      => ['color' => '#64748B', 'icon' => '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/>'],
  ];
@endphp

<div class="adm-card">
  <div class="adm-card-h">
    <h3>Kelola modul</h3>
  </div>
  <div class="ov-list">
    @foreach ($modules as $module)
      @php
        $allowed = auth()->user()?->canAccess($module['module']);
        $owner = \App\Livewire\Admin\Overview::MODULE_OWNER[$module['module']] ?? 'Super Admin';
        $meta = $ovMeta[$module['module']] ?? ['color' => '#2563EB', 'icon' => ''];
      @endphp

      @if ($allowed)
        <a class="ov-row" href="{{ route($module['route']) }}" wire:navigate style="--c:{{ $meta['color'] }}">
          <span class="ic">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $meta['icon'] !!}</svg>
          </span>
          <span>
            <b>{{ $module['label'] }}</b>
            <small>{{ $module['desc'] }}</small>
          </span>
          <span class="ft">
            <span class="n">{{ $module['count'] ?? '—' }}</span>
            <span class="go">Buka
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg>
            </span>
          </span>
        </a>
      @else
        <button class="ov-row lock" type="button" data-admin-lock data-wew="{{ $owner }}"
                title="{{ $module['label'] }} · Akses terbatas — {{ $owner }}" style="--c:{{ $meta['color'] }}">
          <span class="ic">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $meta['icon'] !!}</svg>
          </span>
          <span>
            <b>{{ $module['label'] }}</b>
            <small>{{ $module['desc'] }}</small>
          </span>
          <span class="ft">
            <span class="n">{{ $module['count'] ?? '—' }}</span>
            <span class="go">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
              Terkunci
            </span>
          </span>
        </button>
      @endif
    @endforeach
  </div>
</div>
</div>
