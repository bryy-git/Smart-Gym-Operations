<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendance', function (Blueprint $table): void {
            $table->enum('attendance_source', ['Staff-assisted', 'Member self-service', 'RFID'])->change();
        });
    }

    public function down(): void
    {
        if (DB::table('attendance')->where('attendance_source', 'RFID')->exists()) {
            throw new LogicException('The attendance source cannot be removed while RFID records exist.');
        }

        Schema::table('attendance', function (Blueprint $table): void {
            $table->enum('attendance_source', ['Staff-assisted', 'Member self-service'])->change();
        });
    }
};
