<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row for each failed attempt. Only the rescheduling is added later.
        Schema::create('delivery_failures', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('delivery_request_id')->constrained('delivery_requests');
            // Gives the rider. Unique, so that the rider and staff cannot both save the same attempt.
            $table->foreignUuid('assignment_id')->unique()->constrained('delivery_assignments');

            // Copies: rescheduling changes them on the request.
            $table->date('delivery_date');
            $table->time('slot_from')->nullable();
            $table->time('slot_to')->nullable();
            $table->string('address', 250);
            $table->string('postcode', 8);

            $table->string('reason', 30);
            $table->string('comment', 250)->nullable();
            $table->timestamp('attempted_at');
            $table->foreignUuid('recorded_by')->constrained('users');
            $table->timestamp('created_at');

            $table->timestamp('rescheduled_at')->nullable();
            $table->foreignUuid('rescheduled_by')->nullable()->constrained('users');
            $table->foreignUuid('new_assignment_id')->nullable()->constrained('delivery_assignments');

            $table->index('attempted_at');
            $table->index(['delivery_request_id', 'attempted_at']);
        });

        // Laravel cannot write check constraints, and SQLite cannot add them later.
        if (DB::getDriverName() === 'mysql') {
            DB::statement('alter table delivery_failures add constraint delivery_failures_slot_is_complete '
                .'check ((slot_from is null) = (slot_to is null))');
            DB::statement('alter table delivery_failures add constraint delivery_failures_rescheduling_is_complete '
                .'check ((rescheduled_at is null) = (rescheduled_by is null) and (rescheduled_at is null) = (new_assignment_id is null))');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_failures');
    }
};
