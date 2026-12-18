<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table): void {
                $table->bigIncrements('notification_id');
                $table->unsignedBigInteger('user_id');
                $table->string('notification_type', 80);
                $table->string('title', 180);
                $table->text('message');
                $table->unsignedBigInteger('related_record_id')->nullable();
                $table->boolean('is_read')->default(false);
                $table->dateTime('created_at')->useCurrent();

                $table->index(['user_id', 'is_read', 'created_at'], 'idx_notifications_user_read_date');
                $table->foreign('user_id', 'fk_notifications_user')
                    ->references('user_id')
                    ->on('users')
                    ->restrictOnUpdate()
                    ->restrictOnDelete();
            });
        }

        if (! Schema::hasTable('notification_deliveries')) {
            Schema::create('notification_deliveries', function (Blueprint $table): void {
                $table->bigIncrements('delivery_id');
                $table->unsignedBigInteger('notification_id');
                $table->string('delivery_channel', 20);
                $table->string('delivery_status', 20)->default('Pending');
                $table->dateTime('sent_at')->nullable();
                $table->text('error_details')->nullable();

                $table->unique(['notification_id', 'delivery_channel'], 'uq_notification_delivery_channel');
                $table->foreign('notification_id', 'fk_notification_deliveries_notification')
                    ->references('notification_id')
                    ->on('notifications')
                    ->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_deliveries');
        Schema::dropIfExists('notifications');
    }
};
