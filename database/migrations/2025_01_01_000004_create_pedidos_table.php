<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pedidos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 20)->unique();
            $table->string('nombre_cliente');
            $table->string('telefono', 40);
            $table->string('direccion')->nullable();
            $table->string('tipo_entrega', 20)->default('envio');
            $table->text('notas')->nullable();
            $table->unsignedInteger('total')->default(0);
            $table->string('estado', 20)->default('nuevo');
            $table->timestamps();

            $table->index(['estado', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pedidos');
    }
};
