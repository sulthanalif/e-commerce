<?php

namespace App\Jobs;

use App\Models\AiSpecBatchItem;
use App\Services\ProductSpecExtractor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Baca spek satu produk dari deskripsinya. Antrean "ai" dikerjakan setelah antrean default (Shipper, impor). */
class ExtractProductSpecsJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 120;   // timeout provider AI 90 detik
    public int $tries   = 3;
    public array $backoff = [30, 120]; // provider kadang membatasi kalau terlalu sering

    public function __construct(public string $itemId)
    {
        $this->onQueue('ai');
    }

    public function handle(ProductSpecExtractor $extractor): void
    {
        $item = AiSpecBatchItem::with(['batch', 'product'])->find($this->itemId);
        if (!$item || $item->status !== 'pending' || $item->batch->status !== 'running') return; // dibatalkan

        if (!$item->product) {
            $item->update(['status' => 'failed', 'note' => 'Produk sudah dihapus.']);
        } else {
            $specs = $extractor->extractFor($item->product);
            $item->update($specs
                ? ['status' => 'done', 'specs' => $specs]
                : ['status' => 'empty', 'note' => 'Tidak ada spek teknis di deskripsi.']);
        }

        self::finishIfDone($item);
    }

    public function failed(\Throwable $e): void
    {
        $item = AiSpecBatchItem::find($this->itemId);
        if (!$item) return;
        $item->update(['status' => 'failed', 'note' => mb_substr($e->getMessage(), 0, 250)]);
        self::finishIfDone($item);
    }

    private static function finishIfDone(AiSpecBatchItem $item): void
    {
        if (!AiSpecBatchItem::where('batch_id', $item->batch_id)->where('status', 'pending')->exists()) {
            $item->batch()->where('status', 'running')->update(['status' => 'ready']);
        }
    }
}
