<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Critères d'évaluation propres à chaque famille d'instruments (avis personnalisés).
    public function up(): void
    {
        Schema::create('critere', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_categorie')->constrained('categorie')->restrictOnDelete();
            $table->string('nom', 80);
            $table->unique(['id_categorie', 'nom']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('critere');
    }
};
