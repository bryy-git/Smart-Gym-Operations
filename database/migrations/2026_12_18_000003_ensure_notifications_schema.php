<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('notifications') && ! Schema::hasColumn('notifications', 'related_record_id')) {
            Schema::table('notifications', function (Blueprint $table): void {
                $table->unsignedBigInteger('related_record_id')->nullable();
            });
        }
    }

    public function down(): void
    {
        // This migration repairs legacy databases and does not remove notification data.
    }
};
