<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('reminder_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agreement_id')->constrained('agreements')->cascadeOnDelete();
            $table->enum('reminder_type', ['expiry', 'notice_period', 'stalled'])->index();
            $table->integer('threshold_days');
            $table->date('cycle_date');
            $table->timestamp('sent_at')->useCurrent();
            
            $table->index(['agreement_id', 'reminder_type', 'threshold_days', 'cycle_date'], 'reminders_unique_check');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reminder_logs');
    }
};
