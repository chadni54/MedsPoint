<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Packing itself needs orders.dispense, "Dispense and pack orders". */
    private const PERMISSION = 'packages.view';

    public function up(): void
    {
        DB::table('permissions')->insert(['code' => self::PERMISSION, 'module' => 'packages', 'description' => 'View packages']);
        DB::table('user_type_permissions')->insert(array_map(
            fn (string $userType) => ['user_type' => $userType, 'permission_code' => self::PERMISSION],
            ['administrator', 'pharmacy_staff', 'dispatcher'],
        ));

        // The first package is PK-1001.
        DB::table('number_sequences')->insert(['name' => 'packages', 'last_number' => 1000]);

        // No status, patient or medicines: they are read from the order, so the two always agree.
        Schema::create('packages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // The code as a number: PK-10000 sorts before PK-1001 as text.
            $table->unsignedInteger('package_number')->unique();
            $table->string('package_code', 20)->unique();
            $table->foreignUuid('order_id')->unique()->constrained('orders');
            // Text, so that leading zeros stay. In capitals. The index decides whether it is used.
            $table->string('barcode', 50)->unique();
            $table->timestamp('ready_at')->index();
            $table->foreignUuid('packed_by')->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('packages');

        DB::table('number_sequences')->where('name', 'packages')->delete();
        DB::table('user_type_permissions')->where('permission_code', self::PERMISSION)->delete();
        DB::table('permissions')->where('code', self::PERMISSION)->delete();
    }
};
