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
        Schema::table('agreements', function (Blueprint $table) {
            $table->string('guest_upload_token', 64)->nullable()->unique();
            $table->timestamp('guest_upload_token_created_at')->nullable();
            $table->timestamp('guest_upload_token_expires_at')->nullable();
            $table->enum('starkes_contract_type', ['klinis', 'manajemen', 'lainnya'])->default('manajemen');
            $table->text('starkes_compliance_notes')->nullable();
        });

        Schema::table('agreement_documents', function (Blueprint $table) {
            $table->foreignId('uploaded_by_id')->nullable()->change();
            $table->boolean('is_external_upload')->default(false);
            $table->text('uploader_note')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('agreement_documents', function (Blueprint $table) {
            $table->dropColumn(['is_external_upload', 'uploader_note']);
        });

        Schema::table('agreements', function (Blueprint $table) {
            $table->dropColumn([
                'guest_upload_token',
                'guest_upload_token_created_at',
                'guest_upload_token_expires_at',
                'starkes_contract_type',
                'starkes_compliance_notes',
            ]);
        });
    }
};
