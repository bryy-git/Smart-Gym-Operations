<?php

namespace Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Schema;

abstract class TestCase extends BaseTestCase
{
    protected function createActivityLogsTable(): void
    {
        Schema::create('activity_logs', function (Blueprint $table): void {
            $table->bigIncrements('activity_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('actor_name', 220)->nullable();
            $table->boolean('member_visible')->default(false);
            $table->string('action', 120);
            $table->string('affected_entity', 100);
            $table->unsignedBigInteger('affected_record_id')->nullable();
            $table->text('old_values')->nullable();
            $table->text('new_values')->nullable();
            $table->text('description')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->dateTime('created_at');
            $table->foreign('user_id')->references('user_id')->on('users')->nullOnDelete();
        });
    }
}
