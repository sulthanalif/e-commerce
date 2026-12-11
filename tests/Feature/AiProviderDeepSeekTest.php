<?php

namespace Tests\Feature;

use App\Services\AiProviderService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiProviderDeepSeekTest extends TestCase
{
    public function test_deepseek_uses_openai_format_on_deepseek_endpoint(): void
    {
        Http::fake(['api.deepseek.com/*' => Http::response([
            'choices' => [['message' => ['content' => 'Halo']]],
        ])]);

        $result = (new AiProviderService())->testConnectionWith('deepseek', 'sk-test-1234567890', 'deepseek-chat');

        $this->assertTrue($result['success'], $result['message']);
        Http::assertSent(fn ($req) => $req->url() === 'https://api.deepseek.com/chat/completions'
            && $req['model'] === 'deepseek-chat'
            && $req->hasHeader('Authorization', 'Bearer sk-test-1234567890'));
    }

    public function test_custom_provider_posts_to_given_base_url(): void
    {
        Http::fake(['ai.helipod.io/*' => Http::response([
            'choices' => [['message' => ['content' => 'Halo']]],
        ])]);

        foreach (['https://ai.helipod.io/v1', 'https://ai.helipod.io/v1/chat/completions/'] as $base) {
            $result = (new AiProviderService())->testConnectionWith('custom', 'hk-test', 'deepseek-v4.1-flash', $base);
            $this->assertTrue($result['success'], $result['message']);
        }

        Http::assertSentCount(2);
        Http::assertSent(fn ($req) => $req->url() === 'https://ai.helipod.io/v1/chat/completions'
            && $req['model'] === 'deepseek-v4.1-flash');
    }
}
