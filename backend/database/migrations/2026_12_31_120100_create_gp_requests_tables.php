<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const PERMISSIONS = [
        'gp_requests.view' => 'View GP requests',
        'gp_requests.edit' => 'Create, edit and send GP requests',
        'gp_requests.decide' => 'Record the GP decision',
    ];

    private const USER_TYPES = ['administrator', 'pharmacy_staff', 'dispatcher'];

    /** Table => name => rule. The services check these too; this stops a mistake in the code. */
    private const CHECKS = [
        'gp_requests' => [
            'gp_requests_sent_is_complete' => "status in ('pending', 'email_failed') or (send_method is not null and sent_on is not null)",
            'gp_requests_decision_is_complete' => "status not in ('approved', 'partly_approved', 'rejected') or (reply_date is not null and reply_channel is not null and decided_by is not null)",
            'gp_requests_reply_after_send' => 'reply_date is null or reply_date >= sent_on',
            'gp_requests_window_before_end' => 'send_from is null or (due_date is not null and send_from <= due_date)',
        ],
        'gp_request_items' => [
            'gp_request_items_quantity' => 'quantity >= 1',
            'gp_request_items_reason' => "(decision = 'rejected') = (rejection_reason is not null)",
        ],
        'gp_request_sends' => [
            'gp_request_sends_email' => "method <> 'nhsmail' or (to_email is not null and message_text is not null)",
        ],
    ];

    public function up(): void
    {
        foreach (self::PERMISSIONS as $code => $description) {
            DB::table('permissions')->insert(['code' => $code, 'module' => 'gp_requests', 'description' => $description]);
            DB::table('user_type_permissions')->insert(array_map(
                fn (string $userType) => ['user_type' => $userType, 'permission_code' => $code],
                self::USER_TYPES,
            ));
        }

        // The first request is GPR-0001.
        DB::table('number_sequences')->insert(['name' => 'gp_requests', 'last_number' => 0]);

        Schema::create('gp_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // The code as a number: GPR-10000 sorts before GPR-1001 as text.
            $table->unsignedInteger('code_number')->unique();
            $table->string('request_code', 20)->unique();
            $table->foreignUuid('patient_id')->constrained('patients');
            // Empty until it is sent: a request can be saved as Pending without it.
            $table->string('source', 20)->nullable();
            $table->string('status', 20)->default('pending');
            // Empty while no end date is known. They come from the Orders module.
            $table->date('due_date')->nullable();
            $table->date('send_from')->nullable();
            $table->foreignUuid('gp_surgery_id')->constrained('gp_surgeries');
            $table->foreignUuid('gp_id')->nullable()->constrained('gps');
            // A copy: correcting it here never changes the surgery.
            $table->string('gp_email', 254)->nullable();
            $table->string('message_to_gp', 500)->nullable();
            $table->string('send_method', 20)->nullable();
            $table->date('sent_on')->nullable();
            $table->date('reply_date')->nullable();
            $table->string('reply_channel', 20)->nullable();
            $table->string('decision_note', 500)->nullable();
            $table->foreignUuid('decided_by')->nullable()->constrained('users');
            $table->timestamp('patient_told_at')->nullable();
            $table->foreignUuid('patient_told_by')->nullable()->constrained('users');
            $table->uuid('previous_request_id')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamp('requested_at')->index();
            // Empty if a website or app order arrives by itself one day.
            $table->foreignUuid('created_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->foreign('previous_request_id')->references('id')->on('gp_requests');
            $table->index(['status', 'sent_on']);
            $table->index(['status', 'send_from']);
        });

        Schema::create('gp_request_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('gp_request_id')->constrained('gp_requests');
            $table->unsignedSmallInteger('position');
            $table->foreignUuid('medicine_id')->constrained('medicines');
            // Copies, so that the request keeps showing what was asked.
            $table->string('medicine_name', 150);
            $table->string('strength', 50)->default('');
            // "omeprazole 20 mg": for searching, and so that no medicine is asked twice.
            $table->string('medicine_key', 250);
            $table->unsignedInteger('quantity');
            $table->string('quantity_unit', 20);
            $table->date('due_date')->nullable();
            $table->string('decision', 10)->default('waiting');
            $table->string('rejection_reason', 200)->nullable();

            $table->unique(['gp_request_id', 'medicine_key']);
        });

        Schema::create('gp_request_sends', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('gp_request_id')->constrained('gp_requests');
            $table->string('method', 20);
            $table->string('to_email', 254)->nullable();
            // Contains the full NHS number. Mask it before it leaves the server.
            $table->text('message_text')->nullable();
            $table->string('result', 10);
            $table->string('failure_reason', 200)->nullable();
            $table->date('sent_on')->nullable();
            $table->string('portal_reference', 60)->nullable();
            $table->string('note', 500)->nullable();
            $table->foreignUuid('sent_by')->constrained('users');
            $table->timestamp('created_at');
            // Set while a worker talks to the mail server, so that no other worker does.
            $table->timestamp('attempt_started_at')->nullable();
            $table->timestamp('finished_at')->nullable();

            // MySQL has no partial unique index. This column has a value only while the email
            // waits, so its unique index allows one waiting email for each request.
            $table->char('queued_for_request_id', 36)
                ->nullable()
                ->storedAs("case when result = 'queued' then gp_request_id end")
                ->unique();
        });

        Schema::create('gp_request_events', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('gp_request_id')->constrained('gp_requests');
            $table->string('event', 40);
            $table->json('details')->nullable();
            $table->foreignUuid('done_by')->nullable()->constrained('users');
            $table->timestamp('created_at');
        });

        // Laravel cannot write check constraints, and SQLite cannot add them later.
        if (DB::getDriverName() === 'mysql') {
            foreach (self::CHECKS as $table => $checks) {
                foreach ($checks as $name => $rule) {
                    DB::statement("alter table {$table} add constraint {$name} check ({$rule})");
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('gp_request_events');
        Schema::dropIfExists('gp_request_sends');
        Schema::dropIfExists('gp_request_items');
        Schema::dropIfExists('gp_requests');

        DB::table('number_sequences')->where('name', 'gp_requests')->delete();
        DB::table('user_type_permissions')->whereIn('permission_code', array_keys(self::PERMISSIONS))->delete();
        DB::table('permissions')->whereIn('code', array_keys(self::PERMISSIONS))->delete();
    }
};
