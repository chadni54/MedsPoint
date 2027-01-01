<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Who did what, and when. See docs/decisions/0002-one-table-for-activity-logs.md. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            // Also the order of entries from the same second.
            $table->id();
            $table->timestamp('occurred_at');
            // Empty for Medspoint itself, and for a failed login with an unknown address.
            $table->foreignUuid('user_id')->nullable()->constrained();
            // The name and role of that moment. They may change later.
            $table->string('user_name', 120);
            $table->string('user_type', 30)->nullable();
            $table->string('module', 30);
            $table->string('action', 60);
            $table->string('record_type', 30)->nullable();
            // No foreign key: it points to many tables, and a role has a code in place of an ID.
            $table->string('record_id', 36)->nullable();
            $table->string('record_label', 150)->nullable();
            $table->json('changes')->nullable();

            $table->index(['occurred_at', 'id']);
            $table->index(['user_id', 'occurred_at']);
            $table->index(['module', 'occurred_at']);
            $table->index(['action', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
