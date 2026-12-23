<div class="hipmi-chat-root" id="hipmi-chat-widget">
  @if ($isOpen)
    <section
      class="hipmi-chat-panel"
      role="dialog"
      aria-label="Asisten Virtual HIPMI PT PalComTech"
    >
      <div class="hipmi-chat-head">
        <div>
          <div class="hipmi-chat-title">Asisten HIPMI PT</div>
          <div class="hipmi-chat-sub">Info bidang, proker, UMKM &amp; gabung</div>
        </div>
        <div class="hipmi-chat-actions">
          <button
            type="button"
            class="hipmi-chat-iconbtn"
            wire:click="clearChat"
            title="Mulai percakapan baru"
            aria-label="Mulai percakapan baru"
          >
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8" />
              <path d="M3 3v5h5" />
            </svg>
          </button>
          <button
            type="button"
            class="hipmi-chat-iconbtn"
            wire:click="toggle"
            title="Tutup chat"
            aria-label="Tutup chat"
          >
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M18 6 6 18" />
              <path d="m6 6 12 12" />
            </svg>
          </button>
        </div>
      </div>

      <div class="hipmi-chat-messages" id="hipmi-chat-messages">
        @foreach ($messages as $idx => $msg)
          <div
            wire:key="chat-msg-{{ $idx }}"
            class="hipmi-chat-bubble {{ $msg['role'] === 'user' ? 'is-user' : 'is-bot' }}"
          >
            {!! $this->formatContent($msg['content']) !!}
          </div>
        @endforeach

        <div class="hipmi-chat-bubble is-bot is-typing" wire:loading wire:target="sendMessage">
          Sedang mengetik...
        </div>
      </div>

      <form class="hipmi-chat-form" wire:submit="sendMessage">
        @error('input')
          <div class="hipmi-chat-error" role="alert">{{ $message }}</div>
        @enderror
        <div class="hipmi-chat-input-row">
          <input
            type="text"
            class="hipmi-chat-input"
            wire:model="input"
            placeholder="Tulis pertanyaan Anda..."
            maxlength="500"
            autocomplete="off"
            aria-label="Pertanyaan untuk Asisten HIPMI"
          >
          <button
            type="submit"
            class="hipmi-chat-send"
            wire:loading.attr="disabled"
            wire:target="sendMessage"
            aria-label="Kirim pesan"
          >
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="m22 2-7 20-4-9-9-4Z" />
              <path d="M22 2 11 13" />
            </svg>
          </button>
        </div>
      </form>
    </section>
  @endif

  <button
    type="button"
    class="hipmi-chat-fab"
    wire:click="toggle"
    aria-expanded="{{ $isOpen ? 'true' : 'false' }}"
    aria-label="{{ $isOpen ? 'Tutup asisten chat' : 'Buka asisten chat HIPMI' }}"
  >
    @if ($isOpen)
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M18 6 6 18" />
        <path d="m6 6 12 12" />
      </svg>
    @else
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
      </svg>
      <span class="hipmi-chat-fab-label">Tanya HIPMI</span>
    @endif
  </button>
</div>

@script
<script>
  $wire.on('chatbot-scroll', () => {
    requestAnimationFrame(() => {
      const box = document.getElementById('hipmi-chat-messages');
      if (box) {
        box.scrollTop = box.scrollHeight;
      }
    });
  });
</script>
@endscript
