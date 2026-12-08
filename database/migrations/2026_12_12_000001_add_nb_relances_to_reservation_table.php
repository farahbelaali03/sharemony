<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // nombre de rappels « Donnez votre avis » déjà envoyés pour cette location (0, 1 ou 2)
    public function up(): void
    {
        Schema::table('reservation', function (Blueprint $table) {
            $table->unsignedTinyInteger('nb_relances')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('reservation', function (Blueprint $table) {
            $table->dropColumn('nb_relances');
        });
    }
};
