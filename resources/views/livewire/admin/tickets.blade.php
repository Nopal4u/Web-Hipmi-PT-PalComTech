<div class="adm-page">
<x-admin-page-header
  title="Tiket Laporan Bug"
  desc="Pantau dan tindak lanjuti laporan kendala yang dikirim pengunjung website."
  :link="route('report-bug')"
/>

<div class="adm-met tk-kpi">
  <div class="mc-card mc-a">
    <div class="l"><span>Total tiket</span><span class="mc-ic" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-2a2 2 0 0 0 0-4z"/></svg></span></div>
    <div class="n">{{ $counts['total'] }}</div>
    <div class="s">semua laporan bug masuk</div>
  </div>
  <div class="mc-card mc-b">
    <div class="l"><span>Baru</span><span class="mc-ic" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12"/><path d="M7 10l5 5 5-5"/><path d="M5 21h14"/></svg></span></div>
    <div class="n">{{ $counts['baru'] }}</div>
    <div class="s">menunggu ditinjau</div>
  </div>
  <div class="mc-card mc-c">
    <div class="l"><span>Diproses</span><span class="mc-ic" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span></div>
    <div class="n">{{ $counts['diproses'] }}</div>
    <div class="s">sedang ditangani</div>
  </div>
  <div class="mc-card">
    <div class="l"><span>Selesai</span><span class="mc-ic" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg></span></div>
    <div class="n">{{ $counts['selesai'] }}</div>
    <div class="s">sudah diselesaikan</div>
  </div>
</div>

<div class="adm-bar">
  <div class="adm-search">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
    <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari kode, judul, atau pelapor..." aria-label="Cari tiket">
  </div>
  <select wire:model.live="statusFilter" aria-label="Filter status">
    <option value="semua">Semua status</option>
    @foreach ($statuses as $key => $meta)
      <option value="{{ $key }}">{{ $meta['label'] }}</option>
    @endforeach
  </select>
  <select wire:model.live="priorityFilter" aria-label="Filter prioritas">
    <option value="semua">Semua prioritas</option>
    @foreach ($priorities as $key => $meta)
      <option value="{{ $key }}">{{ $meta['label'] }}</option>
    @endforeach
  </select>
  <span class="sp" style="flex:1"></span>
  <span class="mono" style="font-size:12px;color:var(--mut)">{{ $tickets->total() }} tiket</span>
</div>

@if ($selected)
  <div id="adm-ticket-panel" class="adm-card tk-detail adm-reveal" role="region" aria-label="Detail tiket {{ $selected->ticket_code }}" tabindex="-1">
    <div class="adm-card-h">
      <div>
        <h3>{{ $selected->ticket_code }} &middot; {{ $selected->title }}</h3>
        <small class="tk-sub">Dilaporkan {{ $selected->created_at?->format('d M Y H:i') }}</small>
      </div>
      <button class="adm-x" type="button" wire:click="close" aria-label="Tutup detail tiket">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6L6 18"/><path d="M6 6l12 12"/></svg>
      </button>
    </div>

    <div class="tk-meta">
      <div><small>PELAPOR</small><b>{{ $selected->reporter_name }}</b></div>
      <div><small>KONTAK</small><span>{{ $selected->reporter_contact ?: '-' }}</span></div>
      <div><small>HALAMAN</small><span>{{ $selected->page_url ?: '-' }}</span></div>
      <div><small>PRIORITAS</small><span class="tag mono" style="--c:{{ $selected->priorityColor() }}">{{ $selected->priorityLabel() }}</span></div>
      <div><small>STATUS</small><span class="tag mono" style="--c:{{ $selected->statusColor() }}">{{ $selected->statusLabel() }}</span></div>
    </div>

    <div class="tk-desc">
      <small>DESKRIPSI</small>
      <p>{{ $selected->description }}</p>
    </div>

    @if ($selected->screenshot)
      @php $shot = \App\Support\Media::url($selected->screenshot); @endphp
      <div class="tk-shot">
        <small>SCREENSHOT</small>
        <a href="{{ $shot }}" target="_blank" rel="noopener noreferrer">
          <img src="{{ $shot }}" alt="Screenshot laporan {{ $selected->ticket_code }}" loading="lazy">
        </a>
      </div>
    @endif

    <form class="tk-form" wire:submit="update">
      <label class="adm-lb">Status tiket
        <select wire:model="status">
          @foreach ($statuses as $key => $meta)
            <option value="{{ $key }}">{{ $meta['label'] }}</option>
          @endforeach
        </select>
        @error('status') <small style="color:#B91C1C">{{ $message }}</small> @enderror
      </label>

      <label class="adm-lb">Catatan penyelesaian
        <textarea wire:model="admin_note" rows="4" maxlength="1500" placeholder="Tulis tindak lanjut, penyebab, atau solusi..."></textarea>
        @error('admin_note') <small style="color:#B91C1C">{{ $message }}</small> @enderror
      </label>

      <div class="adm-btns">
        <button class="btn p" type="submit" wire:loading.attr="disabled" wire:target="update">Simpan perubahan</button>
        <button class="xs" type="button" wire:click="delete({{ $selected->id }})"
                wire:confirm="Hapus tiket {{ $selected->ticket_code }}?">Hapus tiket</button>
      </div>
    </form>
  </div>
@endif

<div class="adm-tcard">
  <div class="adm-wrap">
    <table class="adm-tb adm-dt adm-dc">
      <thead>
        <tr>
          <th>Kode &amp; waktu</th>
          <th>Pelapor</th>
          <th>Judul &amp; prioritas</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($tickets as $ticket)
          <tr wire:key="ticket-{{ $ticket->id }}">
            <td class="c-nm" data-label="Kode &amp; waktu">
              <b>{{ $ticket->ticket_code }}</b>
              <span class="adm-kat">{{ $ticket->created_at?->format('d M Y H:i') }}</span>
            </td>
            <td class="c-ds" data-label="Pelapor">
              {{ $ticket->reporter_name }}
              <br>
              <small>{{ $ticket->reporter_contact ?: '-' }}</small>
            </td>
            <td class="c-ds" data-label="Judul &amp; prioritas">
              <b>{{ $ticket->title }}</b>
              <br>
              <span class="tag mono" style="--c:{{ $ticket->priorityColor() }}">{{ $ticket->priorityLabel() }}</span>
            </td>
            <td class="c-st" data-label="Status">
              <span class="tag mono" style="--c:{{ $ticket->statusColor() }}">{{ $ticket->statusLabel() }}</span>
            </td>
            <td class="c-ac" data-label="Aksi">
              <div class="adm-btns">
                <button class="xs ok" type="button" wire:click="open({{ $ticket->id }})" data-reveal-target="#adm-ticket-panel">Detail</button>
                <button class="xs" type="button" wire:click="delete({{ $ticket->id }})"
                        wire:confirm="Hapus tiket {{ $ticket->ticket_code }}?">Hapus</button>
              </div>
            </td>
          </tr>
        @empty
          <tr class="er">
            <td colspan="5" class="empty">Belum ada tiket laporan bug yang cocok.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="adm-tf">
    <span>Total tiket sesuai filter</span>
    <span class="tag mono">{{ $tickets->total() }}</span>
  </div>
</div>

{{ $tickets->links('pagination::hipmi') }}
</div>
