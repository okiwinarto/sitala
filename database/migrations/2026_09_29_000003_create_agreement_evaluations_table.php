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
        Schema::create('agreement_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agreement_id')->constrained('agreements')->cascadeOnDelete();
            $table->foreignId('evaluator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('evaluation_date');
            $table->string('period')->default('Tahunan');
            $table->unsignedTinyInteger('score_rights_obligations'); // 1 - 5
            $table->unsignedTinyInteger('score_timeliness');        // 1 - 5
            $table->unsignedTinyInteger('score_communication');     // 1 - 5
            $table->unsignedTinyInteger('score_compliance');        // 1 - 5
            $table->unsignedTinyInteger('score_service_impact');    // 1 - 5
            $table->decimal('average_score', 3, 2);                // e.g. 4.60
            $table->enum('recommendation', [
                'perpanjang_tanpa_catatan',
                'perpanjang_dengan_addendum',
                'tidak_diperpanjang',
                'tinjau_ulang',
            ])->default('perpanjang_tanpa_catatan');
            $table->text('notes')->nullable();
            $table->text('action_plan')->nullable();
            $table->timestamps();

            $table->index(['agreement_id', 'evaluation_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('agreement_evaluations');
    }
};
