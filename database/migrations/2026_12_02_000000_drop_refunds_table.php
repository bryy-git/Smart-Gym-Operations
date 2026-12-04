<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('refunds');
    }

    public function down(): void
    {
        throw new LogicException('Restore the refunds table and its records from a database backup.');
    }
};
