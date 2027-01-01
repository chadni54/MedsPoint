<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** An address that staff typed for one delivery is not an address of the patient. */
    public function up(): void
    {
        Schema::table('delivery_requests', fn (Blueprint $table) => $table->uuid('patient_address_id')->nullable()->change());
    }

    public function down(): void
    {
        Schema::table('delivery_requests', fn (Blueprint $table) => $table->uuid('patient_address_id')->nullable(false)->change());
    }
};
