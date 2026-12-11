<?php

namespace App\Services;

use App\Models\StoreSetting;
use Illuminate\Support\Facades\Http;

class AiProviderService
{
    private string $provider;
    private string $apiKey;
    private string $model;
    private float $temperature;
    private string $baseUrl;

    public function __construct()
    {
        $settings = StoreSetting::allAsArray();
        $this->provider    = $settings['chat_ai_provider']    ?? 'gemini';
        $this->apiKey      = $settings['chat_ai_api_key']     ?? '';
        $this->model       = $settings['chat_ai_model']       ?? 'gemini-2.5-flash';
        $this->temperature = (float) ($settings['chat_ai_temperature'] ?? 0.7);
        $this->baseUrl     = $settings['chat_ai_base_url']    ?? '';
    }

    /**
     * Send a chat request to the configured AI provider.
     *
     * @param  array  $messages          [['role' => 'user'|'model'|'assistant', 'content' => '...']]
     * @param  array  $toolDeclarations  Provider-agnostic tool list from AiToolsService
     * @param  string $systemPrompt
     * @return array  ['text' => string, 'tool_call' => ?array]
     */
    public function chat(array $messages, array $toolDeclarations, string $systemPrompt): array
    {
        $send = fn () => match ($this->provider) {
            'openai'   => $this->chatOpenAi($messages, $toolDeclarations, $systemPrompt),
            // DeepSeek kompatibel dengan format OpenAI, cuma beda endpoint
            'deepseek' => $this->chatOpenAi($messages, $toolDeclarations, $systemPrompt, 'https://api.deepseek.com/chat/completions', 'DeepSeek'),
            // gateway kompatibel OpenAI (Helipod, OpenRouter, dll)
            'custom'   => $this->chatOpenAi($messages, $toolDeclarations, $systemPrompt, self::completionsUrl($this->baseUrl), parse_url($this->baseUrl, PHP_URL_HOST) ?: 'Custom'),
            'claude'   => $this->chatClaude($messages, $toolDeclarations, $systemPrompt),
            default    => $this->chatGemini($messages, $toolDeclarations, $systemPrompt),
        };

        try {
            return $send();
        } catch (\RuntimeException $e) {
            $is503 = str_contains($e->getMessage(), '503') || str_contains($e->getMessage(), 'high demand');

            if ($is503) {
                return $send(); // 1x retry langsung tanpa sleep
            }

            throw $e;
        }
    }

