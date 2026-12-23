<?php

namespace App\Livewire;

use App\Services\Chatbot\ChatbotService;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

class ChatWidget extends Component
{
    public const SESSION_KEY = 'hipmi_chat_messages';

    public bool $isOpen = false;

    public string $input = '';

    /** @var array<int, array{role: string, content: string}> */
    public array $messages = [];

    public function mount(): void
    {
        $saved = session()->get(self::SESSION_KEY);
        if (is_array($saved) && $saved !== []) {
            $this->messages = $saved;

            return;
        }

        $this->messages = [$this->initialGreeting()];
    }

    public function toggle(): void
    {
        $this->isOpen = ! $this->isOpen;

        if ($this->isOpen) {
            $this->dispatch('chatbot-scroll');
        }
    }

    public function sendMessage(ChatbotService $chatbot): void
    {
        $validated = $this->validate([
            'input' => ['required', 'string', 'max:500'],
        ], [
            'input.required' => 'Tulis pertanyaan terlebih dahulu.',
            'input.max' => 'Pertanyaan maksimal 500 karakter.',
        ]);

        $message = trim($validated['input']);
        if ($message === '') {
            $this->addError('input', 'Tulis pertanyaan terlebih dahulu.');

            return;
        }

        $rateLimit = max(1, (int) config('services.chatbot.rate_limit_per_minute', 15));
        $rateKey = 'chatbot:'.(request()->ip() ?: 'unknown');

        if (RateLimiter::tooManyAttempts($rateKey, $rateLimit)) {
            $seconds = RateLimiter::availableIn($rateKey);
            $this->addError('input', "Terlalu banyak pesan. Silakan tunggu {$seconds} detik lagi.");

            return;
        }

        RateLimiter::hit($rateKey, 60);

        $history = $this->messages;
        $this->messages[] = [
            'role' => 'user',
            'content' => $message,
        ];
        $this->input = '';

        $result = $chatbot->reply($message, $history);

        $this->messages[] = [
            'role' => 'assistant',
            'content' => $result['reply'],
        ];

        $this->messages = array_slice($this->messages, -30);
        session()->put(self::SESSION_KEY, $this->messages);
        $this->dispatch('chatbot-scroll');
    }

    public function clearChat(): void
    {
        $this->messages = [$this->initialGreeting()];
        session()->put(self::SESSION_KEY, $this->messages);
        $this->resetErrorBag('input');
        $this->dispatch('chatbot-scroll');
    }

    /**
     * @return array{role: string, content: string}
     */
    private function initialGreeting(): array
    {
        return [
            'role' => 'assistant',
            'content' => 'Halo! Saya Asisten Virtual HIPMI PT PalComTech. Silakan tanya seputar bidang, program kerja, UMKM anggota, atau cara bergabung.',
        ];
    }

    /**
     * Ubah format Markdown ringan dari LLM menjadi HTML aman.
     * Teks di-escape lebih dulu sehingga tag HTML dari model tidak tereksekusi.
     */
    public function formatContent(string $content): string
    {
        $escaped = e($content);

        $escaped = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $escaped) ?? $escaped;
        $escaped = preg_replace('/__(.+?)__/s', '<strong>$1</strong>', $escaped) ?? $escaped;
        $escaped = preg_replace('/(?<!\*)\*(?!\*)(.+?)(?<!\*)\*(?!\*)/s', '<em>$1</em>', $escaped) ?? $escaped;
        $escaped = str_replace(['**', '__'], '', $escaped);

        return nl2br($escaped);
    }

    public function render()
    {
        return view('livewire.chat-widget');
    }
}
