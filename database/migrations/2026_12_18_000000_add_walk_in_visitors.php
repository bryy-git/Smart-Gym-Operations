<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('walk_in_visitors', function (Blueprint $table): void {
            $table->id('walk_in_id');
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('address', 500);
            $table->timestamps();
        });
        Schema::table('attendance', function (Blueprint $table): void {
            $table->unsignedBigInteger('member_id')->nullable()->change();
            $table->unsignedBigInteger('walk_in_id')->nullable()->after('member_id');
            $table->foreign('walk_in_id')->references('walk_in_id')->on('walk_in_visitors')->restrictOnDelete();
        });
        Schema::table('payments', function (Blueprint $table): void {
            $table->unsignedBigInteger('membership_id')->nullable()->change();
            $table->unsignedBigInteger('walk_in_id')->nullable()->after('membership_id');
            $table->foreign('walk_in_id')->references('walk_in_id')->on('walk_in_visitors')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropForeign(['walk_in_id']);
            $table->dropColumn('walk_in_id');
            $table->unsignedBigInteger('membership_id')->nullable(false)->change();
        });
        Schema::table('attendance', function (Blueprint $table): void {
            $table->dropForeign(['walk_in_id']);
            $table->dropColumn('walk_in_id');
            $table->unsignedBigInteger('member_id')->nullable(false)->change();
        });
        Schema::dropIfExists('walk_in_visitors');
    }
};
