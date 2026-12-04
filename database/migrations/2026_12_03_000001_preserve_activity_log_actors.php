<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activity_logs', function (Blueprint $table): void {
            $table->string('actor_name', 220)->nullable();
            $table->index(['created_at', 'activity_id'], 'idx_activity_logs_date_id');
        });

        DB::table('users')->select('user_id', 'first_name', 'last_name', 'role')
            ->whereIn('user_id', DB::table('activity_logs')->select('user_id')->whereNull('actor_name'))
            ->chunkById(100, function ($users): void {
                foreach ($users as $user) {
                    DB::table('activity_logs')->where('user_id', $user->user_id)->whereNull('actor_name')->update([
                        'actor_name' => trim($user->first_name.' '.$user->last_name) ?: $user->role.' #'.$user->user_id,
                    ]);
                }
            }, 'user_id');

        $this->replaceUserForeignKey(nullOnDelete: true);
    }

    public function down(): void
    {
        $this->replaceUserForeignKey(nullOnDelete: false);

        Schema::table('activity_logs', function (Blueprint $table): void {
            $table->dropIndex('idx_activity_logs_date_id');
            $table->dropColumn('actor_name');
        });
    }

    private function replaceUserForeignKey(bool $nullOnDelete): void
    {
        Schema::table('activity_logs', function (Blueprint $table): void {
            $table->dropForeign('fk_activity_logs_user');
        });

        Schema::table('activity_logs', function (Blueprint $table) use ($nullOnDelete): void {
            $table->foreign('user_id', 'fk_activity_logs_user')->references('user_id')->on('users')
                ->restrictOnUpdate()->onDelete($nullOnDelete ? 'set null' : 'restrict');
        });
    }
};
