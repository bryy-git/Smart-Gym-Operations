<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('concerns', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('member_id')->constrained('members', 'member_id')->restrictOnDelete();
            $table->foreignId('attendance_id')->nullable()->constrained('attendance', 'attendance_id')->nullOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained('payments', 'payment_id')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users', 'user_id')->nullOnDelete();
            $table->enum('category', ['Attendance', 'Payment', 'Equipment', 'Other']);
            $table->string('subject', 120);
            $table->text('description');
            $table->enum('status', ['Open', 'In Progress', 'Resolved'])->default('Open');
            $table->timestamp('resolved_at')->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->text('feedback')->nullable();
            $table->timestamp('rated_at')->nullable();
            $table->timestamps();
            $table->index(['member_id', 'created_at']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('concern_replies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('concern_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users', 'user_id')->nullOnDelete();
            $table->text('message');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('concern_replies');
        Schema::dropIfExists('concerns');
    }
};
