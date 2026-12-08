<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('online_applications', function (Blueprint $table): void {
            $table->string('password_hash')->nullable();
            $table->char('status_code_hash', 64)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('online_applications', function (Blueprint $table): void {
            $table->dropUnique(['status_code_hash']);
            $table->dropColumn(['password_hash', 'status_code_hash']);
        });
    }
};
