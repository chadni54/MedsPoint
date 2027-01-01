<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Empty for a status from before this column.
            $table->timestamp('status_changed_at')->nullable()->after('status');
            // Each sign in changes updated_at, so that cannot show that two people edit one user.
            $table->unsignedInteger('version')->default(1);
        });

        Schema::table('user_types', function (Blueprint $table) {
            $table->unsignedInteger('permissions_version')->default(1);
        });
    }

    public function down(): void
    {
        Schema::table('user_types', fn (Blueprint $table) => $table->dropColumn('permissions_version'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['status_changed_at', 'version']));
    }
};
