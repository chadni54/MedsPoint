<?php

use App\Shared\Support\UkDate;
use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row. Staff change it, so it is not in config/inventory.php.
        Schema::create('inventory_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->unsignedTinyInteger('safety_buffer_percent');
            $table->foreignUuid('updated_by')->nullable()->constrained('users');
            $table->timestamp('updated_at')->nullable();
        });
        DB::table('inventory_settings')->insert(['id' => 1, 'safety_buffer_percent' => 20]);

        // The UK day on which it happened. "created_at" is when somebody typed it in.
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->date('happened_on')->nullable()->after('created_at');
        });

        DB::table('stock_movements')->select(['id', 'created_at'])->chunkById(500, function (Collection $movements): void {
            $days = $movements->groupBy(fn (object $row) => UkDate::of(CarbonImmutable::parse($row->created_at, 'UTC')));

            foreach ($days as $day => $rows) {
                DB::table('stock_movements')->whereIn('id', $rows->pluck('id'))->update(['happened_on' => $day]);
            }
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->date('happened_on')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropColumn('happened_on');
        });
        Schema::dropIfExists('inventory_settings');
    }
};
