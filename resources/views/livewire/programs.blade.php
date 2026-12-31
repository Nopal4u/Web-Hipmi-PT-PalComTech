<section class="pg on" id="p-proker">
  <div class="w">
    <div class="pk-head">
      <x-section-heading
        tag="Program Kerja"
        title="Agenda per bidang"
        description="Sebagian besar program terbuka untuk mahasiswa umum. Klik kartu untuk melihat detail & info pendaftaran." />

      <div class="pk-summary" aria-label="Ringkasan progres program kerja">
        <div class="pk-stat" style="--c:{{ \App\Models\Program::STATUSES['berjalan']['color'] }}">
          <span>Berjalan</span>
          <b>{{ $statusCounts['berjalan'] }}</b>
        </div>
        <div class="pk-stat" style="--c:{{ \App\Models\Program::STATUSES['mendatang']['color'] }}">
          <span>Mendatang</span>
          <b>{{ $statusCounts['mendatang'] }}</b>
        </div>
        <div class="pk-stat" style="--c:{{ \App\Models\Program::STATUSES['selesai']['color'] }}">
          <span>Selesai</span>
          <b>{{ $statusCounts['selesai'] }}</b>
        </div>
      </div>
    </div>

    <div class="pk-toolbar">
      <div class="pk-tabs" aria-label="Filter bidang">
        <button class="pk-tab {{ $filter === 'all' ? 'on' : '' }}" type="button"
                wire:click="$set('filter','all')">Semua</button>
        @foreach ($divisions as $division)
          <button class="pk-tab {{ $filter === (string) $division->id ? 'on' : '' }}" type="button"
                  wire:click="$set('filter','{{ $division->id }}')">{{ $division->short_name ?: $division->name }}</button>
        @endforeach
      </div>

      <div class="pk-controls">
        <select wire:model.live="statusFilter" aria-label="Filter status program">
          <option value="all">Semua Status</option>
          @foreach (['berjalan', 'mendatang', 'selesai'] as $key)
            <option value="{{ $key }}">{{ \App\Models\Program::STATUSES[$key]['label'] }}</option>
          @endforeach
        </select>

        <div class="pk-view" role="group" aria-label="Mode tampilan">
          <button type="button" class="{{ $viewMode === 'grid' ? 'on' : '' }}"
                  wire:click="$set('viewMode','grid')"
                  aria-pressed="{{ $viewMode === 'grid' ? 'true' : 'false' }}">Grid</button>
          <button type="button" class="{{ $viewMode === 'timeline' ? 'on' : '' }}"
                  wire:click="$set('viewMode','timeline')"
                  aria-pressed="{{ $viewMode === 'timeline' ? 'true' : 'false' }}">Timeline</button>
        </div>
      </div>
    </div>

    @if ($programs->isEmpty())
      <div class="pk-empty">Belum ada program kerja untuk kombinasi filter ini.</div>
    @elseif ($viewMode === 'timeline')
      <div class="pk-timeline">
        @foreach ($programs as $program)
          @php
            $divColor = $program->division?->color ?? '#2563EB';
            $statusColor = $program->statusColor();
            $divName = $program->division?->short_name ?? 'Umum';
            $leader = $program->division?->leader_name ?: 'Pengurus HIPMI';
          @endphp
          <article class="pk-tl-item"
                   wire:key="prog-{{ $program->id }}"
                   wire:click="selectProgram({{ $program->id }})"
                   wire:keydown.enter="selectProgram({{ $program->id }})"
                   wire:keydown.space.prevent="selectProgram({{ $program->id }})"
                   role="button" tabindex="0" aria-haspopup="dialog"
                   aria-label="Lihat detail {{ $program->title }}"
                   style="--c:{{ $statusColor }}">
            <span class="pk-tl-dot" aria-hidden="true"></span>
            <div class="pk-tl-body">
              <div class="pk-tl-meta">
                <span class="pk-sched mono">{{ $program->schedule ?: '-' }}</span>
                <span class="tag mono" style="--c:{{ $statusColor }}">{{ $program->statusLabel() }}</span>
                <span class="tag mono" style="--c:{{ $divColor }}">{{ $divName }}</span>
              </div>
              <h3 class="pk-tl-title">{{ $program->title }}</h3>
              @if ($program->description)
                <p class="pk-tl-desc">{{ $program->description }}</p>
              @endif
              <div class="pk-tl-foot">
                Target: {{ $program->audience ?: 'Umum' }} &middot; PIC: {{ $leader }}
              </div>
            </div>
          </article>
        @endforeach
      </div>
    @else
      <div class="pk-grid">
        @foreach ($programs as $program)
          @php
            $divColor = $program->division?->color ?? '#2563EB';
            $statusColor = $program->statusColor();
            $divName = $program->division?->short_name ?? 'Umum';
            $leader = $program->division?->leader_name ?: 'Pengurus HIPMI';
          @endphp
          <article class="pk-card"
                   wire:key="prog-{{ $program->id }}"
                   wire:click="selectProgram({{ $program->id }})"
                   wire:keydown.enter="selectProgram({{ $program->id }})"
                   wire:keydown.space.prevent="selectProgram({{ $program->id }})"
                   role="button" tabindex="0" aria-haspopup="dialog"
                   aria-label="Lihat detail {{ $program->title }}"
                   style="--c:{{ $divColor }}">
            <div class="pk-card-head" style="background: linear-gradient(135deg, {{ $divColor }}, #1E293B)">
              <span class="pk-div">
                <span class="pk-ico" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $program->division?->icon ?? 'M4 19h16' }}"/></svg>
                </span>
                <span class="pk-div-name">{{ $divName }}</span>
              </span>
              <span class="pk-sched mono">{{ $program->schedule ?: '-' }}</span>
            </div>

            <div class="pk-card-body">
              <div class="pk-card-meta">
                <span class="tag mono" style="--c:{{ $statusColor }}">{{ $program->statusLabel() }}</span>
                @if ($program->audience)
                  <span class="pk-target">Target: {{ $program->audience }}</span>
                @endif
              </div>
              <h3 class="pk-title">{{ $program->title }}</h3>
              <p class="pk-desc-clamp">{{ $program->description ?: 'Belum ada deskripsi.' }}</p>
              <div class="pk-card-foot">
                <span class="pk-pic">PIC: <b>{{ $leader }}</b></span>
                <span class="pk-more">Lihat detail &rarr;</span>
              </div>
            </div>
          </article>
        @endforeach
      </div>
    @endif

    @if ($selectedProgram)
      @php
        $selDivColor = $selectedProgram->division?->color ?? '#2563EB';
        $selDivName = $selectedProgram->division?->name ?? 'Umum';
        $selLeader = $selectedProgram->division?->leader_name ?: 'Pengurus HIPMI';
        $selMessage = 'Halo HIPMI PT, saya ingin bertanya tentang program kerja "'
            .$selectedProgram->title.'" ('.$selDivName.').';
        $selWaUrl = $waNumber
            ? 'https://wa.me/'.$waNumber.'?text='.rawurlencode($selMessage)
            : '';
      @endphp
      <div class="pk-modal-backdrop"
           x-data="{
             trigger: null,
             init() {
               this.trigger = document.activeElement && document.activeElement.closest('.pk-card, .pk-tl-item');
               if (!this.trigger) this.trigger = document.querySelector('[wire\\:key=prog-{{ $selectedProgram->id }}]');
               document.body.classList.add('pk-modal-open');
               this.$nextTick(() => this.$refs.closeBtn && this.$refs.closeBtn.focus());
             },
             destroy() {
               document.body.classList.remove('pk-modal-open');
               const target = this.trigger && document.contains(this.trigger)
                 ? this.trigger
                 : document.querySelector('[wire\\:key=prog-{{ $selectedProgram->id }}]');
               if (target) target.focus({ preventScroll: true });
             }
           }"
           wire:click.self="closeProgram"
           wire:keydown.escape.window="closeProgram">
        <div class="pk-modal" role="dialog" aria-modal="true" aria-labelledby="pk-modal-title">
          <div class="pk-modal-head" style="background: linear-gradient(135deg, {{ $selDivColor }}, #1E293B)">
            <button class="pk-modal-x" type="button" x-ref="closeBtn" wire:click="closeProgram" aria-label="Tutup detail program">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6L6 18"/><path d="M6 6l12 12"/></svg>
            </button>
            <div class="pk-modal-meta mono">
              <span>{{ $selectedProgram->schedule ?: '-' }}</span>
              <span aria-hidden="true">&middot;</span>
              <span>{{ $selDivName }}</span>
            </div>
            <h2 id="pk-modal-title">{{ $selectedProgram->title }}</h2>
          </div>

          <div class="pk-modal-body">
            <div class="pk-modal-badges">
              <span class="tag mono" style="--c:{{ $selectedProgram->statusColor() }}">{{ $selectedProgram->statusLabel() }}</span>
              @if ($selectedProgram->audience)
                <span class="tag mono" style="--c:{{ $selDivColor }}">Target: {{ $selectedProgram->audience }}</span>
              @endif
            </div>

            <div class="pk-modal-sec">
              <small>DESKRIPSI &amp; OUTPUT KEGIATAN</small>
              <p>{!! nl2br(e($selectedProgram->description ?: 'Belum ada deskripsi.')) !!}</p>
            </div>

            <div class="pk-pic-box">
              <div>
                <small>PENANGGUNG JAWAB BIDANG</small>
                <b>{{ $selLeader }}</b>
              </div>
              @if ($selWaUrl)
                <a class="btn pk-wa" href="{{ $selWaUrl }}" target="_blank" rel="noopener noreferrer">Tanya via WhatsApp &rarr;</a>
              @endif
            </div>
          </div>
        </div>
      </div>
    @endif
  </div>
</section>
