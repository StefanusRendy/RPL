<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments_history', function (Blueprint $table) {
            $table->foreignId('id_user')
                ->nullable()
                ->after('id_payment')
                ->constrained('users', 'id_user')
                ->nullOnDelete();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id('id_audit');
            $table->foreignId('actor_id')->nullable()->constrained('users', 'id_user')->nullOnDelete();
            $table->string('action', 100);
            $table->string('target_type')->nullable();
            $table->string('target_id', 100)->nullable();
            $table->text('description');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
            $table->index(['action', 'created_at']);
            $table->index(['target_type', 'target_id']);
        });

        Schema::create('system_settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value');
            $table->foreignId('updated_by')->nullable()->constrained('users', 'id_user')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('audit_logs');

        Schema::table('payments_history', function (Blueprint $table) {
            $table->dropConstrainedForeignId('id_user');
        });
    }
};
