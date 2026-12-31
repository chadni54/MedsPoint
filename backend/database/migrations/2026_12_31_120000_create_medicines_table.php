<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A small list to choose from. The Medicines module extends it when its requirements exist. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medicines', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 150);
            // Empty for medicines without one, such as some inhalers.
            $table->string('strength', 50)->default('');
            $table->string('unit', 20);
            // Name, strength and unit without letter case and spaces, so "20mg" is "20 mg".
            $table->string('unique_key', 250)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medicines');
    }
};
