<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The name, number and status of a rider are in users. The permissions exist already. */
    public function up(): void
    {
        // The first rider is RD-1001.
        DB::table('number_sequences')->insert(['name' => 'riders', 'last_number' => 1000]);

        Schema::create('rider_profiles', function (Blueprint $table) {
            $table->foreignUuid('user_id')->primary()->constrained('users');
            // The code as a number: RD-10000 sorts before RD-1001 as text.
            $table->unsignedInteger('rider_number')->unique();
            $table->string('rider_code', 20)->unique();
            $table->string('rider_type', 20)->index();
            $table->string('pin_hash');
            $table->boolean('must_change_pin')->default(true);
            $table->timestamp('pin_locked_at')->nullable();
            // One switch for every date. Only the rider changes it.
            $table->boolean('is_available')->default(true);
            $table->timestamp('availability_changed_at')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rider_profiles');

        DB::table('number_sequences')->where('name', 'riders')->delete();
    }
};
