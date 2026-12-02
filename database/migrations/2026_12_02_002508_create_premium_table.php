<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('premium', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_objet')->constrained('objet')->restrictOnDelete();
            $table->unsignedTinyInteger('duree_jours');
            $table->date('date_debut');
            $table->date('date_fin');
            $table->boolean('actif')->default(true);
            $table->index(['actif', 'date_fin']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('premium');
    }
};
