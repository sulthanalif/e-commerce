<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Fix products where description was double-encoded during import.
        // Pattern: <p>&lt;p&gt;text&lt;/p&gt;</p> — outer <p> wrapper + HTML-entity-encoded inner HTML.
        // Fix: strip outer <p> wrappers, concatenate inner content, then html_entity_decode.
        DB::table('products')
            ->whereNotNull('description')
            ->where('description', 'like', '%&lt;%')
            ->orderBy('id')
            ->each(function ($row) {
                $desc = $row->description;

                // Collect inner content from each <p>...</p> block
                preg_match_all('/<p>(.*?)<\/p>/s', $desc, $matches);

                if (empty($matches[1])) {
                    return;
                }

                $hasEntities = false;
                $parts       = [];
                foreach ($matches[1] as $inner) {
                    if (str_contains($inner, '&lt;')) {
                        $hasEntities = true;
                    }
                    $parts[] = $inner;
                }

                if (! $hasEntities) {
                    return; // no double-encoding, skip
                }

                // Join parts (lines) and decode HTML entities to recover the original HTML
                $joined = implode("\n", $parts);
                $fixed  = html_entity_decode($joined, ENT_QUOTES | ENT_HTML5, 'UTF-8');

                DB::table('products')->where('id', $row->id)->update(['description' => $fixed]);
            });
    }

    public function down(): void
    {
        // Not reversible — data migration only
    }
};
