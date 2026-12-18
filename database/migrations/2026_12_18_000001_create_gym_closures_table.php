<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('gym_closures')) {
            return;
        }

        Schema::create('gym_closures', function (Blueprint $table): void {
            $table->bigIncrements('closure_id');
            $table->string('title', 180);
            $table->text('reason')->nullable();
            $table->dateTime('start_datetime');
            $table->dateTime('end_datetime');
            $table->string('closure_status', 20)->default('Scheduled');
            $table->unsignedBigInteger('created_by');
            $table->timestamps();

            $table->index(['start_datetime', 'end_datetime'], 'idx_gym_closures_period');
            $table->index('closure_status', 'idx_gym_closures_status');
            $table->foreign('created_by', 'fk_gym_closures_creator')
                ->references('user_id')
                ->on('users')
                ->restrictOnUpdate()
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gym_closures');
    }
};
