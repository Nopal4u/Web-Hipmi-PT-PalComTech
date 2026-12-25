<section class="pg on" id="p-lapor-bug">
  <div class="w" style="max-width:780px">
    <x-section-heading
      tag="Lapor Bug"
      title="Temukan kendala di situs?"
      description="Bantu kami memperbaiki masalah pada website HIPMI PT PalComTech. Laporan Anda akan ditinjau oleh admin." />

    @if ($submitted)
      <div class="card rb-ok">
        <span class="tag mono">Kode Tiket: {{ $ticketCode }}</span>
        <h3>Laporan berhasil dikirim</h3>
        <p>Simpan kode tiket <b>{{ $ticketCode }}</b> untuk menanyakan status tindak lanjut kepada admin.</p>
        <div class="rb-ok-actions">
          <button class="btn p" type="button" wire:click="resetForm">Kirim laporan lain</button>
          <a class="btn o" href="{{ route('home') }}" wire:navigate>Kembali ke Beranda</a>
        </div>
      </div>
    @else
      <form class="rb-form" wire:submit="submit">
        <div class="rb-row">
          <label>Nama Pelapor *
            <input type="text" wire:model="reporter_name" autocomplete="name" maxlength="80" placeholder="Nama lengkap">
            @error('reporter_name') <small class="rb-err">{{ $message }}</small> @enderror
          </label>

          <label>Kontak WhatsApp / Email (opsional)
            <input type="text" wire:model="reporter_contact" maxlength="80" placeholder="08xxxxxxxxxx atau email">
            @error('reporter_contact') <small class="rb-err">{{ $message }}</small> @enderror
          </label>
        </div>

        <label>Judul Kendala / Bug *
          <input type="text" wire:model="title" maxlength="160" placeholder="mis. Tombol daftar tidak merespons">
          @error('title') <small class="rb-err">{{ $message }}</small> @enderror
        </label>

        <div class="rb-row">
          <label>Halaman / Lokasi Bug (opsional)
            <input type="text" wire:model="page_url" maxlength="120" placeholder="mis. /program-kerja">
            @error('page_url') <small class="rb-err">{{ $message }}</small> @enderror
          </label>

          <label>Tingkat Gangguan / Prioritas
            <select wire:model="priority">
              @foreach ($priorities as $key => $meta)
                <option value="{{ $key }}">{{ $meta['label'] }}</option>
              @endforeach
            </select>
            @error('priority') <small class="rb-err">{{ $message }}</small> @enderror
          </label>
        </div>

        <label>Deskripsi &amp; Kronologi *
          <textarea wire:model="description" rows="6" maxlength="1500" placeholder="Ceritakan apa yang terjadi, langkah yang dilakukan, dan apa yang Anda harapkan."></textarea>
          @error('description') <small class="rb-err">{{ $message }}</small> @enderror
        </label>

        <label>Screenshot (opsional)
          <small>Format JPG, PNG, atau WebP. Maksimal 4 MB.</small>
          <input type="file" accept="image/jpeg,image/png,image/webp" wire:model="screenshot">
          <span wire:loading wire:target="screenshot" class="rb-loading">Mengunggah...</span>
          @error('screenshot') <small class="rb-err">{{ $message }}</small> @enderror
        </label>

        <button class="btn p" style="justify-self:start" type="submit" wire:loading.attr="disabled" wire:target="submit">
          <span wire:loading.remove wire:target="submit">Kirim Laporan Bug</span>
          <span wire:loading wire:target="submit">Mengirim...</span>
        </button>
      </form>
    @endif
  </div>
</section>
