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
        Schema::create('ewallet_balances', function (Blueprint $table) {
            $table->id('id_ewallet_balance');
            $table->foreignId('id_user')->constrained('users', 'id_user')->cascadeOnDelete();
            $table->string('provider');
            $table->decimal('saldo', 12, 2)->default(100000);
            $table->unique(['id_user', 'provider']);
            $table->timestamps();
        });

        $providers = ['GoPay', 'OVO', 'DANA', 'ShopeePay'];
        $timestamp = now();
        $rows = [];

        DB::table('users')
            ->where('peran', 'pengemudi')
            ->select('id_user')
            ->orderBy('id_user')
            ->each(function (object $user) use (&$rows, $providers, $timestamp): void {
                foreach ($providers as $provider) {
                    $rows[] = [
                        'id_user' => $user->id_user,
                        'provider' => $provider,
                        'saldo' => 100000,
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp,
                    ];
                }
            });

        if ($rows !== []) {
            DB::table('ewallet_balances')->insert($rows);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ewallet_balances');
    }
};
