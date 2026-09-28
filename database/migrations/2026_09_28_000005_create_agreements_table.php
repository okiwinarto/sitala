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
        Schema::create('agreements', function (Blueprint $table) {
            $table->id();
            $table->string('reference_no')->unique(); // e.g. TALA/2026/0001
            $table->string('official_no')->nullable()->index(); // Nomor resmi MoU
            $table->string('title');
            $table->foreignId('partner_id')->constrained('partners')->restrictOnDelete();
            $table->foreignId('department_id')->constrained('departments')->restrictOnDelete();
            $table->string('category')->default('Pendidikan & Penelitian');
            $table->text('scope')->nullable();
            
            // 6 Tahap Siklus MoU
            $table->enum('stage', ['1', '2', '3', '4', '5', '6'])->default('1')->index();
            // Status Akhir
            $table->enum('status', ['proses', 'aktif', 'kedaluwarsa', 'batal'])->default('proses')->index();
            
            $table->foreignId('pic_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('target_completion_date')->nullable();
            $table->integer('planned_duration_months')->default(12);
            
            // Kolom Penyelesaian Tanda Tangan
            $table->date('signed_date')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable()->index();
            
            // Klausul Auto-Renewal
            $table->boolean('is_auto_renewal')->default(false);
            $table->integer('notice_period_days')->default(30);
            
            // Tagging Akreditasi STARKES
            $table->string('accreditation_tag')->nullable();
            
            // Pelacakan Waktu Tertahan (Stalled)
            $table->timestamp('stage_entered_at')->useCurrent();
            
            // Pembatalan & Perpanjangan
            $table->text('cancellation_reason')->nullable();
            $table->foreignId('renewal_of_id')->nullable()->constrained('agreements')->nullOnDelete();
            $table->foreignId('created_by_id')->nullable()->constrained('users')->nullOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('agreements');
    }
};
