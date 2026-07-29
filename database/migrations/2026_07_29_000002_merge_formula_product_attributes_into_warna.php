<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Import produk pernah membaca RUMUS Excel, bukan hasilnya, sehingga 445 baris
     * `product_attributes` bernama `=_xlfn.IFS(OR(W2="Hitam",...), "Warna","")`
     * sepanjang 148 karakter. Nama itu ikut tersimpan di `products.attribute_names`
     * dan membuat bulk edit produk menolak seluruh batch.
     *
     * Semua rumus tersebut menghasilkan "Warna" dan nilainya memang warna, jadi
     * digabung ke atribut "Warna" yang sudah ada. Baris lama dicadangkan ke
     * `product_attribute_formula_backup` supaya `down()` bisa mengembalikannya.
     */
    private const BACKUP_TABLE = 'product_attribute_formula_backup';

    public function up(): void
    {
        Schema::create(self::BACKUP_TABLE, function (Blueprint $table) {
            $table->id();
            $table->string('kind', 20);      // attribute | value | product
            $table->string('ref_id', 26);
            $table->json('payload');
        });

        $formulas = DB::table('product_attributes')->where('name', 'like', '=%')->get();

        if ($formulas->isEmpty()) {
            return;
        }

        $warnaId = $this->canonicalWarnaId();
        $ids     = $formulas->pluck('id');

        $this->backup('attribute', $formulas->map(fn ($a) => [$a->id, (array) $a]));

        $values = DB::table('product_attribute_values')->whereIn('attribute_id', $ids)->get();
        $this->backup('value', $values->map(fn ($v) => [$v->id, ['attribute_id' => $v->attribute_id]]));

        DB::table('product_attribute_values')
            ->whereIn('attribute_id', $ids)
            ->update(['attribute_id' => $warnaId]);

        DB::table('product_attributes')->whereIn('id', $ids)->delete();

        $this->rewriteProductAttributeNames();
    }

    public function down(): void
    {
        if (! Schema::hasTable(self::BACKUP_TABLE)) {
            return;
        }

        foreach ($this->restore('attribute') as $id => $row) {
            DB::table('product_attributes')->updateOrInsert(['id' => $id], $row);
        }

        foreach ($this->restore('value') as $id => $row) {
            DB::table('product_attribute_values')->where('id', $id)->update($row);
        }

        foreach ($this->restore('product') as $id => $row) {
            DB::table('products')->where('id', $id)->update($row);
        }

        Schema::dropIfExists(self::BACKUP_TABLE);
    }

    /** Atribut "Warna" yang sah; dibuat kalau memang belum ada. */
    private function canonicalWarnaId(): string
    {
        $id = DB::table('product_attributes')->where('name', 'Warna')->value('id');

        if ($id) {
            return $id;
        }

        $id = (string) Str::ulid();
        DB::table('product_attributes')->insert([
            'id'         => $id,
            'name'       => 'Warna',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }

    /** Ganti nama rumus di `products.attribute_names` jadi "Warna", tanpa duplikat. */
    private function rewriteProductAttributeNames(): void
    {
        $rows = DB::table('products')
            ->whereNotNull('attribute_names')
            ->select('id', 'attribute_names')
            ->get();

        foreach ($rows as $row) {
            $names = json_decode($row->attribute_names, true);

            if (! is_array($names) || ! $this->hasFormula($names)) {
                continue;
            }

            $clean = array_values(array_unique(array_map(
                fn ($n) => is_string($n) && str_starts_with($n, '=') ? 'Warna' : $n,
                $names,
            )));

            $this->backup('product', collect([[$row->id, ['attribute_names' => $row->attribute_names]]]));

            DB::table('products')->where('id', $row->id)->update([
                'attribute_names' => json_encode($clean),
            ]);
        }
    }

    private function hasFormula(array $names): bool
    {
        foreach ($names as $n) {
            if (is_string($n) && str_starts_with($n, '=')) {
                return true;
            }
        }

        return false;
    }

    /** @param  \Illuminate\Support\Collection<int,array{0:string,1:array}>  $entries */
    private function backup(string $kind, $entries): void
    {
        $chunks = $entries
            ->map(fn ($e) => ['kind' => $kind, 'ref_id' => $e[0], 'payload' => json_encode($e[1])])
            ->chunk(500);

        foreach ($chunks as $chunk) {
            DB::table(self::BACKUP_TABLE)->insert($chunk->values()->toArray());
        }
    }

    /** @return array<string,array> ref_id => payload */
    private function restore(string $kind): array
    {
        return DB::table(self::BACKUP_TABLE)
            ->where('kind', $kind)
            ->get()
            ->mapWithKeys(fn ($r) => [$r->ref_id => json_decode($r->payload, true)])
            ->toArray();
    }
};
