<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const PERMISSION = 'patients.import';

    public function up(): void
    {
        DB::table('permissions')->insert([
            'code' => self::PERMISSION,
            'module' => 'patients',
            'description' => 'Import patients from a file',
        ]);
        DB::table('user_type_permissions')->insert(['user_type' => 'administrator', 'permission_code' => self::PERMISSION]);

        Schema::create('patient_imports', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('user_id')->constrained('users');
            $table->string('format', 5);
            $table->unsignedInteger('row_count');
            $table->unsignedInteger('added_count');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_imports');

        DB::table('user_type_permissions')->where('permission_code', self::PERMISSION)->delete();
        DB::table('permissions')->where('code', self::PERMISSION)->delete();
    }
};
