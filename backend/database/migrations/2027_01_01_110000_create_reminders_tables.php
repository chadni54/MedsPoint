<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    private const PERMISSIONS = [
        'reminders.view' => ['View reminders', ['administrator', 'pharmacy_staff', 'dispatcher']],
        'reminders.edit' => ['Add, edit, send again and record replies to reminders', ['administrator', 'pharmacy_staff', 'dispatcher']],
        'reminders.settings' => ['Change the reminder settings', ['administrator', 'pharmacy_staff']],
    ];

    /** Table => name => rule. The services check these too; this stops a mistake in the code. */
    private const CHECKS = [
        'reminders' => [
            'reminders_channel' => "channel = 'email'",
            'reminders_staff_call_days' => 'staff_call_days >= 1',
            'reminders_end_date' => "status in ('waiting_delivery', 'closed') or medicine_end_date is not null",
            'reminders_closed_has_reason' => "(status = 'closed') = (close_reason is not null)",
            'reminders_confirmed_has_time' => "(status = 'confirmed') = (confirmed_at is not null)",
            'reminders_reply_is_complete' => '(replied_at is null) = (reply_channel is null) and (replied_at is null) = (reply_recorded_by is null)',
        ],
        'reminder_times' => [
            'reminder_times_days_before' => 'days_before >= 1',
            'reminder_times_done_has_date' => "status not in ('sent', 'failed') or send_date is not null",
        ],
        'reminder_medicines' => [
            'reminder_medicines_quantity' => 'quantity >= 1',
            'reminder_medicines_days' => 'days_of_supply >= 1',
            'reminder_medicines_dates' => '(start_date is null) = (end_date is null) and (end_date is null or end_date >= start_date)',
        ],
        'reminder_messages' => [
            'reminder_messages_channel' => "channel = 'email'",
            'reminder_messages_sender' => '(reminder_time_id is null) = (sent_by is not null)',
        ],
        'reminder_settings' => [
            'reminder_settings_one_row' => 'id = 1',
            'reminder_settings_channel' => "channel = 'email'",
            'reminder_settings_staff_call_days' => 'staff_call_days is null or staff_call_days >= 1',
            'reminder_settings_ways' => 'show_website + show_bewell + show_gp + show_staff >= 1',
        ],
        'reminder_setting_times' => [
            'reminder_setting_times_days_before' => 'days_before >= 1',
        ],
    ];

    public function up(): void
    {
        foreach (self::PERMISSIONS as $code => [$description, $userTypes]) {
            DB::table('permissions')->insert(['code' => $code, 'module' => 'reminders', 'description' => $description]);
            DB::table('user_type_permissions')->insert(array_map(
                fn (string $userType) => ['user_type' => $userType, 'permission_code' => $code],
                $userTypes,
            ));
        }

        Schema::table('patients', function (Blueprint $table) {
            // False when the patient asked for no reminders. Staff call instead.
            $table->boolean('reminders_allowed')->default(true);
        });

        Schema::create('reminders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('patient_id')->constrained('patients');
            // The supply that it is about. A newer order of the same medicine stops it.
            $table->foreignUuid('order_id')->nullable()->constrained('orders');
            $table->string('count_from', 20);
            $table->string('channel', 10)->default('email');
            // Copies of the settings: a later change never alters this reminder.
            $table->unsignedSmallInteger('staff_call_days');
            // The earliest end date of its medicines.
            $table->date('medicine_end_date')->nullable();
            $table->string('status', 20)->default('scheduled');
            // Why the status is "failed". Some of them mean that nothing was sent.
            $table->string('failure_reason', 30)->nullable();
            $table->string('close_reason', 20)->nullable();
            $table->string('reply_channel', 10)->nullable();
            $table->string('reply_note', 500)->nullable();
            $table->timestamp('replied_at')->nullable();
            $table->foreignUuid('reply_recorded_by')->nullable()->constrained('users');
            // Also set when the patient simply ordered, without a recorded reply.
            $table->timestamp('confirmed_at')->nullable();
            // What the patient ordered, when that confirmed or closed the reminder.
            $table->foreignUuid('ordered_order_id')->nullable()->constrained('orders');
            $table->foreignUuid('ordered_gp_request_id')->nullable()->constrained('gp_requests');
            $table->unsignedInteger('version')->default(1);
            // Empty when the system created it.
            $table->foreignUuid('created_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->index(['status', 'medicine_end_date']);
            $table->index(['status', 'confirmed_at']);
        });

        Schema::create('reminder_times', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('reminder_id')->constrained('reminders');
            $table->unsignedSmallInteger('days_before');
            // UK time and date, as staff see them. In UTC they would be wrong after a clock change.
            $table->time('send_time');
            $table->date('send_date')->nullable();
            $table->string('status', 10)->default('planned');
            $table->timestamp('updated_at');

            $table->unique(['reminder_id', 'days_before']);
            $table->index(['status', 'send_date']);
        });

        Schema::create('reminder_medicines', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('reminder_id')->constrained('reminders');
            $table->unsignedSmallInteger('position');
            $table->foreignUuid('medicine_id')->constrained('medicines');
            $table->string('medicine_name', 150);
            $table->string('strength', 50)->default('');
            // "omeprazole 20 mg", for searching and for comparing with orders and GP requests.
            $table->string('medicine_key', 250)->index();
            $table->unsignedInteger('quantity');
            $table->string('quantity_unit', 20);
            $table->date('start_date')->nullable();
            $table->unsignedSmallInteger('days_of_supply');
            $table->date('end_date')->nullable();

            $table->unique(['reminder_id', 'medicine_id']);
        });

        Schema::create('reminder_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('reminder_id')->constrained('reminders');
            // Unique: a planned message cannot go twice. Empty when staff send again.
            $table->foreignUuid('reminder_time_id')->nullable()->unique()->constrained('reminder_times');
            $table->string('channel', 10)->default('email');
            $table->string('sent_to', 254);
            $table->text('message_text');
            $table->string('result', 10);
            $table->string('failure_reason', 30)->nullable();
            $table->string('provider_message_id', 100)->nullable()->index();
            $table->foreignUuid('sent_by')->nullable()->constrained('users');
            // Set while a worker talks to the mail server, so that no other worker does.
            $table->timestamp('attempt_started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            // Allows one waiting email for each reminder, as in gp_request_sends.
            $table->char('queued_for_reminder_id', 36)
                ->nullable()
                ->storedAs("case when result = 'queued' then reminder_id end")
                ->unique();
        });

        Schema::create('reminder_events', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('reminder_id')->constrained('reminders');
            $table->string('event', 40);
            $table->json('details')->nullable();
            $table->foreignUuid('done_by')->nullable()->constrained('users');
            $table->timestamp('created_at');
        });

        Schema::create('reminder_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('count_from', 20);
            $table->string('channel', 10);
            // Empty until staff set it. Until then no reminder is created.
            $table->unsignedSmallInteger('staff_call_days')->nullable();
            $table->boolean('show_website')->default(true);
            $table->boolean('show_bewell')->default(true);
            $table->boolean('show_gp')->default(true);
            $table->boolean('show_staff')->default(true);
            $table->foreignUuid('updated_by')->nullable()->constrained('users');
            $table->timestamp('updated_at')->nullable();
        });

        Schema::create('reminder_setting_times', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedSmallInteger('days_before')->unique();
            $table->time('send_time')->nullable();
        });

        Schema::create('reminder_setting_changes', function (Blueprint $table) {
            $table->id();
            $table->json('details');
            $table->foreignUuid('changed_by')->constrained('users');
            $table->timestamp('created_at');
        });

        Schema::table('gp_requests', function (Blueprint $table) {
            $table->foreignUuid('reminder_id')->nullable()->constrained('reminders');
        });

        DB::table('reminder_settings')->insert(['id' => 1, 'count_from' => 'medicine_start', 'channel' => 'email']);
        DB::table('reminder_setting_times')->insert(['id' => (string) Str::uuid7(), 'days_before' => 10]);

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
        Schema::table('gp_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reminder_id');
        });

        foreach ([
            'reminder_setting_changes', 'reminder_setting_times', 'reminder_settings', 'reminder_events',
            'reminder_messages', 'reminder_medicines', 'reminder_times', 'reminders',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('patients', function (Blueprint $table) {
            $table->dropColumn('reminders_allowed');
        });

        DB::table('user_type_permissions')->whereIn('permission_code', array_keys(self::PERMISSIONS))->delete();
        DB::table('permissions')->whereIn('code', array_keys(self::PERMISSIONS))->delete();
    }
};
