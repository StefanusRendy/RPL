<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('charging_sessions', function (Blueprint $table) {
            $table->id('id_session');
            $table->foreignId('id_user')->constrained('users', 'id_user')->onDelete('cascade');
            $table->foreignId('id_charger')->constrained('chargers', 'id_charger')->onDelete('cascade');
            $table->foreignId('id_vehicle')->constrained('vehicles', 'id_vehicle')->onDelete('cascade');
            $table->foreignId('id_tariff')->constrained('tariffs', 'id_tariff')->onDelete('cascade');
            $table->dateTime('waktu_mulai');
            $table->dateTime('waktu_selesai')->nullable();
            $table->decimal('energi_kwh', 8, 2)->default(0);
            $table->decimal('total_biaya', 12, 2)->default(0);
            $table->enum('status', ['berlangsung', 'selesai', 'dibatalkan'])->default('berlangsung');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('charging_sessions');
    }
};
