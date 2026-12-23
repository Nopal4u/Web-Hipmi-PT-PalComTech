<?php

namespace App\Services\Chatbot;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class ChatbotService
{
    public function __construct(
        private readonly HipmiContextBuilder $contextBuilder
    ) {}

    /**
     * Mengirim pesan pengguna ke LLM API dengan konteks data HIPMI PT PalComTech.
     *
     * @param  array<int, array{role: string, content: string}>  $history
     * @return array{ok: bool, reply: string}
     */
    public function reply(string $userMessage, array $history = []): array
    {
        $config = config('services.chatbot', []);
        $apiKey = trim((string) ($config['api_key'] ?? ''));

        if ($apiKey === '') {
            return [
                'ok' => false,
                'reply' => 'Maaf, asisten AI belum dikonfigurasi oleh admin. Silakan kunjungi halaman Bergabung (/bergabung) atau hubungi sekretariat resmi kami.',
            ];
        }

        $provider = strtolower((string) ($config['provider'] ?? 'gemini'));
        $model = (string) ($config['model'] ?? 'gemini-3.5-flash-lite');
        $timeout = max(5, (int) ($config['timeout'] ?? 20));
        $maxHistory = max(0, (int) ($config['max_history'] ?? 10));

        $systemInstruction = $this->buildSystemInstruction($this->contextBuilder->build());
        $cleanHistory = $this->sanitizeHistory($history, $maxHistory);

        try {
            $replyText = match ($provider) {
                'openai' => $this->callOpenAi($apiKey, $model, $timeout, $systemInstruction, $cleanHistory, $userMessage, $config['base_url'] ?? null),
                default => $this->callGemini($apiKey, $model, $timeout, $systemInstruction, $cleanHistory, $userMessage, $config['base_url'] ?? null),
            };

            if ($replyText === '') {
                return [
                    'ok' => false,
                    'reply' => 'Maaf, saya belum bisa merangkum jawaban untuk pertanyaan tersebut. Coba ajukan dengan kalimat lain ya.',
                ];
            }

            return [
                'ok' => true,
                'reply' => $replyText,
            ];
        } catch (ConnectionException $e) {
            Log::warning('Chatbot connection error', ['provider' => $provider, 'error' => $e->getMessage()]);

            return [
                'ok' => false,
                'reply' => 'Maaf, koneksi ke layanan AI sedang lambat atau terputus. Silakan coba beberapa saat lagi.',
            ];
        } catch (Throwable $e) {
            Log::warning('Chatbot unexpected error', ['provider' => $provider, 'error' => $e->getMessage()]);

            return [
                'ok' => false,
                'reply' => 'Maaf, asisten AI sedang mengalami gangguan sementara. Silakan coba lagi nanti atau hubungi sekretariat kami.',
            ];
        }
    }

    private function buildSystemInstruction(string $context): string
    {
        $guide = $this->loadAgentGuide();

        return <<<PROMPT
{$guide}

DATA RESMI HIPMI PT PALCOMTECH:
{$context}
PROMPT;
    }

    private function loadAgentGuide(): string
    {
        $path = base_path('agent.md');
        if (is_file($path) && is_readable($path)) {
            $content = trim((string) file_get_contents($path));
            if ($content !== '') {
                return $content;
            }
        }

        return <<<'FALLBACK'
Kamu adalah Asisten Virtual resmi **HIPMI PT PalComTech** (Himpunan Pengusaha Muda Indonesia Perguruan Tinggi ITB PalComTech).

Aturan menjawab:
1. Jawablah dalam bahasa Indonesia yang ramah, profesional, ringkas, dan mudah dipahami mahasiswa/pengunjung.
2. Hanya jawab pertanyaan seputar HIPMI PT PalComTech menggunakan data resmi di bawah ini. Tolak dengan sopan pertanyaan di luar konteks HIPMI PT PalComTech.
3. Jika informasi belum tersedia, arahkan pengunjung ke halaman `/bergabung` atau kontak WhatsApp resmi yang tercantum.
4. Jangan mengarang nama pengurus, jadwal, nomor kontak, atau tautan yang tidak ada pada konteks.
5. Tulis jawaban sebagai teks polos tanpa sintaks Markdown (jangan gunakan **, __, *, #, atau backtick).
FALLBACK;
    }

    /**
     * @param  array<int, array{role?: mixed, content?: mixed}>  $history
     * @return array<int, array{role: string, content: string}>
     */
    private function sanitizeHistory(array $history, int $limit): array
    {
        if ($limit === 0) {
            return [];
        }

        $filtered = [];
        foreach ($history as $item) {
            $role = $item['role'] ?? null;
            $content = trim((string) ($item['content'] ?? ''));

            if (! in_array($role, ['user', 'assistant'], true) || $content === '') {
                continue;
            }

            $filtered[] = [
                'role' => $role,
                'content' => $content,
            ];
        }

        return array_slice($filtered, -$limit);
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $history
     */
    private function callGemini(
        string $apiKey,
        string $model,
        int $timeout,
        string $systemInstruction,
        array $history,
        string $userMessage,
        ?string $baseUrl
    ): string {
        $base = rtrim($baseUrl ?: 'https://generativelanguage.googleapis.com/v1beta', '/');
        $endpoint = "{$base}/models/{$model}:generateContent";

        $contents = [];
        foreach ($history as $item) {
            $contents[] = [
                'role' => $item['role'] === 'assistant' ? 'model' : 'user',
                'parts' => [['text' => $item['content']]],
            ];
        }
        $contents[] = [
            'role' => 'user',
            'parts' => [['text' => $userMessage]],
        ];

        $response = Http::timeout($timeout)
            ->withHeaders([
                'x-goog-api-key' => $apiKey,
            ])
            ->post($endpoint, [
                'systemInstruction' => [
                    'parts' => [['text' => $systemInstruction]],
                ],
                'contents' => $contents,
                'generationConfig' => [
                    'temperature' => 0.2,
                    'maxOutputTokens' => 700,
                ],
            ]);

        if (! $response->successful()) {
            Log::warning('Gemini API returned non-2xx', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return '';
        }

        $parts = $response->json('candidates.0.content.parts', []);
        if (! is_array($parts)) {
            return '';
        }

        $texts = array_filter(array_map(
            fn ($part) => is_array($part) ? trim((string) ($part['text'] ?? '')) : '',
            $parts
        ));

        return trim(implode("\n", $texts));
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $history
     */
    private function callOpenAi(
        string $apiKey,
        string $model,
        int $timeout,
        string $systemInstruction,
        array $history,
        string $userMessage,
        ?string $baseUrl
    ): string {
        $base = rtrim($baseUrl ?: 'https://api.openai.com/v1', '/');
        $endpoint = "{$base}/chat/completions";

        $messages = [
            ['role' => 'system', 'content' => $systemInstruction],
        ];
        foreach ($history as $item) {
            $messages[] = $item;
        }
        $messages[] = ['role' => 'user', 'content' => $userMessage];

        $response = Http::timeout($timeout)
            ->withToken($apiKey)
            ->post($endpoint, [
                'model' => $model,
                'messages' => $messages,
                'temperature' => 0.2,
                'max_tokens' => 700,
            ]);

        if (! $response->successful()) {
            Log::warning('OpenAI-compatible API returned non-2xx', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return '';
        }

        return trim((string) $response->json('choices.0.message.content', ''));
    }
}
