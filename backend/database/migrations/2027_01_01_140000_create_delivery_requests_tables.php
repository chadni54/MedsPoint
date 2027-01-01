<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const PERMISSIONS = [
        'deliveries.view' => ['View delivery requests', ['administrator', 'pharmacy_staff', 'dispatcher']],
        'deliveries.edit' => ['Create, edit and cancel delivery requests', ['administrator', 'pharmacy_staff', 'dispatcher']],
    ];

    /** Name => rule. The service checks these too; this stops a mistake in the code. */
    private const CHECKS = [
        'delivery_requests_neighbour_is_complete' => '(neighbour_name is null) = (neighbour_door is null)',
        'delivery_requests_cancel_reason' => "(status = 'cancelled') = (cancel_reason is not null)",
    ];

    public function up(): void
    {
        foreach (self::PERMISSIONS as $code => [$description, $userTypes]) {
            DB::table('permissions')->insert(['code' => $code, 'module' => 'deliveries', 'description' => $description]);
            DB::table('user_type_permissions')->insert(array_map(
                fn (string $userType) => ['user_type' => $userType, 'permission_code' => $code],
                $userTypes,
            ));
        }

        // The first request is DR-1001.
        DB::table('number_sequences')->insert(['name' => 'delivery_requests', 'last_number' => 1000]);

        Schema::create('delivery_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // The code as a number: DR-10000 sorts before DR-1001 as text.
            $table->unsignedInteger('request_number')->unique();
            $table->string('request_code', 20)->unique();
            $table->foreignUuid('patient_id')->constrained('patients');
            // Not unique: after a failed delivery the order gets a new request.
            $table->foreignUuid('order_id')->constrained('orders');
            // Only where the copy below came from. Never deliver to this one.
            $table->foreignUuid('patient_address_id')->constrained('patient_addresses');
            $table->string('address', 250);
            $table->string('postcode', 8);
            $table->string('delivery_type', 20);
            $table->date('delivery_date');
            $table->string('neighbour_name', 120)->nullable();
            $table->string('neighbour_door', 20)->nullable();
            $table->string('note', 250)->nullable();
            $table->string('status', 30)->default('scheduled');
            $table->timestamp('status_changed_at');
            $table->string('cancel_reason', 250)->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->foreignUuid('created_by')->constrained('users');
            $table->timestamps();

            $table->index(['status', 'delivery_date']);

            // MySQL has no partial unique index. This column has a value only while the request
            // is open, so its unique index allows one open request for each order. The same
            // statuses are in DeliveryStatus::isOpen().
            $table->char('open_order_id', 36)
                ->nullable()
                ->storedAs("case when status in ('scheduled', 'rider_assigned', 'out_for_delivery') then order_id end")
                ->unique();
        });

        Schema::create('delivery_request_events', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('delivery_request_id')->constrained('delivery_requests');
            $table->string('event', 40);
            $table->json('details')->nullable();
            $table->foreignUuid('done_by')->nullable()->constrained('users');
            $table->timestamp('created_at');
        });

        // Laravel cannot write check constraints, and SQLite cannot add them later.
        if (DB::getDriverName() === 'mysql') {
            foreach (self::CHECKS as $name => $rule) {
                DB::statement("alter table delivery_requests add constraint {$name} check ({$rule})");
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_request_events');
        Schema::dropIfExists('delivery_requests');

        DB::table('number_sequences')->where('name', 'delivery_requests')->delete();
        DB::table('user_type_permissions')->whereIn('permission_code', array_keys(self::PERMISSIONS))->delete();
        DB::table('permissions')->whereIn('code', array_keys(self::PERMISSIONS))->delete();
    }
};
