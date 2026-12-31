@php
  $contactEmail = trim((string) ($email ?? ''));
  $contactInstagram = ltrim(trim((string) ($instagram ?? '')), '@');
  $contactSecretariat = trim((string) ($secretariat ?? ''));
  $contactSecretariatLabel = $contactSecretariat !== ''
      ? trim(preg_replace('/^Sekretariat\s*/i', '', $contactSecretariat))
      : '';
  $hasContact = $contactEmail !== '' || $contactInstagram !== '' || $contactSecretariatLabel !== '';
@endphp

<section class="pg on" id="p-gabung">
  <div class="w">
    <div class="jg">

      {{-- Kolom kiri: formulir & kontak --}}
      <div>
        <span class="tag mono">Bergabung</span>
        <h2 style="font-size:clamp(28px,3.4vw,40px);margin:12px 0">Siap mulai merintis usahamu?</h2>
        <p style="color:#475569">Terbuka untuk seluruh mahasiswa aktif, lintas jurusan dan angkatan. Tidak perlu sudah punya usaha — cukup niat belajar.</p>

        @if ($submitted)
          <div class="card" role="status" aria-live="polite" tabindex="-1"
               x-data x-init="$el.focus({ preventScroll: true })"
               style="margin-top:20px;text-align:center">
            <h3>Pendaftaran terkirim</h3>
            <p style="color:#475569;margin:8px 0 18px">
              Terima kasih, {{ $name }}. Datamu sudah masuk ke tim rekrutmen HIPMI PT.
              Kamu juga bisa mengonfirmasi lewat WhatsApp resmi kami.
            </p>
            <div style="display:flex;gap:10px;flex-wrap:wrap;justify-content:center">
              @if ($confirmUrl)
                <a class="btn p" target="_blank" rel="noopener noreferrer" href="{{ $confirmUrl }}">Konfirmasi via WhatsApp</a>
              @endif
              <button class="btn o" type="button" wire:click="resetForm">Daftarkan orang lain</button>
            </div>
          </div>
        @else
          <form class="fm fm-join" wire:submit="submitRegistration" novalidate>
            <div class="fm-field">
              <label for="join-name">Nama lengkap <span class="fm-req" aria-hidden="true">*</span></label>
              <input id="join-name" name="name" wire:model="name" placeholder="Nama lengkap" autocomplete="name" maxlength="120" required
                     @error('name') aria-invalid="true" aria-describedby="join-name-err" @enderror>
              @error('name') <small id="join-name-err" class="fm-err" role="alert">{{ $message }}</small> @enderror
            </div>

            <div class="fm-field">
              <label for="join-study_program">Program studi &amp; angkatan <span class="fm-opt">(opsional)</span></label>
              <input id="join-study_program" name="study_program" wire:model="study_program" placeholder="mis. Sistem Informasi 2024" maxlength="120"
                     @error('study_program') aria-invalid="true" aria-describedby="join-study_program-err" @enderror>
              @error('study_program') <small id="join-study_program-err" class="fm-err" role="alert">{{ $message }}</small> @enderror
            </div>

            <div class="fm-field">
              <label for="join-whatsapp">Nomor WhatsApp <span class="fm-req" aria-hidden="true">*</span></label>
              <input id="join-whatsapp" name="whatsapp" wire:model="whatsapp" type="tel" inputmode="tel" autocomplete="tel"
                     placeholder="0812xxxxxxx" maxlength="20" required
                     @error('whatsapp') aria-invalid="true" aria-describedby="join-whatsapp-err" @enderror>
              <small class="fm-hint">Dipakai tim rekrutmen untuk konfirmasi pendaftaran.</small>
              @error('whatsapp') <small id="join-whatsapp-err" class="fm-err" role="alert">{{ $message }}</small> @enderror
            </div>

            <div class="fm-field">
              <label for="join-motivation">Kenapa ingin bergabung? <span class="fm-opt">(opsional)</span></label>
              <textarea id="join-motivation" name="motivation" wire:model="motivation" rows="3"
                        placeholder="Ceritakan motivasi atau minat kamu" maxlength="800"
                        @error('motivation') aria-invalid="true" aria-describedby="join-motivation-err" @enderror></textarea>
              @error('motivation') <small id="join-motivation-err" class="fm-err" role="alert">{{ $message }}</small> @enderror
            </div>

            <p class="fm-note">Data kamu hanya digunakan untuk proses rekrutmen anggota HIPMI PT PalComTech.</p>

            <button class="btn p" style="justify-self:start" type="submit" wire:loading.attr="disabled" wire:target="submitRegistration">
              <span wire:loading.remove wire:target="submitRegistration">Kirim pendaftaran</span>
              <span wire:loading wire:target="submitRegistration">Mengirim…</span>
            </button>
          </form>
        @endif

        @if ($hasContact)
          <div class="ct">
            @if ($contactEmail !== '')
              <div>
                <small>EMAIL</small>
                <a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a>
              </div>
            @endif
            @if ($contactInstagram !== '')
              <div>
                <small>INSTAGRAM</small>
                <a href="https://instagram.com/{{ $contactInstagram }}" target="_blank" rel="noopener noreferrer">{{ '@'.$contactInstagram }}</a>
              </div>
            @endif
            @if ($contactSecretariatLabel !== '')
              <div>
                <small>SEKRETARIAT</small>
                {{ $contactSecretariatLabel }}
              </div>
            @endif
          </div>
        @endif
      </div>

      {{-- Kolom kanan: alur seleksi & FAQ --}}
      <div>
        <h3 style="margin-bottom:8px">Alur seleksi</h3>

        <div class="st">
          <span class="mono">01</span>
          <div><b>Formulir online</b><p>Isi data diri dan motivasi.</p></div>
        </div>
        <div class="st">
          <span class="mono">02</span>
          <div><b>Wawancara santai</b><p>Ngobrol dengan pengurus untuk saling mengenal.</p></div>
        </div>
        <div class="st">
          <span class="mono">03</span>
          <div><b>Business Bootcamp</b><p>Pelatihan dasar sebelum resmi menjadi anggota.</p></div>
        </div>

        <h3 style="margin:28px 0 4px">Pertanyaan umum</h3>

        <details>
          <summary>Apakah harus sudah punya usaha?</summary>
          <p>Tidak. Banyak anggota baru mulai dari nol di Business Bootcamp.</p>
        </details>
        <details>
          <summary>Berapa biaya iuran?</summary>
          <p>Hubungi narahubung lewat tombol WhatsApp untuk info iuran terbaru.</p>
        </details>
        <details>
          <summary>Bagaimana membagi waktu dengan kuliah?</summary>
          <p>Program dijadwalkan di luar jam kuliah dan bersifat fleksibel per divisi.</p>
        </details>
      </div>

    </div>
  </div>
</section>
