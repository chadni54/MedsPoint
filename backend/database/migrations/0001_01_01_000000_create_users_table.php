<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_types', function (Blueprint $table) {
            $table->string('code', 30)->primary();
            $table->string('name', 50);
            $table->string('channel', 10);
            $table->string('login_method', 10);
            $table->boolean('is_active')->default(true);
        });

        DB::table('user_types')->insert([
            ['code' => 'administrator', 'name' => 'Administrator', 'channel' => 'web', 'login_method' => 'password'],
            ['code' => 'pharmacy_staff', 'name' => 'Pharmacy staff', 'channel' => 'web', 'login_method' => 'password'],
            ['code' => 'dispatcher', 'name' => 'Dispatcher', 'channel' => 'web', 'login_method' => 'password'],
            ['code' => 'delivery_rider', 'name' => 'Delivery rider', 'channel' => 'mobile', 'login_method' => 'pin'],
        ]);

        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('user_type', 30)->index();
            $table->string('full_name', 120);
            $table->string('email', 254)->nullable()->unique();
            $table->string('phone', 20)->nullable();
            $table->string('password')->nullable();
            $table->string('status', 10)->index();
            $table->unsignedSmallInteger('failed_login_count')->default(0);
            $table->timestamp('locked_until')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->uuid('created_by')->nullable();
            $table->timestamps();

            $table->foreign('user_type')->references('code')->on('user_types');
            $table->foreign('created_by')->references('id')->on('users');
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignUuid('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
        Schema::dropIfExists('user_types');
    }
};
