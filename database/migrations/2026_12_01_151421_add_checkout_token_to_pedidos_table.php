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
        Schema::table('pedidos', function (Blueprint $table) {
            $table->uuid('clave_checkout')->nullable();
            $table->unique(
                ['id_usuario', 'clave_checkout'],
                'pedidos_usuario_clave_checkout_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropUnique('pedidos_usuario_clave_checkout_unique');
            $table->dropColumn('clave_checkout');
        });
    }
};
