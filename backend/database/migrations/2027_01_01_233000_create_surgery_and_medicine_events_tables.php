<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Who changed a GP surgery, a GP or a medicine, when, and what it was before. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gp_surgery_events', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('gp_surgery_id')->constrained('gp_surgeries');
            // Only when it is about one GP of the surgery.
            $table->foreignUuid('gp_id')->nullable()->constrained('gps');
            $table->string('event', 40);
            $table->json('details');
            $table->foreignUuid('done_by')->constrained('users');
            $table->timestamp('created_at');
        });

        Schema::create('medicine_events', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('medicine_id')->constrained('medicines');
            $table->string('event', 40);
            $table->json('details');
            $table->foreignUuid('done_by')->constrained('users');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medicine_events');
        Schema::dropIfExists('gp_surgery_events');
    }
};
