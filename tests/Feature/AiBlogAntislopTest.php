<?php

namespace Tests\Feature;

use App\Services\AiToolsService;
use Tests\TestCase;

class AiBlogAntislopTest extends TestCase
{
    public function test_strip_dashes(): void
    {
        $this->assertSame('RAM DDR5, lebih cepat, cocok untuk gaming.', AiToolsService::stripDashes('RAM DDR5 — lebih cepat — cocok untuk gaming.'));
        $this->assertSame('Seri 2020-2024 masih dijual.', AiToolsService::stripDashes('Seri 2020–2024 masih dijual.'));
        $this->assertSame('Pilih SSD NVMe.', AiToolsService::stripDashes('Pilih SSD NVMe —.'));
    }

    public function test_seo_analysis_flags_ai_phrases(): void
    {
        $analyze = fn (string $html) => (new \ReflectionMethod(AiToolsService::class, 'analyzeBlogSeo'))
            ->invoke(app(AiToolsService::class), ['title' => 'Tips PC', 'content' => $html])['checks']['writing_style'];

        $slop = $analyze('<p>Di era digital, PC gaming bukan sekadar hobi — ini revolusioner. Semoga bermanfaat!</p>');
        $this->assertSame('warn', $slop['status']);
        $this->assertStringContainsString('di era digital', $slop['info']);
        $this->assertStringContainsString('dash', $slop['info']);

        $this->assertSame('ok', $analyze('<p>Kamu butuh PSU 650 watt untuk RTX 4060.</p>')['status']);
    }
}
