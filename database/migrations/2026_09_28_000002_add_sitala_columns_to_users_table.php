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
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'humas', 'legal', 'pimpinan', 'unit'])->default('unit')->after('email');
            $table->foreignId('department_id')->nullable()->after('role')->constrained('departments')->nullOnDelete();
            $table->string('position')->nullable()->after('department_id');
            $table->string('phone_wa')->nullable()->after('position');
            $table->string('telegram_chat_id')->nullable()->after('phone_wa');
            $table->json('channels_config')->nullable()->after('telegram_chat_id');
            $table->boolean('is_active')->default(true)->after('channels_config');
            $table->softDeletes()->after('updated_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['department_id']);
            $table->dropColumn([
                'role',
                'department_id',
                'position',
                'phone_wa',
                'telegram_chat_id',
                'channels_config',
                'is_active',
                'deleted_at',
            ]);
        });
    }
};
