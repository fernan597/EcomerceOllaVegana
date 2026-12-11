<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('configuraciones', function (Blueprint $table) {
            $table->string('carousel_imagen_1')->nullable()->after('logo');
            $table->string('carousel_imagen_2')->nullable()->after('carousel_imagen_1');
            $table->string('carousel_imagen_3')->nullable()->after('carousel_imagen_2');
        });
    }

    public function down(): void
    {
        Schema::table('configuraciones', function (Blueprint $table) {
            $table->dropColumn([
                'carousel_imagen_1',
                'carousel_imagen_2',
                'carousel_imagen_3',
            ]);
        });
    }
};
