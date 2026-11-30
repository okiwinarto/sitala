<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Indeks performa pada kolom yang sering difilter/diurutkan (idempoten untuk retry MySQL)
        Schema::table('agreements', function (Blueprint $table) {
            if (! Schema::hasIndex('agreements', 'agreements_status_end_date_idx')) {
                $table->index(['status', 'end_date'], 'agreements_status_end_date_idx');
            }
            if (! Schema::hasIndex('agreements', 'agreements_status_stage_entered_idx')) {
                $table->index(['status', 'stage', 'stage_entered_at'], 'agreements_status_stage_entered_idx');
            }
            if (! Schema::hasIndex('agreements', 'agreements_status_department_idx')) {
                $table->index(['status', 'department_id'], 'agreements_status_department_idx');
            }
        });

        Schema::table('notification_logs', function (Blueprint $table) {
            if (! Schema::hasIndex('notification_logs', 'notif_user_channel_read_idx')) {
                $table->index(['user_id', 'channel', 'read_at'], 'notif_user_channel_read_idx');
            }
        });

        Schema::table('activity_logs', function (Blueprint $table) {
            if (! Schema::hasIndex('activity_logs', 'activity_logs_created_at_idx')) {
                $table->index('created_at', 'activity_logs_created_at_idx');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasIndex('users', 'users_role_active_idx')) {
                $table->index(['role', 'is_active'], 'users_role_active_idx');
            }
        });

        // 2. Bersihkan potensi duplikat reminder_logs lalu ubah index -> unique
        $duplicates = DB::table('reminder_logs')
            ->select('agreement_id', 'reminder_type', 'threshold_days', 'cycle_date', DB::raw('MIN(id) as keep_id'))
            ->groupBy('agreement_id', 'reminder_type', 'threshold_days', 'cycle_date')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicates as $dup) {
            DB::table('reminder_logs')
                ->where('agreement_id', $dup->agreement_id)
                ->where('reminder_type', $dup->reminder_type)
                ->where('threshold_days', $dup->threshold_days)
                ->where('cycle_date', $dup->cycle_date)
                ->where('id', '!=', $dup->keep_id)
                ->delete();
        }

        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('reminder_logs', function (Blueprint $table) {
                $table->dropForeign(['agreement_id']);
                $table->dropIndex('reminders_unique_check');
                $table->unique(['agreement_id', 'reminder_type', 'threshold_days', 'cycle_date'], 'reminders_unique_check');
                $table->foreign('agreement_id')->references('id')->on('agreements')->cascadeOnDelete();
            });
        } else {
            Schema::table('reminder_logs', function (Blueprint $table) {
                $table->dropIndex('reminders_unique_check');
                $table->unique(['agreement_id', 'reminder_type', 'threshold_days', 'cycle_date'], 'reminders_unique_check');
            });
        }

        // 3. Cegah cascade delete berbahaya ketika user dihapus permanen
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('agreement_documents', function (Blueprint $table) {
                $table->dropForeign(['uploaded_by_id']);
                $table->foreign('uploaded_by_id')->references('id')->on('users')->nullOnDelete();
            });

            Schema::table('agreement_stage_logs', function (Blueprint $table) {
                $table->dropForeign(['actor_id']);
                $table->unsignedBigInteger('actor_id')->nullable()->change();
                $table->foreign('actor_id')->references('id')->on('users')->nullOnDelete();
            });

            Schema::table('agreement_comments', function (Blueprint $table) {
                $table->dropForeign(['user_id']);
                $table->unsignedBigInteger('user_id')->nullable()->change();
                $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            });
        } else {
            Schema::table('agreement_stage_logs', function (Blueprint $table) {
                $table->unsignedBigInteger('actor_id')->nullable()->change();
            });
            Schema::table('agreement_comments', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->nullable()->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('agreement_comments', function (Blueprint $table) {
                $table->dropForeign(['user_id']);
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            });

            Schema::table('agreement_stage_logs', function (Blueprint $table) {
                $table->dropForeign(['actor_id']);
                $table->foreign('actor_id')->references('id')->on('users')->cascadeOnDelete();
            });

            Schema::table('agreement_documents', function (Blueprint $table) {
                $table->dropForeign(['uploaded_by_id']);
                $table->foreign('uploaded_by_id')->references('id')->on('users')->cascadeOnDelete();
            });
        }

        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('reminder_logs', function (Blueprint $table) {
                $table->dropForeign(['agreement_id']);
                $table->dropUnique('reminders_unique_check');
                $table->index(['agreement_id', 'reminder_type', 'threshold_days', 'cycle_date'], 'reminders_unique_check');
                $table->foreign('agreement_id')->references('id')->on('agreements')->cascadeOnDelete();
            });
        } else {
            Schema::table('reminder_logs', function (Blueprint $table) {
                $table->dropUnique('reminders_unique_check');
                $table->index(['agreement_id', 'reminder_type', 'threshold_days', 'cycle_date'], 'reminders_unique_check');
            });
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_role_active_idx');
        });

        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropIndex('activity_logs_created_at_idx');
        });

        Schema::table('notification_logs', function (Blueprint $table) {
            $table->dropIndex('notif_user_channel_read_idx');
        });

        Schema::table('agreements', function (Blueprint $table) {
            $table->dropIndex('agreements_status_end_date_idx');
            $table->dropIndex('agreements_status_stage_entered_idx');
            $table->dropIndex('agreements_status_department_idx');
        });
    }
};
