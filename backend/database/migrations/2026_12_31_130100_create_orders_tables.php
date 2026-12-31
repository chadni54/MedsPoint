<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const PERMISSIONS = [
        'orders.view' => ['View orders', ['administrator', 'pharmacy_staff', 'dispatcher']],
        'orders.edit' => ['Enter and edit orders', ['administrator', 'pharmacy_staff', 'dispatcher']],
        'orders.dispense' => ['Dispense and pack orders', ['administrator', 'pharmacy_staff']],
    ];

    /** Table => name => rule. The services check these too; this stops a mistake in the code. */
    private const CHECKS = [
        'orders' => [
            'orders_gp_request_only_for_medspoint' => "(entry_way = 'medspoint_repeat') = (gp_request_id is not null)",
            'orders_surgery_only_for_new' => "(entry_way = 'new_from_gp') = (gp_surgery_id is not null)",
            'orders_erd_has_no_reminder' => "prescription_type <> 'erd' or set_reminder = 0",
            'orders_started_is_complete' => "status = 'received' or (dispensing_started_at is not null and dispensing_started_by is not null)",
            'orders_dispensed_before_packed' => "status in ('received', 'dispensing') or (dispensed_at is not null and dispensed_by is not null)",
        ],
        'order_items' => [
            'order_items_quantity' => 'quantity >= 1',
            'order_items_days' => 'days_of_supply >= 1',
            'order_items_dates' => 'ends_on >= start_date',
        ],
    ];

    public function up(): void
    {
        foreach (self::PERMISSIONS as $code => [$description, $userTypes]) {
            DB::table('permissions')->insert(['code' => $code, 'module' => 'orders', 'description' => $description]);
            DB::table('user_type_permissions')->insert(array_map(
                fn (string $userType) => ['user_type' => $userType, 'permission_code' => $code],
                $userTypes,
            ));
        }

        // The first order is ORD-1001.
        DB::table('number_sequences')->insert(['name' => 'orders', 'last_number' => 1000]);

        Schema::create('orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // The code as a number: ORD-10000 sorts before ORD-1001 as text.
            $table->unsignedInteger('order_number')->unique();
            $table->string('order_code', 20)->unique();
            $table->foreignUuid('patient_id')->constrained('patients');
            // Trimmed and in capitals. The index decides whether a reference is used.
            $table->string('rxweb_order_ref', 30)->unique();
            $table->string('entry_way', 20);
            $table->string('source', 20)->index();
            // Only for a new prescription from the GP. Some surgeries have no GP saved.
            $table->foreignUuid('gp_surgery_id')->nullable()->constrained('gp_surgeries');
            $table->foreignUuid('gp_id')->nullable()->constrained('gps');
            // Unique: one order for each GP request.
            $table->foreignUuid('gp_request_id')->nullable()->unique()->constrained('gp_requests');
            $table->date('prescription_date');
            // A copy: a new type of the patient does not change old orders.
            $table->string('prescription_type', 10);
            $table->boolean('set_reminder')->default(false);
            $table->string('note', 500)->nullable();
            $table->string('status', 20)->default('received');
            $table->timestamp('dispensing_started_at')->nullable();
            $table->foreignUuid('dispensing_started_by')->nullable()->constrained('users');
            // Set while the status is still "dispensing": finished, but not packed yet.
            $table->timestamp('dispensed_at')->nullable();
            $table->foreignUuid('dispensed_by')->nullable()->constrained('users');
            $table->unsignedInteger('version')->default(1);
            $table->foreignUuid('created_by')->constrained('users');
            $table->timestamp('created_at')->index();
            $table->timestamp('updated_at');

            $table->index(['status', 'created_at']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_id')->constrained('orders');
            $table->unsignedSmallInteger('position');
            // The stock is read through this.
            $table->foreignUuid('medicine_id')->constrained('medicines');
            // Copies, so that the order keeps showing what was entered.
            $table->string('medicine_name', 150);
            $table->string('strength', 50)->default('');
            // "omeprazole 20 mg", for searching.
            $table->string('medicine_key', 250);
            $table->unsignedInteger('quantity');
            $table->string('quantity_unit', 20);
            $table->unsignedSmallInteger('days_of_supply');
            $table->date('start_date');
            $table->date('ends_on')->index();
            $table->timestamp('checked_at')->nullable();
            $table->foreignUuid('checked_by')->nullable()->constrained('users');
            // The stock right after Finish dispensing.
            $table->unsignedInteger('stock_left')->nullable();

            // The medicines list has each name, strength and unit once.
            $table->unique(['order_id', 'medicine_id']);
        });

        Schema::create('order_events', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('order_id')->constrained('orders');
            $table->string('event', 40);
            $table->json('details')->nullable();
            $table->foreignUuid('done_by')->nullable()->constrained('users');
            $table->timestamp('created_at');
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
        Schema::dropIfExists('order_events');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');

        DB::table('number_sequences')->where('name', 'orders')->delete();
        DB::table('user_type_permissions')->whereIn('permission_code', array_keys(self::PERMISSIONS))->delete();
        DB::table('permissions')->whereIn('code', array_keys(self::PERMISSIONS))->delete();
    }
};
