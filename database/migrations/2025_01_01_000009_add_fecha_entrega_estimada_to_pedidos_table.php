<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table): void {
            $table->date('fecha_entrega_estimada')->nullable()->after('tipo_entrega')->index();
        });
    }

    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table): void {
            $table->dropIndex(['fecha_entrega_estimada']);
            $table->dropColumn('fecha_entrega_estimada');
        });
    }
};
