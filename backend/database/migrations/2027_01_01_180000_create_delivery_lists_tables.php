<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Also for the Schedule module: who plans lists plans riders. */
    private const PERMISSION = 'deliveries.assign';

    public function up(): void
    {
        DB::table('permissions')->insert([
            'code' => self::PERMISSION,
            'module' => 'deliveries',
            'description' => 'Make delivery lists and assign riders',
        ]);
        DB::table('user_type_permissions')->insert(array_map(
            fn (string $userType) => ['user_type' => $userType, 'permission_code' => self::PERMISSION],
            ['administrator', 'pharmacy_staff', 'dispatcher'],
        ));

        // The first list is DL-101.
        DB::table('number_sequences')->insert(['name' => 'delivery_lists', 'last_number' => 100]);

        // No status, rider or number of deliveries: they are worked out from the requests.
        Schema::create('delivery_lists', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // The code as a number: DL-1000 sorts before DL-999 as text.
            $table->unsignedInteger('list_number')->unique();
            $table->string('list_code', 20)->unique();
            $table->string('delivery_type', 20);
            $table->date('delivery_date');
            $table->foreignUuid('created_by')->constrained('users');
            $table->timestamps();

            $table->index(['delivery_type', 'delivery_date']);
        });

        Schema::create('delivery_list_events', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('delivery_list_id')->constrained('delivery_lists');
            $table->string('event', 40);
            $table->json('details')->nullable();
            $table->foreignUuid('done_by')->constrained('users');
            $table->timestamp('created_at');
        });

        Schema::table('delivery_requests', function (Blueprint $table) {
            $table->foreignUuid('delivery_list_id')->nullable()->constrained('delivery_lists');
        });
    }

    public function down(): void
    {
        Schema::table('delivery_requests', fn (Blueprint $table) => $table->dropConstrainedForeignId('delivery_list_id'));
        Schema::dropIfExists('delivery_list_events');
        Schema::dropIfExists('delivery_lists');

        DB::table('number_sequences')->where('name', 'delivery_lists')->delete();
        DB::table('user_type_permissions')->where('permission_code', self::PERMISSION)->delete();
        DB::table('permissions')->where('code', self::PERMISSION)->delete();
    }
};
