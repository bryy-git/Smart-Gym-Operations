<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('operating_schedules')) {
            return;
        }

        Schema::create('operating_schedules', function (Blueprint $table): void {
            $table->bigIncrements('schedule_id');
            $table->unsignedTinyInteger('day_of_week');
            $table->time('opening_time');
            $table->time('closing_time');
            $table->boolean('is_open')->default(true);
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->index(['day_of_week', 'opening_time'], 'idx_operating_schedules_day');
            $table->foreign('updated_by', 'fk_operating_schedules_updater')
                ->references('user_id')
                ->on('users')
                ->restrictOnUpdate()
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operating_schedules');
    }
};
