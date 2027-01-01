<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Product ID, RXWeb product reference, product name and dosage form. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medicines', function (Blueprint $table) {
            // "MED-1001". Required from the end of this migration.
            $table->string('product_code', 20)->nullable()->unique()->after('id');
            // Typed by staff from RXWeb. Null when unknown, because the index allows only one empty text.
            $table->string('rxweb_product_ref', 50)->nullable()->unique()->after('product_code');
            // The brand. Empty when there is none.
            $table->string('product_name', 150)->default('')->after('name');
            // Null for medicines from before this field, until staff enter it.
            $table->string('dosage_form', 40)->nullable()->after('strength');
            // Product name and dosage form are part of it now.
            $table->string('unique_key', 500)->change();
        });

        // Copies, like the name and strength, so that the order keeps showing what was given.
        Schema::table('order_items', function (Blueprint $table) {
            $table->string('product_name', 150)->default('')->after('strength');
            $table->string('dosage_form', 40)->nullable()->after('product_name');
        });

        $number = 1000;

        foreach (DB::table('medicines')->orderBy('created_at')->orderBy('id')->get(['id', 'unique_key']) as $medicine) {
            DB::table('medicines')->where('id', $medicine->id)->update([
                'product_code' => 'MED-'.(++$number),
                // Both new parts are empty. See Medicine::uniqueKey().
                'unique_key' => $medicine->unique_key.'||',
            ]);
        }

        DB::table('number_sequences')->insert(['name' => 'medicines', 'last_number' => $number]);

        Schema::table('medicines', function (Blueprint $table) {
            $table->string('product_code', 20)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        $oldKeys = DB::table('medicines')->pluck('unique_key', 'id')
            ->map(fn (string $key) => implode('|', array_slice(explode('|', $key), 0, -2)));

        if ($oldKeys->duplicates()->isNotEmpty()) {
            throw new RuntimeException('Some medicines differ only in product name or dosage form. Without these fields they would be the same.');
        }

        foreach ($oldKeys as $id => $key) {
            DB::table('medicines')->where('id', $id)->update(['unique_key' => $key]);
        }

        DB::table('number_sequences')->where('name', 'medicines')->delete();

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['product_name', 'dosage_form']);
        });

        Schema::table('medicines', function (Blueprint $table) {
            $table->dropUnique(['product_code']);
            $table->dropUnique(['rxweb_product_ref']);
        });

        Schema::table('medicines', function (Blueprint $table) {
            $table->dropColumn(['product_code', 'rxweb_product_ref', 'product_name', 'dosage_form']);
            $table->string('unique_key', 250)->change();
        });
    }
};
