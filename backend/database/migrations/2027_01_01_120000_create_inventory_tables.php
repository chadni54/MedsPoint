<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    private const PERMISSIONS = [
        'inventory.view' => ['View stock and its history', ['administrator', 'pharmacy_staff', 'dispatcher']],
        'inventory.edit' => ['Record stock in and stock out', ['administrator', 'pharmacy_staff']],
        'inventory.adjust' => ['Correct stock and batches, and set stock levels', ['administrator', 'pharmacy_staff']],
    ];

    /** Table => name => rule. The services check these too; this stops a mistake in the code. */
    private const CHECKS = [
        'medicines' => [
            'medicines_levels' => 'minimum_stock is null or reorder_level is null or reorder_level >= minimum_stock',
            'medicines_pack_size' => 'pack_size is null or pack_size >= 1',
        ],
        'stock_movements' => [
            'stock_movements_change' => "quantity_change <> 0 or kind = 'batch_corrected'",
            'stock_movements_reason' => "kind not in ('stock_out', 'adjustment') or reason is not null",
            'stock_movements_order' => "(kind = 'dispensed') = (order_item_id is not null)",
        ],
    ];

    public function up(): void
    {
        foreach (self::PERMISSIONS as $code => [$description, $userTypes]) {
            DB::table('permissions')->insert(['code' => $code, 'module' => 'inventory', 'description' => $description]);
            DB::table('user_type_permissions')->insert(array_map(
                fn (string $userType) => ['user_type' => $userType, 'permission_code' => $code],
                $userTypes,
            ));
        }

        Schema::table('medicines', function (Blueprint $table) {
            // All in the unit of the medicine. Empty means not set.
            $table->unsignedInteger('pack_size')->nullable()->after('unit');
            $table->unsignedInteger('minimum_stock')->nullable();
            $table->unsignedInteger('reorder_level')->nullable();
        });

        // The stock of a medicine is the sum of its batches. It is not saved anywhere else.
        Schema::create('stock_batches', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('medicine_id')->constrained('medicines');
            // In capitals. Empty for the stock from before batches were recorded.
            $table->string('batch_number', 50)->default('');
            // The last day on which it may be used. Empty when nobody recorded it.
            $table->date('expires_on')->nullable();
            // Unsigned, so MySQL refuses to go below 0.
            $table->unsignedInteger('quantity');
            $table->timestamps();

            $table->unique(['medicine_id', 'batch_number']);
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            // The order of the history.
            $table->id();
            $table->foreignUuid('medicine_id')->constrained('medicines');
            // Empty only for orders dispensed before batches were recorded.
            $table->foreignUuid('batch_id')->nullable()->constrained('stock_batches');
            $table->string('kind', 20);
            $table->integer('quantity_change');
            // Everything on the shelf after this change, expired batches included.
            $table->unsignedInteger('stock_after');
            $table->string('reason', 30)->nullable();
            $table->string('reference', 60)->nullable();
            $table->string('note', 500)->nullable();
            $table->foreignUuid('order_item_id')->nullable()->constrained('order_items');
            // Made by the form, so that sending it twice changes the stock once.
            $table->uuid('request_id')->nullable()->unique();
            $table->foreignUuid('done_by')->nullable()->constrained('users');
            $table->timestamp('created_at');

            $table->unique(['order_item_id', 'batch_id']);
            $table->index(['kind', 'medicine_id', 'created_at']);
        });

        $this->copyPastUsage();
        $this->moveStockToBatches();

        Schema::table('medicines', function (Blueprint $table) {
            $table->dropColumn('stock_quantity');
        });

        // Laravel cannot write check constraints, and SQLite cannot add them later.
        if (DB::getDriverName() === 'mysql') {
            foreach (self::CHECKS as $table => $checks) {
                foreach ($checks as $name => $rule) {
                    DB::statement("alter table {$table} add constraint {$name} check ({$rule})");
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('medicines', function (Blueprint $table) {
            $table->unsignedInteger('stock_quantity')->default(0)->after('is_active');
        });

        DB::table('medicines')->update(['stock_quantity' => DB::raw(
            '(select coalesce(sum(quantity), 0) from stock_batches where stock_batches.medicine_id = medicines.id)',
        )]);

        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stock_batches');

        if (DB::getDriverName() === 'mysql') {
            foreach (array_keys(self::CHECKS['medicines']) as $name) {
                DB::statement("alter table medicines drop constraint {$name}");
            }
        }

        Schema::table('medicines', function (Blueprint $table) {
            $table->dropColumn(['pack_size', 'minimum_stock', 'reorder_level']);
        });

        DB::table('user_type_permissions')->whereIn('permission_code', array_keys(self::PERMISSIONS))->delete();
        DB::table('permissions')->whereIn('code', array_keys(self::PERMISSIONS))->delete();
    }

    /** Dispensed orders are usage too, so the forecast does not have to wait for new history. */
    private function copyPastUsage(): void
    {
        DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('medicines', 'medicines.id', '=', 'order_items.medicine_id')
            ->whereNotNull('orders.dispensed_at')
            // A quantity in another unit would spoil the average.
            ->whereColumn('order_items.quantity_unit', 'medicines.unit')
            ->orderBy('orders.dispensed_at')
            ->orderBy('order_items.id')
            ->select('order_items.id', 'order_items.medicine_id', 'quantity', 'stock_left', 'dispensed_at', 'dispensed_by')
            ->get()
            ->map(fn (object $item) => [
                'medicine_id' => $item->medicine_id,
                'kind' => 'dispensed',
                'quantity_change' => -$item->quantity,
                'stock_after' => $item->stock_left ?? 0,
                'order_item_id' => $item->id,
                'done_by' => $item->dispensed_by,
                'created_at' => $item->dispensed_at,
            ])
            ->chunk(500)
            ->each(fn ($rows) => DB::table('stock_movements')->insert($rows->values()->all()));
    }

    /** Nobody recorded a batch number or an expiry date so far, so both stay empty. */
    private function moveStockToBatches(): void
    {
        foreach (DB::table('medicines')->where('stock_quantity', '>', 0)->get(['id', 'stock_quantity']) as $medicine) {
            $batchId = (string) Str::uuid7();

            DB::table('stock_batches')->insert([
                'id' => $batchId,
                'medicine_id' => $medicine->id,
                'quantity' => $medicine->stock_quantity,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('stock_movements')->insert([
                'medicine_id' => $medicine->id,
                'batch_id' => $batchId,
                'kind' => 'opening',
                'quantity_change' => $medicine->stock_quantity,
                'stock_after' => $medicine->stock_quantity,
                'created_at' => now(),
            ]);
        }
    }
};
