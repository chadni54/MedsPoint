<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The first patient is PT-1001.
        DB::table('number_sequences')->insert(['name' => 'patients', 'last_number' => 1000]);

        Schema::create('gp_surgeries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 150);
            $table->string('email', 254);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('gps', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('gp_surgery_id')->constrained('gp_surgeries');
            $table->string('full_name', 120);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('patients', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // The code as a number: PT-10000 sorts before PT-1001 as text.
            $table->unsignedInteger('code_number')->unique();
            $table->string('patient_code', 20)->unique();
            $table->char('nhs_number', 10)->unique();
            $table->string('full_name', 120);
            // full_name in lower case with single spaces, for searching and comparing.
            $table->string('name_key', 240)->index();
            $table->string('mobile', 20)->index();
            $table->string('email', 254)->nullable()->index();
            $table->foreignUuid('gp_surgery_id')->constrained('gp_surgeries');
            $table->foreignUuid('gp_id')->nullable()->constrained('gps');
            $table->string('prescription_type', 10);
            $table->date('next_gp_review')->nullable();
            $table->string('rxweb_reference', 30)->nullable();
            $table->string('delivery_note', 250)->nullable();
            $table->string('status', 10)->default('active')->index();
            $table->uuid('linked_to_patient_id')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->foreignUuid('created_by')->constrained('users');
            $table->foreignUuid('updated_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->foreign('linked_to_patient_id')->references('id')->on('patients');
        });

        Schema::create('patient_addresses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('patient_id')->constrained('patients');
            $table->string('address', 250);
            $table->string('postcode', 8)->index();
            $table->string('label', 40)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_active')->default(true);
            $table->foreignUuid('created_by')->constrained('users');
            $table->timestamps();

            // MySQL has no partial unique index. This column has a value only for the active
            // primary address, so its unique index allows one of them for each patient.
            $table->char('primary_for_patient_id', 36)
                ->nullable()
                ->storedAs('case when is_primary and is_active then patient_id end')
                ->unique();
        });

        Schema::create('patient_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('patient_id')->constrained('patients');
            $table->string('field', 60);
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->string('changed_by_type', 10);
            $table->foreignUuid('changed_by')->nullable()->constrained('users');
            $table->string('source', 30);
            $table->string('reference', 30)->nullable();
            $table->timestamp('created_at');

            $table->index(['patient_id', 'created_at']);
        });

        Schema::create('patient_exports', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('user_id')->constrained('users');
            $table->string('format', 5);
            $table->json('filters');
            $table->unsignedInteger('row_count');
            $table->timestamp('created_at');
        });

        Schema::create('patient_duplicate_dismissals', function (Blueprint $table) {
            // The lower of the two ids comes first, so each pair has one row.
            $table->foreignUuid('patient_id')->constrained('patients');
            $table->foreignUuid('other_patient_id')->constrained('patients');
            $table->foreignUuid('dismissed_by')->constrained('users');
            $table->timestamp('created_at');

            $table->primary(['patient_id', 'other_patient_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_duplicate_dismissals');
        Schema::dropIfExists('patient_exports');
        Schema::dropIfExists('patient_changes');
        Schema::dropIfExists('patient_addresses');
        Schema::dropIfExists('patients');
        Schema::dropIfExists('gps');
        Schema::dropIfExists('gp_surgeries');

        DB::table('number_sequences')->where('name', 'patients')->delete();
    }
};
