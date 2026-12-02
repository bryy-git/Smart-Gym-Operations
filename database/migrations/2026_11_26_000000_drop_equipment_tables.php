<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('equipment_usage');
        Schema::dropIfExists('maintenance_records');
        Schema::dropIfExists('equipment');
    }

    public function down(): void
    {
        throw new LogicException('Restore the equipment tables and their records from a database backup.');
    }
};
