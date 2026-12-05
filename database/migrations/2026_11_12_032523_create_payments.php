<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id('id_payment');
            $table->foreignId('id_session')->constrained('charging_sessions', 'id_session')->onDelete('cascade');
            $table->string('metode');
            $table->decimal('jumlah', 12, 2);
            $table->enum('status', ['pending', 'berhasil', 'gagal', 'kadaluarsa'])->default('pending');
            $table->dateTime('waktu_pembayaran')->nullable();
            $table->string('referensi_gateway')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
