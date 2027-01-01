<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The request, rider and package are read through the failed attempt: copies could disagree.
        Schema::create('delivery_returns', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('delivery_failure_id')->unique()->constrained('delivery_failures');
            $table->timestamp('started_at');
            $table->foreignUuid('started_by')->constrained('users');
            // Empty until the rider records it. Staff can confirm without it.
            $table->timestamp('brought_back_at')->nullable();
            $table->string('rider_comment', 250)->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->foreignUuid('confirmed_by')->nullable()->constrained('users');
            $table->string('staff_comment', 250)->nullable();

            $table->index(['confirmed_at', 'started_at']);
        });

        // Laravel cannot write check constraints, and SQLite cannot add them later.
        if (DB::getDriverName() === 'mysql') {
            DB::statement('alter table delivery_returns add constraint delivery_returns_confirmation_is_complete '
                .'check ((confirmed_at is null) = (confirmed_by is null) and (staff_comment is null or confirmed_at is not null))');
            DB::statement('alter table delivery_returns add constraint delivery_returns_rider_comment_has_time '
                .'check (rider_comment is null or brought_back_at is not null)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_returns');
    }
};
