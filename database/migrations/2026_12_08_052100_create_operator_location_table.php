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
        if (Schema::hasTable('operator_location')) {
            return;
        }

        Schema::create('operator_location', function (Blueprint $table) {
            $table->foreignId('id_user')->constrained('users', 'id_user')->cascadeOnDelete();
            $table->foreignId('id_locations')->constrained('locations', 'id_locations')->cascadeOnDelete();
            $table->primary(['id_user', 'id_locations']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('operator_location') && DB::table('operator_location')->doesntExist()) {
            Schema::drop('operator_location');
        }
    }
};
