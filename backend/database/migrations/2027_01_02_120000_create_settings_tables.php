<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Two people who edit one surgery must not undo each other.
        Schema::table('gp_surgeries', function (Blueprint $table) {
            $table->unsignedInteger('version')->default(1);
        });

        // One row for each message of App\Domains\Settings\Enums\PatientMessage.
        Schema::create('patient_message_settings', function (Blueprint $table) {
            $table->string('message', 30)->primary();
            $table->boolean('by_email');
            $table->unsignedInteger('version')->default(1);
            $table->foreignUuid('updated_by')->nullable()->constrained('users');
            $table->timestamp('updated_at')->nullable();
        });

        // Reminders went by email before this setting existed.
        DB::table('patient_message_settings')->insert(['message' => 'reminder_to_order', 'by_email' => true]);
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_message_settings');
        Schema::table('gp_surgeries', fn (Blueprint $table) => $table->dropColumn('version'));
    }
};
