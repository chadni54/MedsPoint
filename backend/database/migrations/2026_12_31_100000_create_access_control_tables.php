<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Code => [description, user types that start with it].
     */
    private const PERMISSIONS = [
        'users.manage' => ['Add, edit and change status of staff users', ['administrator']],
        'permissions.manage' => ['Change what each user type can do', ['administrator']],
        'settings.manage' => ['Change settings, including GP surgeries', ['administrator']],
        'activity_logs.view' => ['Open Activity logs', ['administrator']],
        'riders.manage' => ['Add and edit riders', ['administrator', 'pharmacy_staff', 'dispatcher']],
        'riders.reset_pin' => ["Reset a rider's PIN", ['administrator', 'pharmacy_staff', 'dispatcher']],
        'patients.view' => ['Open the patient list and records', ['administrator', 'pharmacy_staff', 'dispatcher']],
        'patients.edit' => ['Add and edit patients and addresses', ['administrator', 'pharmacy_staff', 'dispatcher']],
        'patients.change_status' => ['Mark a patient inactive or active', ['administrator', 'pharmacy_staff', 'dispatcher']],
        'patients.link' => ['Link duplicate records', ['administrator', 'pharmacy_staff', 'dispatcher']],
        'patients.view_nhs_number' => ['See the full NHS number', ['administrator', 'pharmacy_staff']],
        'patients.export' => ['Export patients', ['administrator', 'pharmacy_staff']],
    ];

    public function up(): void
    {
        Schema::create('permissions', function (Blueprint $table) {
            $table->string('code', 60)->primary();
            $table->string('module', 40);
            $table->string('description', 200);
        });

        Schema::create('user_type_permissions', function (Blueprint $table) {
            $table->string('user_type', 30);
            $table->string('permission_code', 60);

            $table->primary(['user_type', 'permission_code']);
            $table->foreign('user_type')->references('code')->on('user_types');
            $table->foreign('permission_code')->references('code')->on('permissions');
        });

        foreach (self::PERMISSIONS as $code => [$description, $userTypes]) {
            DB::table('permissions')->insert([
                'code' => $code,
                'module' => strstr($code, '.', true),
                'description' => $description,
            ]);

            DB::table('user_type_permissions')->insert(array_map(
                fn (string $userType) => ['user_type' => $userType, 'permission_code' => $code],
                $userTypes,
            ));
        }

        // Links sent by email: password resets now, invites later.
        Schema::create('user_tokens', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained();
            $table->string('purpose', 20);
            $table->char('token_hash', 64)->unique();
            $table->timestamp('created_at');
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
        });

        Schema::create('auth_events', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('user_id')->nullable()->constrained();
            $table->string('event', 40);
            $table->foreignUuid('done_by')->nullable()->constrained('users');
            $table->json('details')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auth_events');
        Schema::dropIfExists('user_tokens');
        Schema::dropIfExists('user_type_permissions');
        Schema::dropIfExists('permissions');
    }
};
