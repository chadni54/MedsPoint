<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** dm+d code, who added a medicine, product IDs such as MD-3001, and the pack size in the unique key. */
return new class extends Migration
{
    private const PERMISSIONS = [
        'medicines.view' => 'Open the medicines list',
        'medicines.manage' => 'Add and edit medicines',
    ];

    /** MED-1001 becomes MD-3001. */
    private const NUMBERS_ADDED = 2000;

    public function up(): void
    {
        foreach (self::PERMISSIONS as $code => $description) {
            DB::table('permissions')->insert(['code' => $code, 'module' => 'medicines', 'description' => $description]);
            DB::table('user_type_permissions')->insert(array_map(
                fn (string $userType) => ['user_type' => $userType, 'permission_code' => $code],
                ['administrator', 'pharmacy_staff'],
            ));
        }

        Schema::table('medicines', function (Blueprint $table) {
            // Text, because it can have 18 digits. Null when unknown: the index allows only one empty text.
            $table->string('dmd_code', 18)->nullable()->unique()->after('rxweb_product_ref');
            // Null for medicines from before this column.
            $table->foreignUuid('created_by')->nullable()->constrained('users');
        });

        $this->renumber('MED-', 'MD-', self::NUMBERS_ADDED);

        foreach (DB::table('medicines')->get(['id', 'unique_key', 'pack_size']) as $medicine) {
            // See Medicine::uniqueKey().
            DB::table('medicines')->where('id', $medicine->id)->update(['unique_key' => "{$medicine->unique_key}|{$medicine->pack_size}"]);
        }
    }

    public function down(): void
    {
        $oldKeys = DB::table('medicines')->pluck('unique_key', 'id')
            ->map(fn (string $key) => implode('|', array_slice(explode('|', $key), 0, -1)));

        if ($oldKeys->duplicates()->isNotEmpty()) {
            throw new RuntimeException('Some medicines differ only in pack size. Without it in the key they would be the same.');
        }

        foreach ($oldKeys as $id => $key) {
            DB::table('medicines')->where('id', $id)->update(['unique_key' => $key]);
        }

        $this->renumber('MD-', 'MED-', -self::NUMBERS_ADDED);

        Schema::table('medicines', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
            $table->dropUnique(['dmd_code']);
        });

        Schema::table('medicines', function (Blueprint $table) {
            $table->dropColumn(['dmd_code', 'created_by']);
        });

        DB::table('user_type_permissions')->whereIn('permission_code', array_keys(self::PERMISSIONS))->delete();
        DB::table('permissions')->whereIn('code', array_keys(self::PERMISSIONS))->delete();
    }

    private function renumber(string $from, string $to, int $added): void
    {
        foreach (DB::table('medicines')->where('product_code', 'like', "{$from}%")->get(['id', 'product_code']) as $medicine) {
            $number = (int) substr($medicine->product_code, strlen($from)) + $added;
            DB::table('medicines')->where('id', $medicine->id)->update(['product_code' => $to.$number]);
        }

        DB::table('number_sequences')->where('name', 'medicines')->update(['last_number' => DB::raw("last_number + ({$added})")]);
    }
};
