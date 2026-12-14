@php
  use App\Models\Business;
  use App\Models\GalleryAlbum;
  use App\Models\GalleryPhoto;
  use App\Models\Program;

  $totalBusiness  = Business::count();
  $activeBusiness = Business::where('is_active', true)->count();
  $totalAlbums    = GalleryAlbum::count();
  $totalPhotos    = GalleryPhoto::count();
  $averagePhotos  = $totalAlbums > 0
      ? number_format($totalPhotos / $totalAlbums, 1, ',', '.')
      : '0';
  $runningPrograms = Program::where('status', 'berjalan')->count();
  $totalPrograms   = Program::count();
@endphp

<div class="adm-met">
  <div class="mc-card mc-a">
    <div class="l">
      <span>UMKM terdaftar</span>
      <span class="mc-ic" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
      </span>
    </div>
    <div class="n">{{ $totalBusiness }}</div>
    <div class="s"><span class="adm-pill ok">Live</span> {{ $activeBusiness }} aktif tampil di web</div>
  </div>

  <div class="mc-card mc-b">
    <div class="l">
      <span>Album galeri</span>
      <span class="mc-ic" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
      </span>
    </div>
    <div class="n">{{ $totalAlbums }}</div>
    <div class="s">{{ $totalPhotos > 0 ? 'rata-rata '.$averagePhotos.' foto per album' : 'belum ada foto diunggah' }}</div>
  </div>

  <div class="mc-card mc-c">
    <div class="l">
      <span>Proker berjalan</span>
      <span class="mc-ic" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
      </span>
    </div>
    <div class="n">{{ $runningPrograms }}</div>
    <div class="s">dari {{ $totalPrograms }} program kerja</div>
  </div>
</div>
