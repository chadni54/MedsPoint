<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** One number for the whole pharmacy. The Inventory module extends it when it is built. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medicines', function (Blueprint $table) {
            // In the unit of the medicine. Unsigned, so MySQL refuses to go below 0.
            $table->unsignedInteger('stock_quantity')->default(0)->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('medicines', function (Blueprint $table) {
            $table->dropColumn('stock_quantity');
        });
    }
};
