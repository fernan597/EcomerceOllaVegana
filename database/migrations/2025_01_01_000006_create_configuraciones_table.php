<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('configuraciones', function (Blueprint $table) {
            $table->id();
            $table->string('nombre_negocio')->default('La Olla Vegana by Ceci');
            $table->string('whatsapp', 40)->default('');
            $table->string('instagram', 100)->nullable();
            $table->text('mensaje_bienvenida')->nullable();
            $table->text('horarios')->nullable();
            $table->text('texto_zona_envio')->nullable();
            $table->text('texto_como_comprar')->nullable();
            $table->unsignedInteger('pedido_minimo')->nullable();
            $table->string('logo')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('configuraciones');
    }
};