    /**
     * Test connection menggunakan config yang sudah di-set.
     * Return ['success' => bool, 'message' => string]
     */
    public function testConnection(): array
    {
        try {
            $result = $this->chat(
                [['role' => 'user', 'content' => 'Halo, balas dengan satu kata saja.']],
                [],
                'Kamu adalah asisten singkat.'
            );
            if (isset($result['text']) && strlen($result['text']) > 0) {
                return ['success' => true, 'message' => 'Koneksi berhasil! Respons: "' . mb_substr($result['text'], 0, 80) . '"'];
            }
            return ['success' => false, 'message' => 'API merespons tapi tidak ada teks yang dikembalikan.'];
        } catch (\Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Test koneksi dengan credential spesifik (untuk halaman setelan sebelum disimpan).
     */
    public function testConnectionWith(string $provider, string $apiKey, string $model, string $baseUrl = ''): array
    {
        $this->provider = $provider;
        $this->apiKey   = $apiKey;
        $this->model    = $model;
        $this->baseUrl  = $baseUrl;
        return $this->testConnection();
    }

    /** Terima base URL (…/v1) maupun endpoint lengkap (…/v1/chat/completions). */
    public static function completionsUrl(string $baseUrl): string
    {
        $url = rtrim($baseUrl, '/');
        return str_ends_with($url, '/chat/completions') ? $url : $url . '/chat/completions';
    }

    /** _fr selalu tepat setelah _fc-nya, jadi keduanya memakai posisi _fc sebagai ID. */
    private function callIndex(int $i, array $m): int
    {
        return empty($m['_fr']) ? $i : $i - 1;
    }

    // ─── Gemini ──────────────────────────────────────────────────────────────

    private function chatGemini(array $messages, array $toolDeclarations, string $systemPrompt): array
    {
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$this->model}:generateContent";

        $contents = [];
        foreach ($messages as $m) {
            if (!empty($m['_fc'])) {
                // Model function call (dari agentic loop)
                $args = array_filter($m['_args'] ?? [], fn($k) => !str_starts_with($k, '_'), ARRAY_FILTER_USE_KEY);
                $contents[] = [
                    'role'  => 'model',
                    'parts' => [['functionCall' => ['name' => $m['_name'], 'args' => empty($args) ? new \stdClass() : $args]]],
                ];
            } elseif (!empty($m['_fr'])) {
                // Function response (hasil tool)
                $res = $m['_result'];
                $contents[] = [
                    'role'  => 'user',
                    'parts' => [['functionResponse' => [
                        'name'     => $m['_name'],
                        // Gemini menolak array list, response wajib object
                        'response' => is_array($res) && !array_is_list($res) ? $res : ['output' => $res],
                    ]]],
                ];
            } else {
                // Pesan teks biasa
                $contents[] = [
                    'role'  => $m['role'] === 'assistant' ? 'model' : $m['role'],
                    'parts' => [['text' => $m['content'] ?? '']],
                ];
            }
        }

        $body = [
            'system_instruction' => ['parts' => [['text' => $systemPrompt]]],
            'contents'           => $contents,
            'generationConfig'   => ['temperature' => $this->temperature],
        ];

        if (!empty($toolDeclarations)) {
            $body['tools'] = [['functionDeclarations' => array_map(
                fn($t) => [
                    'name'        => $t['name'],
                    'description' => $t['description'],
                    'parameters'  => $t['parameters'],
                ],
                $toolDeclarations
            )]];
        }

        $response = Http::timeout(90)
            ->withHeaders(['x-goog-api-key' => $this->apiKey])
            ->post($url, $body);
        $data = $response->json();

        // Tangkap error dari Gemini API
        if (isset($data['error'])) {
            $errMsg  = $data['error']['message'] ?? 'Unknown error';
            $errCode = $data['error']['code'] ?? $response->status();
            throw new \RuntimeException("Gemini API error ({$errCode}): {$errMsg}");
        }

        if ($response->failed()) {
            throw new \RuntimeException("HTTP {$response->status()}: gagal menghubungi Gemini API.");
        }

        $parts = $data['candidates'][0]['content']['parts'] ?? [];

        $text = null;
        $toolCall = null;
        foreach ($parts as $part) {
            if (isset($part['text'])) {
                $text = ($text ?? '') . $part['text'];
            }
            if (isset($part['functionCall'])) {
                $toolCall = [
                    'name' => $part['functionCall']['name'],
                    'args' => $part['functionCall']['args'] ?? [],
                ];
            }
        }

        if ($toolCall) {
            return ['text' => $text, 'tool_call' => $toolCall];
        }

        return ['text' => $text ?? '', 'tool_call' => null];
    }

    // ─── OpenAI ──────────────────────────────────────────────────────────────

    private function chatOpenAi(
        array $messages,
        array $toolDeclarations,
        string $systemPrompt,
        string $url = 'https://api.openai.com/v1/chat/completions',
        string $label = 'OpenAI',
    ): array
    {
        $openAiMessages = [['role' => 'system', 'content' => $systemPrompt]];
        foreach ($messages as $i => $m) {
            $callId = 'call_' . $this->callIndex($i, $m) . '_' . ($m['_name'] ?? '');
            if (!empty($m['_fc'])) {
                $args = array_filter($m['_args'] ?? [], fn($k) => !str_starts_with($k, '_'), ARRAY_FILTER_USE_KEY);
                $openAiMessages[] = [
                    'role'       => 'assistant',
                    'tool_calls' => [['id' => $callId, 'type' => 'function', 'function' => [
                        'name'      => $m['_name'],
                        'arguments' => json_encode(empty($args) ? new \stdClass() : $args),
                    ]]],
                ];
            } elseif (!empty($m['_fr'])) {
                $res = $m['_result'];
                $openAiMessages[] = [
                    'role'         => 'tool',
                    'tool_call_id' => $callId,
                    'content'      => json_encode(is_array($res) ? $res : ['output' => (string) $res], JSON_UNESCAPED_UNICODE),
                ];
            } else {
                $openAiMessages[] = [
                    'role'    => $m['role'] === 'model' ? 'assistant' : $m['role'],
                    'content' => $m['content'] ?? '',
                ];
            }
        }

        $body = [
            'model'       => $this->model,
            'messages'    => $openAiMessages,
            'temperature' => $this->temperature,
        ];

        if (!empty($toolDeclarations)) {
            $body['tools'] = array_map(fn($t) => [
                'type'     => 'function',
                'function' => [
                    'name'        => $t['name'],
                    'description' => $t['description'],
                    'parameters'  => $t['parameters'],
                ],
            ], $toolDeclarations);
            $body['tool_choice'] = 'auto';
        }

        $response = Http::timeout(90)
            ->withToken($this->apiKey)
            ->post($url, $body);

        $data = $response->json();

        if (isset($data['error'])) {
            $errMsg  = $data['error']['message'] ?? 'Unknown error';
            $errCode = $data['error']['code'] ?? $data['error']['type'] ?? $response->status();
            throw new \RuntimeException("{$label} API error ({$errCode}): {$errMsg}");
        }
        if ($response->failed()) {
            throw new \RuntimeException("HTTP {$response->status()}: gagal menghubungi {$label} API.");
        }

        $message = $data['choices'][0]['message'] ?? null;

        if (isset($message['tool_calls'][0])) {
            $tc = $message['tool_calls'][0];
            return [
                'text'      => null,
                'tool_call' => [
                    'name' => $tc['function']['name'],
                    'args' => json_decode($tc['function']['arguments'], true) ?? [],
                ],
            ];
        }

        return [
            'text'      => $message['content'] ?? '',
            'tool_call' => null,
        ];
    }

    // ─── Claude (Anthropic) ──────────────────────────────────────────────────

    private function chatClaude(array $messages, array $toolDeclarations, string $systemPrompt): array
    {
        $claudeMessages = [];
        foreach ($messages as $i => $m) {
            $callId = 'tu_' . $this->callIndex($i, $m) . '_' . ($m['_name'] ?? '');
            if (!empty($m['_fc'])) {
                $args = array_filter($m['_args'] ?? [], fn($k) => !str_starts_with($k, '_'), ARRAY_FILTER_USE_KEY);
                $claudeMessages[] = [
                    'role'    => 'assistant',
                    'content' => [['type' => 'tool_use', 'id' => $callId, 'name' => $m['_name'], 'input' => empty($args) ? new \stdClass() : $args]],
                ];
            } elseif (!empty($m['_fr'])) {
                $res = $m['_result'];
                $claudeMessages[] = [
                    'role'    => 'user',
                    'content' => [['type' => 'tool_result', 'tool_use_id' => $callId,
                        'content' => json_encode(is_array($res) ? $res : ['output' => (string) $res], JSON_UNESCAPED_UNICODE)]],
                ];
            } else {
                $claudeMessages[] = [
                    'role'    => $m['role'] === 'model' ? 'assistant' : $m['role'],
                    'content' => $m['content'] ?? '',
                ];
            }
        }

        $body = [
            'model'      => $this->model,
            // blog post 600+ kata dikirim sebagai argumen tool, 1024 terlalu kecil
            'max_tokens'  => 8192,
            'temperature' => $this->temperature,
            'system'      => $systemPrompt,
            'messages'   => $claudeMessages,
        ];

        if (!empty($toolDeclarations)) {
            $body['tools'] = array_map(fn($t) => [
                'name'         => $t['name'],
                'description'  => $t['description'],
                'input_schema' => $t['parameters'],
            ], $toolDeclarations);
        }

        $response = Http::timeout(90)
            ->withHeaders([
                'x-api-key'         => $this->apiKey,
                'anthropic-version' => '2023-06-01',
            ])
            ->post('https://api.anthropic.com/v1/messages', $body);

        $data = $response->json();

        if (($data['type'] ?? '') === 'error' || isset($data['error'])) {
            $err     = $data['error'] ?? $data;
            $errMsg  = $err['message'] ?? 'Unknown error';
            $errCode = $err['type'] ?? $response->status();
            throw new \RuntimeException("Claude API error ({$errCode}): {$errMsg}");
        }
        if ($response->failed()) {
            throw new \RuntimeException("HTTP {$response->status()}: gagal menghubungi Claude API.");
        }

        // Claude sering kirim blok teks dulu lalu tool_use, jadi baca semua blok
        $text     = '';
        $toolCall = null;
        foreach ($data['content'] ?? [] as $block) {
            if (($block['type'] ?? '') === 'text') {
                $text .= $block['text'];
            } elseif (($block['type'] ?? '') === 'tool_use' && !$toolCall) {
                $toolCall = ['name' => $block['name'], 'args' => $block['input'] ?? []];
            }
        }

        if (($data['stop_reason'] ?? '') === 'max_tokens' && $toolCall) {
            throw new \RuntimeException('Respons AI terpotong (max_tokens). Coba minta konten yang lebih pendek.');
        }

        return ['text' => $toolCall ? ($text ?: null) : $text, 'tool_call' => $toolCall];
    }
}
