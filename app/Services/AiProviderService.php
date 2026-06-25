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

    public function __construct()
    {
        $settings = StoreSetting::allAsArray();
        $this->provider    = $settings['chat_ai_provider']    ?? 'gemini';
        $this->apiKey      = $settings['chat_ai_api_key']     ?? '';
        $this->model       = $settings['chat_ai_model']       ?? 'gemini-2.5-flash';
        $this->temperature = (float) ($settings['chat_ai_temperature'] ?? 0.7);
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
        try {
            return match ($this->provider) {
                'openai' => $this->chatOpenAi($messages, $toolDeclarations, $systemPrompt),
                'claude' => $this->chatClaude($messages, $toolDeclarations, $systemPrompt),
                default  => $this->chatGemini($messages, $toolDeclarations, $systemPrompt),
            };
        } catch (\RuntimeException $e) {
            $is503 = str_contains($e->getMessage(), '503') || str_contains($e->getMessage(), 'high demand');

            if ($is503) {
                // 1x retry langsung tanpa sleep
                return match ($this->provider) {
                    'openai' => $this->chatOpenAi($messages, $toolDeclarations, $systemPrompt),
                    'claude' => $this->chatClaude($messages, $toolDeclarations, $systemPrompt),
                    default  => $this->chatGemini($messages, $toolDeclarations, $systemPrompt),
                };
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
    public function testConnectionWith(string $provider, string $apiKey, string $model): array
    {
        $this->provider = $provider;
        $this->apiKey   = $apiKey;
        $this->model    = $model;
        return $this->testConnection();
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
                        'response' => is_array($res) ? $res : ['output' => (string) $res],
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

        $response = Http::timeout(20)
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

    private function chatOpenAi(array $messages, array $toolDeclarations, string $systemPrompt): array
    {
        $openAiMessages = [['role' => 'system', 'content' => $systemPrompt]];
        foreach ($messages as $m) {
            if (!empty($m['_fc'])) {
                $args = array_filter($m['_args'] ?? [], fn($k) => !str_starts_with($k, '_'), ARRAY_FILTER_USE_KEY);
                $openAiMessages[] = [
                    'role'       => 'assistant',
                    'tool_calls' => [['id' => 'call_' . $m['_name'], 'type' => 'function', 'function' => [
                        'name'      => $m['_name'],
                        'arguments' => json_encode(empty($args) ? new \stdClass() : $args),
                    ]]],
                ];
            } elseif (!empty($m['_fr'])) {
                $res = $m['_result'];
                $openAiMessages[] = [
                    'role'         => 'tool',
                    'tool_call_id' => 'call_' . $m['_name'],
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

        $response = Http::timeout(20)
            ->withToken($this->apiKey)
            ->post('https://api.openai.com/v1/chat/completions', $body);

        $data = $response->json();

        if (isset($data['error'])) {
            $errMsg  = $data['error']['message'] ?? 'Unknown error';
            $errCode = $data['error']['code'] ?? $data['error']['type'] ?? $response->status();
            throw new \RuntimeException("OpenAI API error ({$errCode}): {$errMsg}");
        }
        if ($response->failed()) {
            throw new \RuntimeException("HTTP {$response->status()}: gagal menghubungi OpenAI API.");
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
        foreach ($messages as $m) {
            if (!empty($m['_fc'])) {
                $args = array_filter($m['_args'] ?? [], fn($k) => !str_starts_with($k, '_'), ARRAY_FILTER_USE_KEY);
                $claudeMessages[] = [
                    'role'    => 'assistant',
                    'content' => [['type' => 'tool_use', 'id' => 'tu_' . $m['_name'], 'name' => $m['_name'], 'input' => empty($args) ? new \stdClass() : $args]],
                ];
            } elseif (!empty($m['_fr'])) {
                $res = $m['_result'];
                $claudeMessages[] = [
                    'role'    => 'user',
                    'content' => [['type' => 'tool_result', 'tool_use_id' => 'tu_' . $m['_name'],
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
            'max_tokens' => 1024,
            'system'     => $systemPrompt,
            'messages'   => $claudeMessages,
        ];

        if (!empty($toolDeclarations)) {
            $body['tools'] = array_map(fn($t) => [
                'name'         => $t['name'],
                'description'  => $t['description'],
                'input_schema' => $t['parameters'],
            ], $toolDeclarations);
        }

        $response = Http::timeout(20)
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

        $content = $data['content'][0] ?? null;

        if (($content['type'] ?? '') === 'tool_use') {
            return [
                'text'      => null,
                'tool_call' => [
                    'name' => $content['name'],
                    'args' => $content['input'] ?? [],
                ],
            ];
        }

        return [
            'text'      => $content['text'] ?? '',
            'tool_call' => null,
        ];
    }
}
