<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const SLOT_CHECK = 'delivery_requests_slot_is_complete';

    public function up(): void
    {
        // A row is added and later ended, never changed in another way.
        Schema::create('delivery_assignments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('delivery_request_id')->constrained('delivery_requests');
            $table->foreignUuid('rider_id')->constrained('users');
            $table->timestamp('assigned_at');
            $table->foreignUuid('assigned_by')->constrained('users');
            // Stays empty after the delivery: then this is the rider who had it last.
            $table->timestamp('ended_at')->nullable();
            $table->string('end_kind', 20)->nullable();
            $table->string('end_reason', 250)->nullable();
            $table->foreignUuid('ended_by')->nullable()->constrained('users');

            $table->index(['rider_id', 'ended_at']);

            // One current rider for each request, as open_order_id in delivery_requests.
            $table->char('current_request_id', 36)
                ->nullable()
                ->storedAs('case when ended_at is null then delivery_request_id end')
                ->unique();
        });

        // Not in the assignment: the slot stays when the rider changes.
        Schema::table('delivery_requests', function (Blueprint $table) {
            $table->time('slot_from')->nullable();
            $table->time('slot_to')->nullable();
        });

        // Laravel cannot write check constraints, and SQLite cannot add them later.
        if (DB::getDriverName() === 'mysql') {
            DB::statement('alter table delivery_requests add constraint '.self::SLOT_CHECK.' check ((slot_from is null) = (slot_to is null))');
            DB::statement('alter table delivery_assignments add constraint delivery_assignments_end_is_complete '
                .'check ((ended_at is null) = (end_kind is null) and (ended_at is null) = (ended_by is null))');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('alter table delivery_requests drop check '.self::SLOT_CHECK);
        }

        Schema::table('delivery_requests', fn (Blueprint $table) => $table->dropColumn(['slot_from', 'slot_to']));
        Schema::dropIfExists('delivery_assignments');
    }
};
